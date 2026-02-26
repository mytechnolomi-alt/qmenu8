<?php

namespace App\Controllers\Admin;

use Core\Auth;
use Core\Response;
use Components\Db\DB;

class MenuSettingsController
{
    /**
     * کلیدهای مجاز تنظیمات نمایش منو
     */
    private const DISPLAY_KEYS = [
        'cover_image',
        'gallery',
        'video',
        'category',
        'calories',
        'prep_time',
        'description',
        'price',
        'allergens',
        'ingredients',
    ];

    private function getRestaurant(int $restaurantId): ?object
    {
        return DB::connection()->findBy('restaurants', [
            'id'       => $restaurantId,
            'owner_id' => Auth::id(),
        ]);
    }

    /**
     * نمایش صفحه تنظیمات منو
     */
    public function index(string $rid): void
    {
        $restaurant = $this->getRestaurant((int) $rid);
        if (!$restaurant) abort(404, 'رستوران یافت نشد');

        $settings = json_decode($restaurant->settings ?? '{}', true) ?: [];
        $display  = $settings['menu_display'] ?? [];

        // مقدار پیش‌فرض: همه فعال
        foreach (self::DISPLAY_KEYS as $key) {
            if (!isset($display[$key])) {
                $display[$key] = true;
            }
        }

        Response::render('dashboard.menu-settings', [
            'pageTitle'    => 'تنظیمات نمایش منو — ' . $restaurant->name,
            'display'      => $display,
            'restaurant'   => $restaurant,
            'restaurantId' => (int) $rid,
        ]);
    }

    /**
     * ذخیره تنظیمات
     */
    public function update(string $rid): void
    {
        $restaurant = $this->getRestaurant((int) $rid);
        if (!$restaurant) abort(404, 'رستوران یافت نشد');

        if (!verify_csrf()) {
            flash('توکن نامعتبر', 'danger');
            redirect(url("admin/restaurants/{$rid}/menu-settings"));
        }

        $db = DB::connection();
        $restaurantId = (int) $rid;

        $settings = json_decode($restaurant->settings ?? '{}', true) ?: [];

        $display = [];
        foreach (self::DISPLAY_KEYS as $key) {
            $display[$key] = isset($_POST[$key]) ? true : false;
        }

        $settings['menu_display'] = $display;

        $db->update('restaurants', [
            'settings'   => json_encode($settings, JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ], ['id' => $restaurantId]);

        flash('تنظیمات منو با موفقیت ذخیره شد.', 'success');
        redirect(url("admin/restaurants/{$restaurantId}/menu-settings"));
    }
}