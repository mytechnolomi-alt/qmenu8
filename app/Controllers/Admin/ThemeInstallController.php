<?php

namespace App\Controllers\Admin;

use Core\Auth;
use Core\Response;
use Components\Db\DB;

class ThemeInstallController
{
    /**
     * صفحه مدیریت قالب‌ها — لیست + آپلود
     */
    public function index(): void
    {
        $themes = $this->scanAllThemes();

        Response::render('dashboard.theme-install', [
            'pageTitle' => 'مدیریت قالب‌ها',
            'themes'    => $themes,
        ]);
    }

    /**
     * فعال / غیرفعال کردن قالب (AJAX)
     */
    public function toggle(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $slug  = $input['slug'] ?? '';
        $csrf  = $input['csrf_token'] ?? '';

        if (!$csrf || !hash_equals(csrf_token(), $csrf)) {
            Response::jsonError('توکن امنیتی نامعتبر', 403);
        }
        if (!preg_match('/^[a-z0-9_\-]+$/', $slug)) {
            Response::jsonError('نام قالب نامعتبر', 400);
        }
        if ($slug === 'starter') {
            Response::jsonError('قالب پیش‌فرض غیرفعال نمی‌شود', 400);
        }

        $themePath    = BASE_PATH . '/views/menu/themes/' . $slug;
        $disabledFile = $themePath . '/.disabled';

        if (!is_dir($themePath)) {
            Response::jsonError('قالب یافت نشد', 404);
        }

        if (file_exists($disabledFile)) {
            // فعال‌سازی
            unlink($disabledFile);
            Response::json(['active' => true], 'قالب فعال شد');
        } else {
            // غیرفعال — بررسی اینکه رستورانی استفاده نمی‌کنه
            $using = $this->findRestaurantsUsingTheme($slug);
            if (!empty($using)) {
                Response::jsonError(
                    'رستوران «' . $using[0] . '» از این قالب استفاده می‌کند. اول قالب رستوران را تغییر دهید.',
                    400
                );
            }
            file_put_contents($disabledFile, date('Y-m-d H:i:s'));
            Response::json(['active' => false], 'قالب غیرفعال شد');
        }
    }

    /**
     * حذف قالب (AJAX)
     */
    public function delete(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $slug  = $input['slug'] ?? '';
        $csrf  = $input['csrf_token'] ?? '';

        if (!$csrf || !hash_equals(csrf_token(), $csrf)) {
            Response::jsonError('توکن امنیتی نامعتبر', 403);
        }
        if (!preg_match('/^[a-z0-9_\-]+$/', $slug)) {
            Response::jsonError('نام قالب نامعتبر', 400);
        }
        if ($slug === 'starter') {
            Response::jsonError('قالب پیش‌فرض قابل حذف نیست', 400);
        }

        $themePath = BASE_PATH . '/views/menu/themes/' . $slug;
        if (!is_dir($themePath)) {
            Response::jsonError('قالب یافت نشد', 404);
        }

        // بررسی استفاده
        $using = $this->findRestaurantsUsingTheme($slug);
        if (!empty($using)) {
            Response::jsonError(
                'رستوران «' . $using[0] . '» از این قالب استفاده می‌کند. اول قالب را تغییر دهید.',
                400
            );
        }

        $this->deleteDirectory($themePath);

        Response::json(null, 'قالب «' . $slug . '» حذف شد');
    }

    /**
     * آپلود و نصب ZIP
     */
    public function upload(): void
    {
        if (!verify_csrf()) {
            flash('توکن امنیتی نامعتبر', 'danger');
            redirect(url('admin/themes/install'));
        }

        if (!isset($_FILES['theme_zip']) || $_FILES['theme_zip']['error'] !== UPLOAD_ERR_OK) {
            flash('فایلی آپلود نشده یا خطا در آپلود', 'danger');
            redirect(url('admin/themes/install'));
        }

        $file = $_FILES['theme_zip'];

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'zip') {
            flash('فقط فایل ZIP مجاز است', 'danger');
            redirect(url('admin/themes/install'));
        }
        if ($file['size'] > 10 * 1024 * 1024) {
            flash('حجم فایل نباید بیشتر از ۱۰ مگابایت باشد', 'danger');
            redirect(url('admin/themes/install'));
        }

        $zip = new \ZipArchive();
        if ($zip->open($file['tmp_name']) !== true) {
            flash('فایل ZIP معتبر نیست', 'danger');
            redirect(url('admin/themes/install'));
        }

        $themeRoot = $this->findThemeRoot($zip);
        if ($themeRoot === null) {
            $zip->close();
            flash('فایل index.php در ZIP یافت نشد. ساختار قالب نامعتبر است.', 'danger');
            redirect(url('admin/themes/install'));
        }

        $slug = $this->extractSlug($zip, $themeRoot, $file['name']);
        if (!preg_match('/^[a-z0-9_\-]+$/', $slug)) {
            $zip->close();
            flash('نام قالب (slug) نامعتبر — فقط حروف انگلیسی کوچک، عدد و خط تیره', 'danger');
            redirect(url('admin/themes/install'));
        }

        $themesDir = BASE_PATH . '/views/menu/themes';
        $targetDir = $themesDir . '/' . $slug;

        // بک‌آپ قالب قبلی
        if (is_dir($targetDir)) {
            $backupName = $slug . '.bak-' . time();
            rename($targetDir, $themesDir . '/' . $backupName);
        }

        if (!mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            $zip->close();
            flash('خطا در ساخت پوشه قالب', 'danger');
            redirect(url('admin/themes/install'));
        }

        $extracted = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);

            if ($themeRoot !== '') {
                if (strpos($entryName, $themeRoot) !== 0) continue;
                $relativePath = substr($entryName, strlen($themeRoot));
            } else {
                $relativePath = $entryName;
            }

            if ($relativePath === '' || $relativePath === '/') continue;
            if (strpos($relativePath, '..') !== false) continue;
            if (strpos(basename($relativePath), '.') === 0) continue;

            $destPath = $targetDir . '/' . ltrim($relativePath, '/');

            if (substr($entryName, -1) === '/') {
                if (!is_dir($destPath)) mkdir($destPath, 0755, true);
                continue;
            }

            $parentDir = dirname($destPath);
            if (!is_dir($parentDir)) mkdir($parentDir, 0755, true);

            $content = $zip->getFromIndex($i);
            if ($content !== false) {
                file_put_contents($destPath, $content);
                $extracted++;
            }
        }

        $zip->close();

        if (!file_exists($targetDir . '/index.php')) {
            flash('خطا: فایل index.php پس از استخراج یافت نشد', 'danger');
            redirect(url('admin/themes/install'));
        }

        flash("قالب «{$slug}» با موفقیت نصب شد ({$extracted} فایل)", 'success');
        redirect(url('admin/themes/install'));
    }

    // ─── Helpers ───

    /**
     * اسکن همه قالب‌ها (شامل غیرفعال‌ها)
     */
    private function scanAllThemes(): array
    {
        $themesDir = BASE_PATH . '/views/menu/themes';
        if (!is_dir($themesDir)) return [];

        $themes = [];
        foreach (scandir($themesDir) as $dir) {
            if ($dir === '.' || $dir === '..') continue;
            if (strpos($dir, '.bak-') !== false) continue;

            $fullPath = $themesDir . '/' . $dir;
            if (!is_dir($fullPath) || !file_exists($fullPath . '/index.php')) continue;

            $info = [];
            if (file_exists($fullPath . '/info.json')) {
                $info = json_decode(file_get_contents($fullPath . '/info.json'), true) ?: [];
            }

            $isDisabled = file_exists($fullPath . '/.disabled');

            // محاسبه حجم فولدر
            $size = $this->directorySize($fullPath);

            // تعداد فایل‌ها
            $fileCount = $this->countFiles($fullPath);

            $themes[$dir] = [
                'name'        => $info['name']        ?? $dir,
                'name_en'     => $info['name_en']     ?? $dir,
                'slug'        => $dir,
                'version'     => $info['version']     ?? '1.0.0',
                'author'      => $info['author']      ?? 'ناشناس',
                'description' => $info['description'] ?? '',
                'icon'        => $info['icon']        ?? 'bi-palette',
                'colors'      => $info['colors']      ?? [],
                'features'    => $info['features']    ?? [],
                'active'      => !$isDisabled,
                'is_default'  => $dir === 'starter',
                'file_count'  => $fileCount,
                'size'        => $size,
                'size_human'  => $this->humanSize($size),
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

    private function findRestaurantsUsingTheme(string $slug): array
    {
        $db = DB::connection();
        $restaurants = $db->query(
            "SELECT name, settings FROM restaurants WHERE owner_id = ?",
            [Auth::id()]
        );

        $names = [];
        foreach ($restaurants as $r) {
            $s = json_decode($r->settings ?? '{}', true) ?: [];
            if (($s['menu_theme'] ?? 'starter') === $slug) {
                $names[] = $r->name;
            }
        }
        return $names;
    }

    private function findThemeRoot(\ZipArchive $zip): ?string
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            if (basename($zip->getNameIndex($i)) === 'index.php') {
                $dir = dirname($zip->getNameIndex($i));
                return $dir === '.' ? '' : rtrim($dir, '/') . '/';
            }
        }
        return null;
    }

    private function extractSlug(\ZipArchive $zip, string $themeRoot, string $fileName): string
    {
        $infoContent = $zip->getFromName($themeRoot . 'info.json');
        if ($infoContent !== false) {
            $info = json_decode($infoContent, true);
            if (!empty($info['slug'])) return strtolower(trim($info['slug']));
        }

        if ($themeRoot !== '') {
            $parts = array_filter(explode('/', $themeRoot));
            $folderName = end($parts);
            if ($folderName) return strtolower(preg_replace('/[^a-z0-9_\-]/', '', $folderName));
        }

        $name = pathinfo($fileName, PATHINFO_FILENAME);
        return strtolower(preg_replace('/[^a-z0-9_\-]/', '', $name)) ?: 'theme-' . time();
    }

    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) return;
        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }

    private function directorySize(string $dir): int
    {
        $size = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $size += $file->getSize();
        }
        return $size;
    }

    private function countFiles(string $dir): int
    {
        $count = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile()) $count++;
        }
        return $count;
    }

    private function humanSize(int $bytes): string
    {
        if ($bytes < 1024) return $bytes . ' B';
        if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
        return round($bytes / 1048576, 1) . ' MB';
    }
}