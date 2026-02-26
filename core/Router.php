<?php

namespace Core;

/**
 * Router — مسیریاب
 * بدون نیاز به .htaccess
 * آدرس‌ها: index.php?url=admin/dashboard
 */
class Router
{
    private static array $routes = [];
    private static string $prefix = '';
    private static array $currentMiddleware = [];

    // ── ثبت مسیرها ──

    public static function get(string $uri, $action): void
    {
        self::addRoute('GET', $uri, $action);
    }

    public static function post(string $uri, $action): void
    {
        self::addRoute('POST', $uri, $action);
    }

    public static function put(string $uri, $action): void
    {
        self::addRoute('PUT', $uri, $action);
    }

    public static function delete(string $uri, $action): void
    {
        self::addRoute('DELETE', $uri, $action);
    }

    /**
     * CRUD Resource
     */
    public static function resource(string $uri, string $controller): void
    {
        self::get($uri, [$controller, 'index']);
        self::get("{$uri}/create", [$controller, 'create']);
        self::post($uri, [$controller, 'store']);
        self::get("{$uri}/{id}", [$controller, 'show']);
        self::get("{$uri}/{id}/edit", [$controller, 'edit']);
        self::post("{$uri}/{id}", [$controller, 'update']);
        self::post("{$uri}/{id}/delete", [$controller, 'destroy']);
    }

    /**
     * گروه‌بندی
     */
    public static function group(array $options, callable $callback): void
    {
        $prevPrefix = self::$prefix;
        $prevMiddleware = self::$currentMiddleware;

        if (isset($options['prefix'])) {
            self::$prefix .= '/' . trim($options['prefix'], '/');
        }

        if (isset($options['middleware'])) {
            $mw = is_array($options['middleware']) ? $options['middleware'] : [$options['middleware']];
            self::$currentMiddleware = array_merge(self::$currentMiddleware, $mw);
        }

        $callback();

        self::$prefix = $prevPrefix;
        self::$currentMiddleware = $prevMiddleware;
    }

    /**
     * اجرا
     */
    public static function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];

        // پشتیبانی از _method برای PUT/DELETE
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }

        // دریافت URI از query string: index.php?url=admin/dashboard
        $uri = '/' . trim($_GET['url'] ?? '', '/');

        foreach (self::$routes as $route) {
            if ($route['method'] !== $method) continue;

            $pattern = self::buildPattern($route['uri']);

            if (preg_match($pattern, $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // اجرای میدلورها
                foreach ($route['middleware'] as $mw) {
                    $class = self::resolveMiddleware($mw);
                    if ($class) {
                        $result = (new $class)->handle($params);
                        if ($result === false) return;
                    }
                }

                // اجرای اکشن
                // فقط مقادیر (بدون اسم کلید) — حل مشکل named parameter
                $values = array_values($params);
                self::executeAction($route['action'], $values);
                return;
            }
        }

        // 404
        Response::error('صفحه مورد نظر یافت نشد', 404);
    }

    /**
     * تولید URL
     * مثال: url('admin/dashboard') → index.php?url=admin/dashboard
     */
    public static function url(string $path = '', array $params = []): string
    {
        $path = trim($path, '/');

        foreach ($params as $key => $value) {
            $path = str_replace("{{$key}}", $value, $path);
        }

        if ($path === '') {
            return 'index.php';
        }

        return 'index.php?url=' . $path;
    }

    // ── داخلی ──

    private static function addRoute(string $method, string $uri, $action): void
    {
        $fullUri = self::$prefix ? self::$prefix . '/' . trim($uri, '/') : '/' . trim($uri, '/');
        $fullUri = '/' . trim($fullUri, '/');

        self::$routes[] = [
            'method'     => $method,
            'uri'        => $fullUri,
            'action'     => $action,
            'middleware'  => self::$currentMiddleware,
        ];
    }

    private static function buildPattern(string $uri): string
    {
        $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $uri);
        $pattern = preg_replace('/\{(\w+)\?\}/', '(?P<$1>[^/]*)?', $pattern);
        return '#^' . $pattern . '/?$#';
    }

    private static function resolveMiddleware(string $name): ?string
    {
        $map = [
            'auth'    => \App\Middleware\AuthMiddleware::class,
            'guest'   => \App\Middleware\GuestMiddleware::class,
            'admin'   => \App\Middleware\AdminMiddleware::class,
            'api'     => \App\Middleware\ApiMiddleware::class,
        ];

        return $map[$name] ?? null;
    }

    private static function executeAction($action, array $params): void
    {
        if (is_callable($action)) {
            call_user_func_array($action, $params);
            return;
        }

        if (is_array($action) && count($action) === 2) {
            [$class, $method] = $action;
            $controller = new $class();
            call_user_func_array([$controller, $method], $params);
            return;
        }

        if (is_string($action) && str_contains($action, '@')) {
            [$class, $method] = explode('@', $action);
            $controller = new $class();
            call_user_func_array([$controller, $method], $params);
        }
    }
}
