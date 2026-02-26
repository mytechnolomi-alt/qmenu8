<?php

namespace App\Controllers\Admin;

use Core\Response;
use Core\Auth;
use Components\Db\DB;

class DashboardController
{
    public function index(): void
    {
        $db = DB::connection();
        $user = Auth::user();

        if (!$user) {
            Auth::logout();
            redirect(url('login'));
            return;
        }

        $uid = $user->id;

        $restaurantCount = $db->count('restaurants', ['owner_id' => $uid]);

        // تعداد آیتم‌های منو
        $itemCount = 0;
        try {
            $itemCount = (int) $db->queryValue(
                "SELECT COUNT(*) FROM menu_items WHERE restaurant_id IN (SELECT id FROM restaurants WHERE owner_id = ?)",
                [$uid]
            );
        } catch (\Throwable $e) {
            // جدول هنوز نساخته شده
        }

        Response::render('admin.dashboard', [
            'pageTitle'       => 'داشبورد',
            'user'            => $user,
            'restaurantCount' => $restaurantCount,
            'itemCount'       => $itemCount,
        ]);
    }
}
