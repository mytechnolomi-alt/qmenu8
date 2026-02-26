<?php
/**
 * QMenu — نقطه ورود
 * بدون نیاز به .htaccess کار می‌کنه
 * آدرس‌ها: index.php?url=login یا index.php?url=admin/dashboard
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

define('BASE_PATH', __DIR__);
define('STORAGE_PATH', BASE_PATH . '/storage');

$config = require BASE_PATH . '/config/app.php';
define('APP_DEBUG', $config['debug'] ?? false);

if (APP_DEBUG) {
    ini_set('display_errors', 1);
}

session_start();

// Autoloader
spl_autoload_register(function ($class) {
    $map = [
        'Core\\'  => BASE_PATH . '/core/',
        'App\\'   => BASE_PATH . '/app/',
    ];
    foreach ($map as $prefix => $dir) {
        if (strpos($class, $prefix) === 0) {
            $relative = str_replace($prefix, '', $class);
            $file = $dir . str_replace('\\', '/', $relative) . '.php';
            if (file_exists($file)) {
                require_once $file;
                return;
            }
        }
    }
});

// کامپوننت‌ها
require_once BASE_PATH . '/components/db/init.php';
if (file_exists(BASE_PATH . '/components/upload/init.php')) {
    require_once BASE_PATH . '/components/upload/init.php';
}

// هسته
require_once BASE_PATH . '/core/Helpers.php';
date_default_timezone_set($config['timezone'] ?? 'Asia/Tehran');

// مسیرها و اجرا
require BASE_PATH . '/config/routes.php';
Core\Router::dispatch();
