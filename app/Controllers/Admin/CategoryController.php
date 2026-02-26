<?php

namespace App\Controllers\Admin;

use Core\Auth;
use Core\Response;
use Core\Validator;
use Components\Db\DB;

class CategoryController
{
    private function getRestaurant(int $restaurantId): ?object
    {
        return DB::connection()->findBy('restaurants', [
            'id'       => $restaurantId,
            'owner_id' => Auth::id(),
        ]);
    }

    /**
     * لیست دسته‌بندی‌ها
     */
    public function index(string $restaurantId): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) abort(404);

        $db = DB::connection();

        $categories = $db->from('categories')
            ->where('restaurant_id', $restaurantId)
            ->orderBy('sort_order')
            ->get();

        // تعداد آیتم هر دسته
        foreach ($categories as $cat) {
            $cat->items_count = (int)$db->queryValue(
                "SELECT COUNT(*) FROM item_categories WHERE category_id = ?", [(int)$cat->id]
            );
        }

        Response::render('admin.categories.index', [
            'pageTitle'   => 'دسته‌بندی‌ها — ' . $restaurant->name,
            'restaurant'  => $restaurant,
            'categories'  => $categories,
        ]);
    }

    /**
     * فرم ایجاد
     */
    public function create(string $restaurantId): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) abort(404);

        Response::render('admin.categories.create', [
            'pageTitle'  => 'دسته‌بندی جدید',
            'restaurant' => $restaurant,
        ]);
    }

    /**
     * ذخیره
     */
    public function store(string $restaurantId): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) abort(404);

        if (!verify_csrf()) {
            flash('توکن نامعتبر', 'danger');
            redirect(url("admin/restaurants/{$restaurantId}/categories/create"));
        }

        $validator = Validator::make($_POST, [
            'name' => 'required|min:2|max:150',
        ]);

        if ($validator->fails()) {
            set_old_input();
            flash($validator->firstError(), 'danger');
            redirect(url("admin/restaurants/{$restaurantId}/categories/create"));
        }

        $db = DB::connection();

        // ساخت slug یکتا
        $baseSlug = slug_en($_POST['name']) ?: 'cat-' . time();
        $slugVal = $baseSlug;
        $i = 1;
        while ($db->exists('categories', ['restaurant_id' => $restaurantId, 'slug' => $slugVal])) {
            $slugVal = $baseSlug . '-' . $i++;
        }

        // بیشترین sort_order
        $maxSort = $db->queryValue("SELECT COALESCE(MAX(sort_order),0) FROM categories WHERE restaurant_id = ?", [$restaurantId]);

        $db->insert('categories', [
            'restaurant_id' => $restaurantId,
            'name'          => clean($_POST['name']),
            'slug'          => $slugVal,
            'description'   => clean($_POST['description'] ?? ''),
            'icon'          => clean($_POST['icon'] ?? ''),
            'sort_order'    => $maxSort + 1,
            'is_active'     => isset($_POST['is_active']) ? 1 : 0,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        clear_old_input();
        flash('دسته‌بندی اضافه شد', 'success');
        redirect(url("admin/restaurants/{$restaurantId}/categories"));
    }

    /**
     * فرم ویرایش
     */
    public function edit(string $restaurantId, string $id): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) abort(404);

        $category = DB::connection()->findBy('categories', [
            'id'            => $id,
            'restaurant_id' => $restaurantId,
        ]);
        if (!$category) abort(404);

        Response::render('admin.categories.edit', [
            'pageTitle'  => 'ویرایش: ' . $category->name,
            'restaurant' => $restaurant,
            'category'   => $category,
        ]);
    }

    /**
     * بروزرسانی
     */
    public function update(string $restaurantId, string $id): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) abort(404);

        if (!verify_csrf()) {
            flash('توکن نامعتبر', 'danger');
            back("admin/restaurants/{$restaurantId}/categories");
        }

        $validator = Validator::make($_POST, [
            'name' => 'required|min:2|max:150',
        ]);

        if ($validator->fails()) {
            set_old_input();
            flash($validator->firstError(), 'danger');
            redirect(url("admin/restaurants/{$restaurantId}/categories/{$id}/edit"));
        }

        $db = DB::connection();
        $db->update('categories', [
            'name'        => clean($_POST['name']),
            'description' => clean($_POST['description'] ?? ''),
            'icon'        => clean($_POST['icon'] ?? ''),
            'is_active'   => isset($_POST['is_active']) ? 1 : 0,
            'updated_at'  => now(),
        ], ['id' => $id, 'restaurant_id' => $restaurantId]);

        clear_old_input();
        flash('دسته‌بندی بروزرسانی شد', 'success');
        redirect(url("admin/restaurants/{$restaurantId}/categories"));
    }

    /**
     * حذف
     */
    public function destroy(string $restaurantId, string $id): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) abort(404);

        if (!verify_csrf()) {
            flash('توکن نامعتبر', 'danger');
            back("admin/restaurants/{$restaurantId}/categories");
        }

        $db = DB::connection();
        $itemCount = (int)$db->queryValue(
            "SELECT COUNT(*) FROM item_categories WHERE category_id = ?", [(int)$id]
        );

        if ($itemCount > 0) {
            flash("این دسته‌بندی {$itemCount} آیتم داره. اول آیتم‌ها رو حذف یا جابجا کن.", 'danger');
        } else {
            $db->delete('categories', ['id' => $id, 'restaurant_id' => $restaurantId]);
            flash('دسته‌بندی حذف شد', 'success');
        }

        redirect(url("admin/restaurants/{$restaurantId}/categories"));
    }

    /**
     * تغییر ترتیب (AJAX)
     */
    public function reorder(string $restaurantId): void
    {
        $restaurant = $this->getRestaurant((int) $restaurantId);
        if (!$restaurant) Response::jsonError('Unauthorized', 403);

        $ids = json_decode(file_get_contents('php://input'), true)['ids'] ?? [];
        $db = DB::connection();

        foreach ($ids as $order => $catId) {
            $db->update('categories', ['sort_order' => $order], [
                'id'            => $catId,
                'restaurant_id' => $restaurantId,
            ]);
        }

        Response::json(['success' => true]);
    }
}
