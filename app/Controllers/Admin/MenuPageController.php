<?php

namespace App\Controllers\Admin;

use Core\Auth;
use Core\Response;
use Components\Db\DB;

class MenuPageController
{
    private function getRestaurant(int $restaurantId): ?object
    {
        return DB::connection()->findBy('restaurants', [
            'id'       => $restaurantId,
            'owner_id' => Auth::id(),
        ]);
    }

    /**
     * صفحه مدیریت منو — لینک، QR، قالب
     */
    public function index(string $restaurantId): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) abort(404);

        $db = DB::connection();

        $categoryCount = $db->count('categories', [
            'restaurant_id' => (int) $restaurantId,
            'is_active'     => 1,
        ]);
        $itemCount = (int) $db->queryValue(
            "SELECT COUNT(*) FROM menu_items WHERE restaurant_id = ? AND is_active = 1",
            [(int) $restaurantId]
        );

        $settings     = json_decode($restaurant->settings ?? '{}', true) ?: [];
        $currentTheme = $settings['menu_theme'] ?? 'starter';

        $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
            . '://' . $_SERVER['HTTP_HOST'];
        $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
        $menuUrl   = $baseUrl . $scriptDir . '/index.php?url=menu/' . $restaurant->slug;

        // فقط قالب‌های فعال
        $themes = $this->scanThemes();

        Response::render('admin.menu.index', [
            'pageTitle'     => 'منو — ' . $restaurant->name,
            'restaurant'    => $restaurant,
            'categoryCount' => $categoryCount,
            'itemCount'     => $itemCount,
            'currentTheme'  => $currentTheme,
            'menuUrl'       => $menuUrl,
            'themes'        => $themes,
        ]);
    }

    /**
     * ذخیره قالب انتخابی (AJAX)
     */
    public function saveTheme(string $restaurantId): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) Response::jsonError('رستوران یافت نشد', 404);

        $input = json_decode(file_get_contents('php://input'), true);
        $theme = $input['theme'] ?? 'starter';

        $themes = $this->scanThemes();
        if (!isset($themes[$theme])) {
            Response::jsonError('قالب نامعتبر یا غیرفعال', 400);
        }

        $db       = DB::connection();
        $settings = json_decode($restaurant->settings ?? '{}', true) ?: [];
        $settings['menu_theme'] = $theme;

        $db->update('restaurants', [
            'settings'   => json_encode($settings, JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ], ['id' => (int) $restaurantId]);

        Response::json(['theme' => $theme], 'قالب ذخیره شد');
    }

    /**
     * سرو تصویر کاور قالب
     */
    public function themeCover(string $slug): void
    {
        $slug = preg_replace('/[^a-z0-9_\-]/', '', $slug);

        foreach (['cover.jpg', 'cover.png', 'cover.webp'] as $coverFile) {
            $coverPath = BASE_PATH . '/views/menu/themes/' . $slug . '/' . $coverFile;
            if (file_exists($coverPath)) {
                $mimes = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
                $ext = pathinfo($coverFile, PATHINFO_EXTENSION);
                header('Content-Type: ' . ($mimes[$ext] ?? 'image/jpeg'));
                header('Cache-Control: public, max-age=86400');
                readfile($coverPath);
                exit;
            }
        }

        // SVG placeholder
        header('Content-Type: image/svg+xml');
        header('Cache-Control: public, max-age=3600');
        echo '<svg xmlns="http://www.w3.org/2000/svg" width="1280" height="720" viewBox="0 0 1280 720">'
           . '<rect width="1280" height="720" fill="#1e293b"/>'
           . '<text x="640" y="340" text-anchor="middle" fill="#64748b" font-size="48" font-family="sans-serif">' . strtoupper($slug) . '</text>'
           . '<text x="640" y="400" text-anchor="middle" fill="#475569" font-size="24" font-family="sans-serif">No Preview</text>'
           . '</svg>';
        exit;
    }

    /**
     * اسکن قالب‌های فعال (بدون disabled)
     */
    private function scanThemes(): array
    {
        $themesDir = BASE_PATH . '/views/menu/themes';
        if (!is_dir($themesDir)) return [];

        $themes = [];
        foreach (scandir($themesDir) as $dir) {
            if ($dir === '.' || $dir === '..') continue;
            if (strpos($dir, '.bak-') !== false) continue;

            $fullPath = $themesDir . '/' . $dir;
            if (!is_dir($fullPath) || !file_exists($fullPath . '/index.php')) continue;

            // ✅ رد کردن قالب‌های غیرفعال
            if (file_exists($fullPath . '/.disabled')) continue;

            $info = [];
            if (file_exists($fullPath . '/info.json')) {
                $info = json_decode(file_get_contents($fullPath . '/info.json'), true) ?: [];
            }

            $themes[$dir] = [
                'name'        => $info['name']        ?? $dir,
                'name_en'     => $info['name_en']     ?? $dir,
                'slug'        => $dir,
                'version'     => $info['version']     ?? '1.0.0',
                'author'      => $info['author']      ?? 'ناشناس',
                'author_url'  => $info['author_url']  ?? '',
                'description' => $info['description'] ?? '',
                'icon'        => $info['icon']        ?? 'bi-palette',
                'colors'      => $info['colors']      ?? ['#1e293b', '#6366f1', '#f8fafc'],
                'features'    => $info['features']    ?? [],
                'has_cover'   => file_exists($fullPath . '/cover.jpg')
                              || file_exists($fullPath . '/cover.png')
                              || file_exists($fullPath . '/cover.webp'),
            ];
        }

        // starter اول
        if (isset($themes['starter'])) {
            $starter = $themes['starter'];
            unset($themes['starter']);
            $themes = ['starter' => $starter] + $themes;
        }

        return $themes;
    }
}