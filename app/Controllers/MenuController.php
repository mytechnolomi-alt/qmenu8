<?php

namespace App\Controllers;

use Core\Response;
use Components\Db\DB;

class MenuController
{
    /**
     * نمایش منوی عمومی رستوران
     */
    public function show(string $slug): void
    {
        $db = DB::connection();

        $restaurant = $db->findBy('restaurants', [
            'slug'      => $slug,
            'is_active' => 1,
        ]);

        if (!$restaurant) abort(404, 'رستوران یافت نشد');

        // لوگو و کاور
        $restaurant->logo  = $restaurant->logo_id ? $db->find('media_files', (int)$restaurant->logo_id) : null;
        $restaurant->cover = $restaurant->cover_id ? $db->find('media_files', (int)$restaurant->cover_id) : null;

        // دسته‌بندی‌ها
        $categories = $db->findAll('categories', [
            'restaurant_id' => (int)$restaurant->id,
            'is_active'     => 1,
        ], 'sort_order ASC');

        // آیتم‌ها با تصویر کاور و آرشیو
        $items = $db->query(
            "SELECT mi.*,
                    mf_cover.file_url   as cover_url,
                    mf_cover.thumbnail_url as cover_thumb,
                    mf_archive.file_url as archive_url,
                    mf_archive.thumbnail_url as archive_thumb
             FROM menu_items mi
             LEFT JOIN media_files mf_cover ON mf_cover.id = mi.cover_image_id
             LEFT JOIN media_files mf_archive ON mf_archive.id = mi.archive_image_id
             WHERE mi.restaurant_id = ? AND mi.is_active = 1
             ORDER BY mi.sort_order ASC",
            [(int)$restaurant->id]
        );

        // مرتب‌سازی بر اساس دسته‌بندی
        $itemsByCategory = [];
        $itemMap = [];

        foreach ($items as $item) {
            $item->badges = json_decode($item->badges ?? '[]', true) ?: [];
            $item->image_url = $item->archive_thumb ?: $item->archive_url ?: $item->cover_thumb ?: $item->cover_url ?: '';
            $item->cover_url = $item->cover_url ?: $item->archive_url ?: '';
            $itemMap[(int)$item->id] = $item;
        }

        // ارتباط آیتم‌ها با دسته‌بندی‌ها
        if (!empty($itemMap)) {
            $ids = implode(',', array_keys($itemMap));
            $links = $db->query("SELECT item_id, category_id FROM item_categories WHERE item_id IN ({$ids})");
            foreach ($links as $link) {
                $cid = (int)$link->category_id;
                $iid = (int)$link->item_id;
                if (isset($itemMap[$iid])) {
                    $itemsByCategory[$cid][] = $itemMap[$iid];
                }
            }
        }

        // تنوع‌ها، افزودنی‌ها، مواد، حساسیت‌زاها، گالری، ویدئو
        foreach ($itemMap as $itemId => $item) {

            // ═══ گالری تصاویر آیتم ═══
            $item->gallery = $db->query(
                "SELECT ig.media_id, mf.file_url, mf.thumbnail_url
                 FROM item_images ig
                 JOIN media_files mf ON mf.id = ig.media_id
                 WHERE ig.item_id = ?
                 ORDER BY ig.sort_order",
                [$itemId]
            );

            // ═══ ویدئوی آیتم ═══
            $item->video_url = '';
            if (!empty($item->video_id)) {
                $vFile = $db->find('media_files', (int)$item->video_id);
                if ($vFile) {
                    $item->video_url = $vFile->file_url;
                }
            }

            // ═══ تنوع‌ها ═══
            $item->variations = [];
            if ($item->product_type === 'variable') {
                $vars = $db->findAll('item_variations', [
                    'item_id'   => $itemId,
                    'is_active' => 1,
                ], 'sort_order ASC');

                foreach ($vars as $var) {
                    $opts = $db->query(
                        "SELECT iao.value
                         FROM item_variation_options ivo
                         JOIN item_attribute_options iao ON iao.id = ivo.option_id
                         JOIN item_attributes ia ON ia.id = iao.attribute_id
                         WHERE ivo.variation_id = ?
                         ORDER BY ia.sort_order",
                        [(int)$var->id]
                    );
                    $var->label = implode(' / ', array_column($opts, 'value'));
                    $var->final_price = self::calcFinalPrice(
                        (int)$var->price,
                        $var->discount_type ?? 'percent',
                        (int)($var->discount_value ?? 0)
                    );

                    // تصویر کاور تنوع
                    $var->image_url = '';
                    if (!empty($var->cover_image_id)) {
                        $vImg = $db->find('media_files', (int)$var->cover_image_id);
                        if ($vImg) $var->image_url = $vImg->thumbnail_url ?: $vImg->file_url;
                    }

                    // ═══ گالری تنوع ═══
                    $var->gallery = $db->query(
                        "SELECT vig.media_id, mf.file_url, mf.thumbnail_url
                         FROM item_variation_images vig
                         JOIN media_files mf ON mf.id = vig.media_id
                         WHERE vig.variation_id = ?
                         ORDER BY vig.sort_order",
                        [(int)$var->id]
                    );

                    // ═══ ویدئوی تنوع ═══
                    $var->video_url = '';
                    if (!empty($var->video_id)) {
                        $vVid = $db->find('media_files', (int)$var->video_id);
                        if ($vVid) $var->video_url = $vVid->file_url;
                    }

                    $item->variations[] = $var;
                }

                // کمترین قیمت نهایی
                $item->min_price = 0;
                if (!empty($item->variations)) {
                    $prices = array_map(fn($v) => $v->final_price, $item->variations);
                    $item->min_price = min($prices);
                }
            }

            // افزودنی‌ها
            $item->extras = $db->findAll('item_extras', [
                'item_id'   => $itemId,
                'is_active' => 1,
            ], 'sort_order ASC');

            // مواد تشکیل‌دهنده
            $item->ingredients = $db->query(
                "SELECT ig.name, ig.icon FROM item_ingredients ii
                 JOIN ingredients ig ON ig.id = ii.ingredient_id
                 WHERE ii.item_id = ?",
                [$itemId]
            );

            // حساسیت‌زاها
            $item->allergens = $db->query(
                "SELECT a.name, a.icon FROM item_allergens ia
                 JOIN allergens a ON a.id = ia.allergen_id
                 WHERE ia.item_id = ?",
                [$itemId]
            );
        }

        // تشخیص قالب
        $settings = json_decode($restaurant->settings ?? '{}', true) ?: [];
        $theme = $settings['menu_theme'] ?? 'starter';

        // بررسی قالب پارامتری (برای پیش‌نمایش)
        if (!empty($_GET['theme'])) {
            $theme = preg_replace('/[^a-z0-9_\-]/', '', $_GET['theme']);
        }

        $viewFile = "menu.themes.{$theme}.index";
        $viewPath = BASE_PATH . '/views/menu/themes/' . $theme . '/index.php';

        if (!file_exists($viewPath)) {
            $viewFile = 'menu.themes.starter.index';
        }

        // تنظیمات نمایش منو — پیش‌فرض همه true
        $menuDisplay = $settings['menu_display'] ?? [];
        $displayDefaults = [
            'cover_image'  => true,
            'gallery'      => true,
            'video'        => true,
            'category'     => true,
            'calories'     => true,
            'prep_time'    => true,
            'description'  => true,
            'price'        => true,
            'allergens'    => true,
            'ingredients'  => true,
        ];
        $display = array_merge($displayDefaults, $menuDisplay);

        // رندر بدون layout
        Response::view($viewFile, [
            'restaurant'     => $restaurant,
            'categories'     => $categories,
            'itemsByCategory' => $itemsByCategory,
            'display'        => $display,
        ]);
    }

    /**
     * محاسبه قیمت نهایی
     */
    public static function calcFinalPrice(int $price, string $discountType, int $discountValue): int
    {
        if ($discountValue <= 0) return $price;
        if ($discountType === 'percent') {
            return (int)round($price * (100 - min($discountValue, 100)) / 100);
        }
        return max(0, $price - $discountValue);
    }
}