<?php

namespace App\Controllers\Auth;

use Core\Auth;
use Core\Response;
use Core\Validator;
use Components\Db\DB;

class AuthController
{
    public function loginForm(): void
    {
        Response::render('auth.login', ['pageTitle' => 'ورود'], 'auth.layouts.app');
    }

    public function login(): void
    {
        if (!verify_csrf()) {
            flash('توکن امنیتی نامعتبر است', 'danger');
            redirect(url('login'));
        }

        $validator = Validator::make($_POST, [
            'email'    => 'required|email',
            'password' => 'required|min:6',
        ]);

        if ($validator->fails()) {
            set_old_input();
            flash($validator->firstError(), 'danger');
            redirect(url('login'));
        }

        $user = Auth::attempt($_POST['email'], $_POST['password']);

        if (!$user) {
            set_old_input();
            flash('ایمیل یا رمز عبور اشتباه است', 'danger');
            redirect(url('login'));
        }

        Auth::login($user);
        clear_old_input();
        flash('خوش آمدید ' . e($user->name), 'success');
        redirect(url('admin/dashboard'));
    }

    public function registerForm(): void
    {
        Response::render('auth.register', ['pageTitle' => 'ثبت‌نام'], 'auth.layouts.app');
    }

    public function register(): void
    {
        if (!verify_csrf()) {
            flash('توکن امنیتی نامعتبر', 'danger');
            redirect(url('register'));
        }

        $validator = Validator::make($_POST, [
            'name'     => 'required|min:2|max:100',
            'email'    => 'required|email|unique:owners,email',
            'phone'    => 'required|phone',
            'password' => 'required|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            set_old_input();
            flash($validator->firstError(), 'danger');
            redirect(url('register'));
        }

        $db = DB::connection();

        $userId = $db->insert('owners', [
            'name'       => clean($_POST['name']),
            'email'      => strtolower(trim($_POST['email'])),
            'phone'      => to_english_num($_POST['phone']),
            'password'   => Auth::hashPassword($_POST['password']),
            'status'     => 'active',
            'role'       => 'owner',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = $db->find('owners', $userId);
        Auth::login($user);
        clear_old_input();

        flash('ثبت‌نام با موفقیت انجام شد!', 'success');
        redirect(url('admin/restaurants/create'));
    }

    public function logout(): void
    {
        Auth::logout();
        flash('با موفقیت خارج شدید', 'success');
        redirect(url('login'));
    }

    public function forgotForm(): void
    {
        Response::render('auth.forgot-password', ['pageTitle' => 'فراموشی رمز عبور'], 'auth.layouts.app');
    }

    public function forgotPassword(): void
    {
        if (!verify_csrf()) {
            flash('توکن نامعتبر', 'danger');
            redirect(url('forgot-password'));
        }

        $validator = Validator::make($_POST, ['email' => 'required|email']);

        if ($validator->fails()) {
            flash($validator->firstError(), 'danger');
            redirect(url('forgot-password'));
        }

        Auth::generateResetToken($_POST['email']);
        flash('اگر ایمیل در سیستم ثبت باشد، لینک بازیابی ارسال خواهد شد', 'success');
        redirect(url('login'));
    }
}
