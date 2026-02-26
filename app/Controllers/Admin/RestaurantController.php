<?php

namespace App\Controllers\Admin;

use Core\Auth;
use Core\Response;
use Components\Db\DB;

class RestaurantController
{
    private function getDb()
    {
        return DB::connection();
    }

    /**
     * لیست رستوران‌های کاربر
     */
    public function index(): void
    {
        $db = $this->getDb();
        $restaurants = $db->query(
            "SELECT r.*, mf.file_url AS logo_url
             FROM restaurants r
             LEFT JOIN media_files mf ON r.logo_id = mf.id
             WHERE r.owner_id = ?
             ORDER BY r.created_at DESC",
            [Auth::id()]
        );

        Response::render('admin.restaurants.index', [
            'pageTitle'   => 'رستوران‌ها',
            'restaurants' => $restaurants,
        ]);
    }

    /**
     * فرم ایجاد رستوران
     */
    public function create(): void
    {
        Response::render('admin.restaurants.create', [
            'pageTitle' => 'رستوران جدید',
        ]);
    }

    /**
     * ذخیره رستوران جدید
     */
    public function store(): void
    {
        if (!verify_csrf()) {
            flash('توکن امنیتی نامعتبر', 'danger');
            redirect(url('admin/restaurants/create'));
        }

        $db   = $this->getDb();
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');

        if (empty($name)) {
            flash('نام رستوران الزامی است', 'danger');
            redirect(url('admin/restaurants/create'));
        }

        if (empty($slug)) {
            $slug = $this->generateSlug($name);
        }
        $slug = $this->sanitizeSlug($slug);

        $existing = $db->findBy('restaurants', ['slug' => $slug]);
        if ($existing) {
            $slug .= '-' . time();
        }

        // logo_id از فرم (آپلود AJAX از طریق MediaController)
        $logoId = !empty($_POST['logo_id']) ? (int) $_POST['logo_id'] : null;

        $db->insert('restaurants', [
            'owner_id'    => Auth::id(),
            'name'        => $name,
            'slug'        => $slug,
            'description' => trim($_POST['description'] ?? ''),
            'phone'       => trim($_POST['phone'] ?? ''),
            'city'        => trim($_POST['city'] ?? ''),
            'address'     => trim($_POST['address'] ?? ''),
            'currency'    => trim($_POST['currency'] ?? 'تومان'),
            'logo_id'     => $logoId,
            'settings'    => json_encode([], JSON_UNESCAPED_UNICODE),
            'is_active'   => 1,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        flash('رستوران «' . e($name) . '» ایجاد شد', 'success');
        redirect(url('admin/restaurants'));
    }

    /**
     * فرم ویرایش رستوران
     */
    public function edit(string $id): void
    {
        $db = $this->getDb();
        $restaurant = $db->findBy('restaurants', [
            'id'       => (int) $id,
            'owner_id' => Auth::id(),
        ]);

        if (!$restaurant) abort(404);

        $logo = null;
        if ($restaurant->logo_id) {
            $logo = $db->findBy('media_files', ['id' => (int) $restaurant->logo_id]);
        }

        Response::render('admin.restaurants.edit', [
            'pageTitle'  => 'ویرایش — ' . $restaurant->name,
            'restaurant' => $restaurant,
            'logo'       => $logo,
        ]);
    }

    /**
     * بروزرسانی رستوران
     */
    public function update(string $id): void
    {
        if (!verify_csrf()) {
            flash('توکن امنیتی نامعتبر', 'danger');
            redirect(url("admin/restaurants/{$id}/edit"));
        }

        $db = $this->getDb();
        $restaurant = $db->findBy('restaurants', [
            'id'       => (int) $id,
            'owner_id' => Auth::id(),
        ]);

        if (!$restaurant) abort(404);

        $name = trim($_POST['name'] ?? '');
        if (empty($name)) {
            flash('نام رستوران الزامی است', 'danger');
            redirect(url("admin/restaurants/{$id}/edit"));
        }

        $slug = trim($_POST['slug'] ?? $restaurant->slug);
        $slug = $this->sanitizeSlug($slug);

        if ($slug !== $restaurant->slug) {
            $existing = $db->findBy('restaurants', ['slug' => $slug]);
            if ($existing && (int)$existing->id !== (int)$id) {
                $slug .= '-' . time();
            }
        }

        // logo_id: حذف / آپلود جدید / حفظ قبلی
        if (isset($_POST['remove_logo']) && $_POST['remove_logo'] === '1') {
            $logoId = null;
        } elseif (!empty($_POST['logo_id'])) {
            $logoId = (int) $_POST['logo_id'];
        } else {
            $logoId = $restaurant->logo_id;
        }

        $db->update('restaurants', [
            'name'        => $name,
            'slug'        => $slug,
            'description' => trim($_POST['description'] ?? ''),
            'phone'       => trim($_POST['phone'] ?? ''),
            'city'        => trim($_POST['city'] ?? ''),
            'address'     => trim($_POST['address'] ?? ''),
            'currency'    => trim($_POST['currency'] ?? 'تومان'),
            'logo_id'     => $logoId,
            'updated_at'  => now(),
        ], ['id' => (int) $id]);

        flash('اطلاعات رستوران بروزرسانی شد', 'success');
        redirect(url("admin/restaurants/{$id}/edit"));
    }

    // ─── Helpers ───

    private function generateSlug(string $name): string
    {
        $slug = mb_strtolower($name);
        $slug = preg_replace('/[^\p{L}\p{N}\s\-]/u', '', $slug);
        $slug = preg_replace('/[\s\-]+/', '-', $slug);
        $slug = trim($slug, '-');

        if (empty($slug) || !preg_match('/[a-z]/', $slug)) {
            $slug = 'restaurant-' . time();
        }

        return $slug;
    }

    private function sanitizeSlug(string $slug): string
    {
        $slug = mb_strtolower($slug);
        $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        return trim($slug, '-') ?: 'restaurant-' . time();
    }
}