<?php

namespace Core;

/**
 * Response — خروجی JSON و HTML
 */
class Response
{
    /**
     * پاسخ JSON موفق
     */
    public static function json($data = null, string $message = '', int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => $status >= 200 && $status < 300,
            'message' => $message,
            'data'    => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        exit;
    }

    /**
     * پاسخ JSON خطا
     */
    public static function jsonError(string $message, int $status = 400, $errors = null): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * رندر ویو HTML
     */
    public static function view(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);

        extract($data);

        $viewPath = BASE_PATH . '/views/' . str_replace('.', '/', $view) . '.php';

        if (!file_exists($viewPath)) {
            die("View not found: {$view}");
        }

        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        echo $content;
        exit;
    }

    /**
     * رندر ویو با لایه‌اوت
     */
    public static function render(string $view, array $data = [], string $layout = 'admin.layouts.app'): void
    {
        extract($data);

        $viewPath = BASE_PATH . '/views/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($viewPath)) {
            die("View not found: {$view}");
        }

        ob_start();
        require $viewPath;
        $pageContent = ob_get_clean();

        $layoutPath = BASE_PATH . '/views/' . str_replace('.', '/', $layout) . '.php';
        if (!file_exists($layoutPath)) {
            die("Layout not found: {$layout}");
        }

        require $layoutPath;
        exit;
    }

    /**
     * ریدایرکت
     */
    public static function redirect(string $url, int $status = 302): void
    {
        header("Location: {$url}", true, $status);
        exit;
    }

    /**
     * برگشت به صفحه قبل
     */
    public static function back(string $fallback = '/'): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? $fallback;
        self::redirect($referer);
    }

    /**
     * ریدایرکت با پیام فلش
     */
    public static function redirectWithMessage(string $url, string $message, string $type = 'success'): void
    {
        $_SESSION['flash'] = [
            'message' => $message,
            'type'    => $type,
        ];
        self::redirect($url);
    }

    /**
     * صفحه خطا
     */
    public static function error(string $message = '', int $status = 404): void
    {
        http_response_code($status);

        $errorPage = BASE_PATH . "/views/errors/{$status}.php";
        if (file_exists($errorPage)) {
            require $errorPage;
        } else {
            echo "<h1>Error {$status}</h1><p>{$message}</p>";
        }
        exit;
    }

    /**
     * خروجی ابورت
     */
    public static function abort(int $status = 403, string $message = ''): void
    {
        if (self::isAjax()) {
            self::jsonError($message ?: 'دسترسی غیرمجاز', $status);
        }
        self::error($message, $status);
    }

    /**
     * آیا درخواست AJAX هست؟
     */
    public static function isAjax(): bool
    {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}
