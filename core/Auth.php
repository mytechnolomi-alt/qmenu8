<?php

namespace Core;

use Components\Db\DB;

/**
 * Auth — احراز هویت
 */
class Auth
{
    private static ?object $user = null;

    /**
     * ورود کاربر
     */
    public static function login(object $user, bool $remember = false): void
    {
        $_SESSION['user_id'] = $user->id;
        $_SESSION['user_role'] = $user->role ?? 'owner';
        $_SESSION['logged_in_at'] = time();

        self::$user = $user;
        session_regenerate_id(true);
    }

    /**
     * خروج
     */
    public static function logout(): void
    {
        self::$user = null;
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }

        session_destroy();
    }

    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public static function guest(): bool
    {
        return !self::check();
    }

    /**
     * دریافت کاربر فعلی
     */
    public static function user(): ?object
    {
        if (self::$user) return self::$user;
        if (!self::check()) return null;

        $db = DB::connection();
        self::$user = $db->find('owners', $_SESSION['user_id']);

        return self::$user;
    }

    public static function id(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    public static function role(): ?string
    {
        return $_SESSION['user_role'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'superadmin';
    }

    /**
     * تلاش برای ورود
     */
    public static function attempt(string $email, string $password): ?object
    {
        $db = DB::connection();
        $user = $db->findBy('owners', [
            'email'      => $email,
            'status !='  => 'suspended',
        ]);

        if ($user && password_verify($password, $user->password)) {
            $db->update('owners', [
                'last_login_at' => date('Y-m-d H:i:s'),
                'last_login_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ], ['id' => $user->id]);

            return $user;
        }

        return null;
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * تولید توکن بازیابی رمز
     */
    public static function generateResetToken(string $email): ?string
    {
        $db = DB::connection();
        $user = $db->findBy('owners', ['email' => $email]);

        if (!$user) return null;

        $token = bin2hex(random_bytes(32));

        $db->insert('password_resets', [
            'email'      => $email,
            'token'      => hash('sha256', $token),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $token;
    }
}
