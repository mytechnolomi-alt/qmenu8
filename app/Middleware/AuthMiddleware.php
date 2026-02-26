<?php

namespace App\Middleware;

use Core\Middleware;
use Core\Auth;
use Core\Response;

class AuthMiddleware extends Middleware
{
    public function handle(array $params = []): bool
    {
        if (!Auth::check()) {
            if (is_ajax()) {
                Response::jsonError('لطفاً وارد شوید', 401);
            }
            flash('لطفاً ابتدا وارد شوید', 'warning');
            redirect(url('login'));
            return false;
        }

        $user = Auth::user();

        // کاربر در دیتابیس وجود ندارد (مثلاً بعد از ریست دیتابیس)
        if (!$user) {
            Auth::logout();
            flash('لطفاً دوباره وارد شوید', 'warning');
            redirect(url('login'));
            return false;
        }

        if ($user->status === 'suspended') {
            Auth::logout();
            flash('حساب کاربری شما مسدود شده', 'danger');
            redirect(url('login'));
            return false;
        }

        return true;
    }
}
