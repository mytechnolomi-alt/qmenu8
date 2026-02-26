<?php

namespace App\Controllers\Admin;

use Core\Auth;
use Core\Response;
use Components\Db\DB;

class MenuItemController
{
    private function getRestaurant(int $restaurantId): ?object
    {
        return DB::connection()->findBy('restaurants', [
            'id'       => $restaurantId,
            'owner_id' => Auth::id(),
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

    // ── لیست آیتم‌ها ──
    public function index(string $restaurantId): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) abort(404);

        $db = DB::connection();

        $categoryFilter = $_GET['category'] ?? '';
        $search = trim($_GET['q'] ?? '');

        // کوئری اصلی
        $sql = "SELECT mi.*, GROUP_CONCAT(c.name SEPARATOR '، ') as category_names
                FROM menu_items mi
                LEFT JOIN item_categories ic ON ic.item_id = mi.id
                LEFT JOIN categories c ON c.id = ic.category_id
                WHERE mi.restaurant_id = ?";
        $params = [(int)$restaurantId];

        if ($categoryFilter) {
            $sql .= " AND mi.id IN (SELECT item_id FROM item_categories WHERE category_id = ?)";
            $params[] = (int)$categoryFilter;
        }
        if ($search) {
            $sql .= " AND mi.name LIKE ?";
            $params[] = "%{$search}%";
        }

        $sql .= " GROUP BY mi.id ORDER BY mi.sort_order ASC";
        $items = $db->query($sql, $params);

        // برای متغیرها: کمترین قیمت + تعداد تنوع
        foreach ($items as &$item) {
            if ($item->product_type === 'variable') {
                $item->min_price = (int)($db->queryValue(
                    "SELECT MIN(price) FROM item_variations WHERE item_id = ? AND is_active = 1",
                    [(int)$item->id]
                ) ?? 0);
                $item->variation_count = (int)$db->queryValue(
                    "SELECT COUNT(*) FROM item_variations WHERE item_id = ?",
                    [(int)$item->id]
                );
            }
        }
        unset($item);

        $categories = $db->findAll('categories', [
            'restaurant_id' => (int)$restaurantId,
            'is_active' => 1,
        ], 'sort_order ASC');

        Response::render('admin.menu-items.index', [
            'pageTitle'       => 'آیتم‌های منو',
            'restaurant'      => $restaurant,
            'items'           => $items,
            'categories'      => $categories,
            'currentCategory' => $categoryFilter,
            'search'          => $search,
        ]);
    }

    // ── فرم ایجاد ──
    public function create(string $restaurantId): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) abort(404);

        $db = DB::connection();

        Response::render('admin.menu-items.create', [
            'pageTitle'  => 'افزودن آیتم جدید',
            'restaurant' => $restaurant,
            'categories' => $db->findAll('categories', ['restaurant_id'=>(int)$restaurantId,'is_active'=>1], 'sort_order ASC'),
            'tags'       => $db->findAll('tags', ['restaurant_id'=>(int)$restaurantId]),
            'allergens'  => $db->findAll('allergens'),
            'ingredients' => $db->findAll('ingredients', [], 'name ASC'),
        ]);
    }

    // ── ذخیره ──
    public function store(string $restaurantId): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) abort(404);
        if (!verify_csrf()) { flash('توکن امنیتی نامعتبر','danger'); back(); }

        $db = DB::connection();
        $type = $_POST['product_type'] ?? 'simple';

        $data = [
            'restaurant_id'    => (int)$restaurantId,
            'name'             => clean($_POST['name'] ?? ''),
            'slug'             => slug($_POST['slug'] ?? $_POST['name'] ?? ''),
            'description'      => clean($_POST['description'] ?? ''),
            'product_type'     => $type,
            'price'            => $type==='simple' ? (int)($_POST['price']??0) : 0,
            'discount_type'    => $type==='simple' ? ($_POST['discount_type']??'percent') : 'percent',
            'discount_value'   => $type==='simple' ? max(0,(int)($_POST['discount_value']??0)) : 0,
            'cover_image_id'   => !empty($_POST['cover_image_id']) ? (int)$_POST['cover_image_id'] : null,
            'archive_image_id' => !empty($_POST['archive_image_id']) ? (int)$_POST['archive_image_id'] : null,
            'video_id'         => !empty($_POST['video_id']) ? (int)$_POST['video_id'] : null,
            'calories'         => ($_POST['calories']??'')!=='' ? (int)$_POST['calories'] : null,
            'prep_time'        => ($_POST['prep_time']??'')!=='' ? (int)$_POST['prep_time'] : null,
            'is_active'        => isset($_POST['is_active']) ? 1 : 0,
            'is_featured'      => isset($_POST['is_featured']) ? 1 : 0,
            'badges'           => !empty($_POST['badges']) ? json_encode($_POST['badges']) : null,
            'created_at'       => now(),
            'updated_at'       => now(),
        ];

        $itemId = $db->insert('menu_items', $data);

        // گالری تصاویر
        $this->saveGallery($db, $itemId);

        $this->saveCategories($db, $itemId);
        if ($type === 'variable') $this->saveAttributesAndVariations($db, $itemId);
        $this->saveExtras($db, $itemId);
        $this->saveTags($db, $itemId);
        $this->saveAllergens($db, $itemId);
        $this->saveIngredients($db, $itemId);

        flash('آیتم با موفقیت ایجاد شد','success');
        redirect(url("admin/restaurants/{$restaurantId}/menu-items/{$itemId}/edit"));
    }

    // ── فرم ویرایش ──
    public function edit(string $restaurantId, string $id): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) abort(404);

        $db = DB::connection();
        $item = $db->findBy('menu_items', ['id'=>(int)$id, 'restaurant_id'=>(int)$restaurantId]);
        if (!$item) abort(404);

        // دسته‌بندی‌های انتخاب‌شده
        $selectedCategories = array_column($db->query("SELECT category_id FROM item_categories WHERE item_id=?",[(int)$id]), 'category_id');
        $selectedTags = array_column($db->query("SELECT tag_id FROM item_tags WHERE item_id=?",[(int)$id]), 'tag_id');
        $selectedAllergens = array_column($db->query("SELECT allergen_id FROM item_allergens WHERE item_id=?",[(int)$id]), 'allergen_id');
        $selectedIngredients = array_column($db->query("SELECT ingredient_id FROM item_ingredients WHERE item_id=?",[(int)$id]), 'ingredient_id');

        $extras = $db->findAll('item_extras', ['item_id'=>(int)$id], 'sort_order ASC');

        $attributes = [];
        $variations = [];
        if ($item->product_type === 'variable') {
            $attrs = $db->findAll('item_attributes', ['item_id'=>(int)$id], 'sort_order ASC');
            foreach ($attrs as $attr) {
                $attr->options = $db->findAll('item_attribute_options', ['attribute_id'=>(int)$attr->id], 'sort_order ASC');
                $attributes[] = $attr;
            }

            $vars = $db->findAll('item_variations', ['item_id'=>(int)$id], 'sort_order ASC');
            foreach ($vars as $var) {
                $var->option_details = $db->query(
                    "SELECT ivo.option_id, iao.value, ia.name as attr_name
                     FROM item_variation_options ivo
                     JOIN item_attribute_options iao ON iao.id = ivo.option_id
                     JOIN item_attributes ia ON ia.id = iao.attribute_id
                     WHERE ivo.variation_id = ?
                     ORDER BY ia.sort_order",
                    [(int)$var->id]
                );
                // تصویر کاور تنوع
                $var->cover_image = !empty($var->cover_image_id)
                    ? $db->find('media_files', (int)$var->cover_image_id) : null;
                // ویدئوی تنوع
                $var->video = !empty($var->video_id)
                    ? $db->find('media_files', (int)$var->video_id) : null;
                // گالری تنوع
                $var->gallery = $db->query(
                    "SELECT vig.media_id, mf.file_url, mf.thumbnail_url
                     FROM item_variation_images vig
                     JOIN media_files mf ON mf.id = vig.media_id
                     WHERE vig.variation_id = ?
                     ORDER BY vig.sort_order",
                    [(int)$var->id]
                );
                $variations[] = $var;
            }
        }

        $itemImage = $item->cover_image_id ? $db->find('media_files', (int)$item->cover_image_id) : null;
        $archiveImage = $item->archive_image_id ? $db->find('media_files', (int)$item->archive_image_id) : null;
        $videoFile = $item->video_id ? $db->find('media_files', (int)$item->video_id) : null;

        // گالری تصاویر
        $gallery = $db->query(
            "SELECT ig.media_id, ig.sort_order, mf.file_url, mf.thumbnail_url, mf.original_name
             FROM item_images ig
             JOIN media_files mf ON mf.id = ig.media_id
             WHERE ig.item_id = ?
             ORDER BY ig.sort_order",
            [(int)$id]
        );

        Response::render('admin.menu-items.edit', [
            'pageTitle'           => 'ویرایش ' . $item->name,
            'restaurant'          => $restaurant,
            'item'                => $item,
            'categories'          => $db->findAll('categories',['restaurant_id'=>(int)$restaurantId,'is_active'=>1],'sort_order ASC'),
            'tags'                => $db->findAll('tags',['restaurant_id'=>(int)$restaurantId]),
            'allergens'           => $db->findAll('allergens'),
            'ingredients'         => $db->findAll('ingredients', [], 'name ASC'),
            'selectedCategories'  => $selectedCategories,
            'selectedTags'        => $selectedTags,
            'selectedAllergens'   => $selectedAllergens,
            'selectedIngredients' => $selectedIngredients,
            'extras'              => $extras,
            'attributes'          => $attributes,
            'variations'          => $variations,
            'itemImage'           => $itemImage,
            'archiveImage'        => $archiveImage,
            'videoFile'           => $videoFile,
            'gallery'             => $gallery,
        ]);
    }

    // ── بروزرسانی ──
    public function update(string $restaurantId, string $id): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) abort(404);
        if (!verify_csrf()) { flash('توکن نامعتبر','danger'); back(); }

        $db = DB::connection();
        $item = $db->findBy('menu_items', ['id'=>(int)$id, 'restaurant_id'=>(int)$restaurantId]);
        if (!$item) abort(404);

        $type = $_POST['product_type'] ?? 'simple';

        $data = [
            'name'             => clean($_POST['name']??''),
            'slug'             => slug($_POST['slug'] ?? $_POST['name'] ?? ''),
            'description'      => clean($_POST['description']??''),
            'product_type'     => $type,
            'price'            => $type==='simple' ? (int)($_POST['price']??0) : 0,
            'discount_type'    => $type==='simple' ? ($_POST['discount_type']??'percent') : 'percent',
            'discount_value'   => $type==='simple' ? max(0,(int)($_POST['discount_value']??0)) : 0,
            'cover_image_id'   => !empty($_POST['cover_image_id']) ? (int)$_POST['cover_image_id'] : null,
            'archive_image_id' => !empty($_POST['archive_image_id']) ? (int)$_POST['archive_image_id'] : null,
            'video_id'         => !empty($_POST['video_id']) ? (int)$_POST['video_id'] : null,
            'calories'         => ($_POST['calories']??'')!=='' ? (int)$_POST['calories'] : null,
            'prep_time'        => ($_POST['prep_time']??'')!=='' ? (int)$_POST['prep_time'] : null,
            'is_active'        => isset($_POST['is_active']) ? 1 : 0,
            'is_featured'      => isset($_POST['is_featured']) ? 1 : 0,
            'badges'           => !empty($_POST['badges']) ? json_encode($_POST['badges']) : null,
            'updated_at'       => now(),
        ];

        $db->update('menu_items', $data, ['id'=>(int)$id]);

        // دسته‌بندی‌ها
        $db->query("DELETE FROM item_categories WHERE item_id = ?", [(int)$id]);
        $this->saveCategories($db, (int)$id);

        // گالری
        $db->query("DELETE FROM item_images WHERE item_id = ?", [(int)$id]);
        $this->saveGallery($db, (int)$id);

        // تنوع‌ها + گالری تنوع‌ها + آپشن‌ها
        try {
            $db->query("DELETE FROM item_variation_images WHERE variation_id IN (SELECT id FROM item_variations WHERE item_id=?)", [(int)$id]);
        } catch (\Throwable $e) {}
        try {
            $db->query("DELETE FROM item_variation_options WHERE variation_id IN (SELECT id FROM item_variations WHERE item_id=?)", [(int)$id]);
        } catch (\Throwable $e) {}
        $db->query("DELETE FROM item_variations WHERE item_id = ?", [(int)$id]);
        try {
            $db->query("DELETE FROM item_attribute_options WHERE attribute_id IN (SELECT id FROM item_attributes WHERE item_id=?)", [(int)$id]);
        } catch (\Throwable $e) {}
        $db->query("DELETE FROM item_attributes WHERE item_id = ?", [(int)$id]);
        if ($type === 'variable') $this->saveAttributesAndVariations($db, (int)$id);

        $db->query("DELETE FROM item_extras WHERE item_id = ?", [(int)$id]);
        $this->saveExtras($db, (int)$id);

        $db->query("DELETE FROM item_tags WHERE item_id = ?", [(int)$id]);
        $this->saveTags($db, (int)$id);

        $db->query("DELETE FROM item_allergens WHERE item_id = ?", [(int)$id]);
        $this->saveAllergens($db, (int)$id);

        $db->query("DELETE FROM item_ingredients WHERE item_id = ?", [(int)$id]);
        $this->saveIngredients($db, (int)$id);

        flash('آیتم بروزرسانی شد','success');
        redirect(url("admin/restaurants/{$restaurantId}/menu-items/{$id}/edit"));
    }

    // ── حذف ──
    public function destroy(string $restaurantId, string $id): void
    {
        $restaurant = $this->getRestaurant((int)$restaurantId);
        if (!$restaurant) abort(404);

        $db = DB::connection();
        $item = $db->findBy('menu_items', ['id'=>(int)$id, 'restaurant_id'=>(int)$restaurantId]);
        if (!$item) abort(404);

        if ($item->cover_image_id || $item->archive_image_id || $item->video_id) {
            // تصاویر از media_files حذف نمی‌شوند — فقط ارجاع حذف می‌شود
        }

        try {
            $db->query("DELETE FROM item_variation_images WHERE variation_id IN (SELECT id FROM item_variations WHERE item_id=?)", [(int)$id]);
        } catch (\Throwable $e) {}
        try {
            $db->query("DELETE FROM item_variation_options WHERE variation_id IN (SELECT id FROM item_variations WHERE item_id=?)", [(int)$id]);
        } catch (\Throwable $e) {}

        $db->delete('menu_items', ['id'=>(int)$id]);
        flash('آیتم حذف شد','success');
        redirect(url("admin/restaurants/{$restaurantId}/menu-items"));
    }

    // ══════════════════════════════════════
    //  Private helpers
    // ══════════════════════════════════════

    private function saveCategories($db, int $itemId): void
    {
        $cats = $_POST['categories'] ?? [];
        if (!is_array($cats)) return;
        foreach ($cats as $cid) {
            $db->insert('item_categories', ['item_id'=>$itemId, 'category_id'=>(int)$cid]);
        }
    }

    private function saveGallery($db, int $itemId): void
    {
        $gallery = $_POST['gallery'] ?? [];
        if (!is_array($gallery)) return;
        $gallery = array_unique(array_map('intval', $gallery));
        $o = 0;
        foreach ($gallery as $mediaId) {
            if ((int)$mediaId > 0) {
                $db->insert('item_images', [
                    'item_id' => $itemId,
                    'media_id' => (int)$mediaId,
                    'sort_order' => $o++,
                ]);
            }
        }
    }

    private function saveAttributesAndVariations($db, int $itemId): void
    {
        $attrsInput = $_POST['attributes'] ?? [];
        $varsInput  = $_POST['variations'] ?? [];
        if (!is_array($attrsInput) || empty($attrsInput)) return;

        $optionMap = [];
        $attrOrder = 0;

        foreach ($attrsInput as $ai => $attr) {
            $name = trim($attr['name'] ?? '');
            if ($name === '') continue;

            $attrId = $db->insert('item_attributes', [
                'item_id'=>$itemId, 'name'=>$name, 'sort_order'=>$attrOrder++,
            ]);

            $opts = $attr['options'] ?? [];
            if (is_string($opts)) $opts = array_filter(array_map('trim', explode(',', $opts)));

            $oi = 0;
            foreach ($opts as $optKey => $optVal) {
                $val = is_array($optVal) ? trim($optVal['value']??'') : trim($optVal);
                if ($val === '') continue;

                $optId = $db->insert('item_attribute_options', [
                    'attribute_id'=>$attrId, 'value'=>$val, 'sort_order'=>$oi,
                ]);

                $optionMap["{$ai}-{$oi}"] = $optId;
                $optionMap["{$name}:{$val}"] = $optId;
                $oi++;
            }
        }

        if (!is_array($varsInput) || empty($varsInput)) return;

        $vi = 0;
        foreach ($varsInput as $varIdx => $var) {
            $price = (int)($var['price'] ?? 0);
            if ($price <= 0) continue;

            $vData = [
                'item_id'        => $itemId,
                'sku'            => !empty($var['sku']) ? trim($var['sku']) : null,
                'price'          => $price,
                'discount_type'  => $var['discount_type'] ?? 'percent',
                'discount_value' => max(0,(int)($var['discount_value']??0)),
                'stock'          => ($var['stock']??'')!=='' ? (int)$var['stock'] : null,
                'is_active'      => isset($var['is_active']) ? 1 : 0,
                'sort_order'     => $vi++,
                'cover_image_id' => !empty($var['cover_image_id']) ? (int)$var['cover_image_id'] : null,
                'video_id'       => !empty($var['video_id']) ? (int)$var['video_id'] : null,
            ];

            $variationId = $db->insert('item_variations', $vData);

            // ═══ گالری تنوع ═══
            $go = 0;
            $galleryIds = array_unique(array_map('intval', $var['gallery'] ?? []));
            foreach ($galleryIds as $mid) {
                if ((int)$mid > 0) {
                    $db->insert('item_variation_images', [
                        'variation_id' => $variationId,
                        'media_id'     => (int)$mid,
                        'sort_order'   => $go++,
                    ]);
                }
            }

            $keys = $var['option_keys'] ?? '';
            if (is_string($keys)) $keys = array_filter(explode(',', $keys));
            foreach ($keys as $k) {
                $k = trim($k);
                if (isset($optionMap[$k])) {
                    $db->insert('item_variation_options', [
                        'variation_id'=>$variationId, 'option_id'=>$optionMap[$k],
                    ]);
                }
            }
        }
    }

    private function saveExtras($db, int $itemId): void
    {
        $extras = $_POST['extras'] ?? [];
        if (!is_array($extras)) return;
        $o = 0;
        foreach ($extras as $ex) {
            $n = trim($ex['name']??'');
            if ($n==='') continue;
            $db->insert('item_extras', [
                'item_id'=>$itemId, 'name'=>$n,
                'price'=>(int)($ex['price']??0), 'sort_order'=>$o++, 'is_active'=>1,
            ]);
        }
    }

    private function saveTags($db, int $itemId): void
    {
        if (!empty($_POST['tags']) && is_array($_POST['tags'])) {
            foreach ($_POST['tags'] as $tid) {
                $db->insert('item_tags', ['item_id'=>$itemId, 'tag_id'=>(int)$tid]);
            }
        }
    }

    private function saveAllergens($db, int $itemId): void
    {
        if (!empty($_POST['allergens']) && is_array($_POST['allergens'])) {
            foreach ($_POST['allergens'] as $aid) {
                $db->insert('item_allergens', ['item_id'=>$itemId, 'allergen_id'=>(int)$aid]);
            }
        }
    }

    private function saveIngredients($db, int $itemId): void
    {
        if (!empty($_POST['ingredients']) && is_array($_POST['ingredients'])) {
            foreach ($_POST['ingredients'] as $iid) {
                $db->insert('item_ingredients', ['item_id'=>$itemId, 'ingredient_id'=>(int)$iid]);
            }
        }
    }
}