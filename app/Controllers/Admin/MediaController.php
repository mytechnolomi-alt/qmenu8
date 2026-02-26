<?php

namespace App\Controllers\Admin;

use Core\Auth;
use Core\Response;
use Components\Db\DB;

class MediaController
{
    /**
     * صفحه مدیریت رسانه
     */
    public function index(): void
    {
        $db = DB::connection();
        $type = $_GET['type'] ?? '';
        $search = trim($_GET['q'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 24;

        $filters = [
            'per_page' => $perPage,
            'page' => $page,
            'order_by' => 'created_at',
            'order_dir' => 'DESC',
        ];
        if (Auth::id()) $filters['user_id'] = Auth::id();
        if ($type) $filters['type'] = $type;
        if ($search) $filters['search'] = $search;

        $result = uploader()->getFiles($filters);

        // بررسی استفاده هر فایل
        foreach ($result['files'] as $file) {
            $file->usage_count = $this->getUsageCount($db, (int)$file->id);
        }

        Response::render('admin.media.index', [
            'pageTitle' => 'مدیریت رسانه',
            'files'     => $result['files'],
            'total'     => $result['total'],
            'pages'     => $result['pages'],
            'page'      => $result['page'],
            'type'      => $type,
            'search'    => $search,
        ]);
    }

    /**
     * آپلود فایل جدید (AJAX)
     */
    public function upload(): void
    {
        if (!isset($_FILES['file'])) {
            $this->sendJson(['success' => false, 'message' => 'فایلی ارسال نشده'], 400);
            return;
        }

        $err = $_FILES['file']['error'] ?? -1;
        if ($err !== UPLOAD_ERR_OK) {
            $msgs = [
                1 => 'حجم فایل بیش از حد مجاز php.ini',
                2 => 'حجم فایل بیش از حد مجاز فرم',
                3 => 'فایل بطور ناقص آپلود شد',
                4 => 'فایلی انتخاب نشده',
                6 => 'پوشه موقت PHP وجود ندارد',
                7 => 'نوشتن فایل روی دیسک ناموفق بود — پوشه temp ویندوز را بررسی کنید',
                8 => 'آپلود توسط یک افزونه PHP متوقف شد',
            ];
            $msg = $msgs[$err] ?? "خطای ناشناخته (کد: {$err})";
            $this->sendJson(['success' => false, 'message' => $msg], 400);
            return;
        }

        $folder = $_POST['folder'] ?? 'general';

        try {
            $result = uploader()->upload($_FILES['file'], $folder, [
                'allowed_types' => ['image', 'video'],
                'allowed_extensions' => ['jpg','jpeg','png','webp','gif','svg','mp4','webm','mov'],
                'max_size' => 50 * 1024 * 1024,
                'user_id' => Auth::id(),
            ]);

            if ($result['success']) {
                $this->sendJson(['success' => true, 'data' => $result['data']]);
            } else {
                $this->sendJson(['success' => false, 'message' => $result['message']], 400);
            }
        } catch (\Throwable $e) {
            $this->sendJson(['success' => false, 'message' => 'خطای سرور: ' . $e->getMessage()], 500);
        }
    }

    /**
     * حذف فایل (AJAX)
     */
    public function delete(): void
    {
        $fileId = (int)($_POST['file_id'] ?? 0);
        if (!$fileId) {
            $this->sendJson(['success' => false, 'message' => 'شناسه نامعتبر'], 400);
            return;
        }

        $db = DB::connection();
        $usage = $this->getUsageCount($db, $fileId);

        if ($usage > 0) {
            $this->sendJson(['success' => false, 'message' => "این فایل در {$usage} مورد استفاده شده و قابل حذف نیست"], 400);
            return;
        }

        try {
            uploader()->delete($fileId);
            $this->sendJson(['success' => true]);
        } catch (\Throwable $e) {
            $this->sendJson(['success' => false, 'message' => 'خطا در حذف: ' . $e->getMessage()], 500);
        }
    }

    /**
     * لیست فایل‌ها برای مودال انتخاب (AJAX)
     */
    public function list(): void
    {
        $type = $_GET['type'] ?? '';
        $search = trim($_GET['q'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));

        $filters = [
            'per_page' => 24,
            'page' => $page,
            'order_by' => 'created_at',
            'order_dir' => 'DESC',
        ];
        if (Auth::id()) $filters['user_id'] = Auth::id();
        if ($type) $filters['type'] = $type;
        if ($search) $filters['search'] = $search;

        $result = uploader()->getFiles($filters);

        $this->sendJson([
            'success' => true,
            'files'   => $result['files'],
            'total'   => $result['total'],
            'pages'   => $result['pages'],
            'page'    => $result['page'],
        ]);
    }

    /**
     * جزئیات یک فایل (AJAX)
     */
    public function detail(string $id): void
    {
        $file = uploader()->getFile((int)$id);
        if (!$file) {
            $this->sendJson(['success' => false, 'message' => 'فایل یافت نشد'], 404);
            return;
        }

        $db = DB::connection();
        $file->usage_count = $this->getUsageCount($db, (int)$id);

        $this->sendJson(['success' => true, 'file' => $file]);
    }

    /**
     * ارسال JSON مستقیم — بدون wrapper اضافی Response::json
     */
    private function sendJson(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * محاسبه تعداد استفاده
     */
    private function getUsageCount(DB $db, int $mediaId): int
    {
        $count = 0;

        try {
            $count += (int)$db->queryValue(
                "SELECT COUNT(*) FROM menu_items WHERE cover_image_id=? OR archive_image_id=? OR video_id=?",
                [$mediaId, $mediaId, $mediaId]
            );
        } catch (\Throwable $e) {}

        try {
            $count += (int)$db->queryValue(
                "SELECT COUNT(*) FROM item_images WHERE media_id=?", [$mediaId]
            );
        } catch (\Throwable $e) {}

        try {
            $count += (int)$db->queryValue(
                "SELECT COUNT(*) FROM item_variations WHERE cover_image_id=? OR video_id=?",
                [$mediaId, $mediaId]
            );
        } catch (\Throwable $e) {}

        try {
            $count += (int)$db->queryValue(
                "SELECT COUNT(*) FROM item_variation_images WHERE media_id=?", [$mediaId]
            );
        } catch (\Throwable $e) {}

        try {
            $count += (int)$db->queryValue(
                "SELECT COUNT(*) FROM restaurants WHERE logo_id=? OR cover_id=?", [$mediaId, $mediaId]
            );
        } catch (\Throwable $e) {}

        try {
            $count += (int)$db->queryValue(
                "SELECT COUNT(*) FROM categories WHERE image_id=?", [$mediaId]
            );
        } catch (\Throwable $e) {}

        return $count;
    }
}