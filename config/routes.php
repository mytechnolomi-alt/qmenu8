<?php

use Core\Router;

// ── صفحه اصلی → ورود ──
Router::get('/', function () {
    redirect(url('login'));
});

// ── احراز هویت (فقط مهمان) ──
Router::group(['prefix' => '', 'middleware' => 'guest'], function () {
    Router::get('/login', [\App\Controllers\Auth\AuthController::class, 'loginForm']);
    Router::post('/login', [\App\Controllers\Auth\AuthController::class, 'login']);
    Router::get('/register', [\App\Controllers\Auth\AuthController::class, 'registerForm']);
    Router::post('/register', [\App\Controllers\Auth\AuthController::class, 'register']);
    Router::get('/forgot-password', [\App\Controllers\Auth\AuthController::class, 'forgotForm']);
    Router::post('/forgot-password', [\App\Controllers\Auth\AuthController::class, 'forgotPassword']);
});

Router::post('/logout', [\App\Controllers\Auth\AuthController::class, 'logout']);

// ── پنل مدیریت (نیاز به لاگین) ──
Router::group(['prefix' => 'admin', 'middleware' => 'auth'], function () {
    Router::get('/dashboard', [\App\Controllers\Admin\DashboardController::class, 'index']);
    Router::get('/restaurants', [\App\Controllers\Admin\RestaurantController::class, 'index']);
    Router::get('/restaurants/create', [\App\Controllers\Admin\RestaurantController::class, 'create']);
    Router::post('/restaurants', [\App\Controllers\Admin\RestaurantController::class, 'store']);
    Router::get('/restaurants/{id}/edit', [\App\Controllers\Admin\RestaurantController::class, 'edit']);
    Router::post('/restaurants/{id}', [\App\Controllers\Admin\RestaurantController::class, 'update']);

    // دسته‌بندی‌ها
    Router::get('/restaurants/{rid}/categories', [\App\Controllers\Admin\CategoryController::class, 'index']);
    Router::get('/restaurants/{rid}/categories/create', [\App\Controllers\Admin\CategoryController::class, 'create']);
    Router::post('/restaurants/{rid}/categories', [\App\Controllers\Admin\CategoryController::class, 'store']);
    Router::get('/restaurants/{rid}/categories/{id}/edit', [\App\Controllers\Admin\CategoryController::class, 'edit']);
    Router::post('/restaurants/{rid}/categories/{id}', [\App\Controllers\Admin\CategoryController::class, 'update']);
    Router::get('/restaurants/{rid}/categories/{id}/delete', [\App\Controllers\Admin\CategoryController::class, 'destroy']);
    Router::post('/restaurants/{rid}/categories/reorder', [\App\Controllers\Admin\CategoryController::class, 'reorder']);

    // آیتم‌های منو
    Router::get('/restaurants/{rid}/menu-items', [\App\Controllers\Admin\MenuItemController::class, 'index']);
    Router::get('/restaurants/{rid}/menu-items/create', [\App\Controllers\Admin\MenuItemController::class, 'create']);
    Router::post('/restaurants/{rid}/menu-items', [\App\Controllers\Admin\MenuItemController::class, 'store']);
    Router::get('/restaurants/{rid}/menu-items/{id}/edit', [\App\Controllers\Admin\MenuItemController::class, 'edit']);
    Router::post('/restaurants/{rid}/menu-items/{id}', [\App\Controllers\Admin\MenuItemController::class, 'update']);
    Router::get('/restaurants/{rid}/menu-items/{id}/delete', [\App\Controllers\Admin\MenuItemController::class, 'destroy']);

    // ── منو (لینک، QR، قالب) ──
    Router::get('/restaurants/{rid}/menu', [\App\Controllers\Admin\MenuPageController::class, 'index']);
    Router::post('/restaurants/{rid}/menu/save-theme', [\App\Controllers\Admin\MenuPageController::class, 'saveTheme']);

    // ── تنظیمات نمایش منو ──
    Router::get('/restaurants/{rid}/menu-settings', [\App\Controllers\Admin\MenuSettingsController::class, 'index']);
    Router::post('/restaurants/{rid}/menu-settings', [\App\Controllers\Admin\MenuSettingsController::class, 'update']);

    // ── مدیریت قالب‌ها ──
    Router::get('/themes/install', [\App\Controllers\Admin\ThemeInstallController::class, 'index']);
    Router::post('/themes/install', [\App\Controllers\Admin\ThemeInstallController::class, 'upload']);
    Router::post('/themes/toggle', [\App\Controllers\Admin\ThemeInstallController::class, 'toggle']);
    Router::post('/themes/delete', [\App\Controllers\Admin\ThemeInstallController::class, 'delete']);
    Router::get('/themes/{slug}/cover', [\App\Controllers\Admin\MenuPageController::class, 'themeCover']);

    // تنظیمات — حساسیت‌زاها
    Router::get('/settings/allergens', [\App\Controllers\Admin\SettingsController::class, 'allergens']);
    Router::post('/settings/allergens', [\App\Controllers\Admin\SettingsController::class, 'storeAllergen']);
    Router::post('/settings/allergens/{id}', [\App\Controllers\Admin\SettingsController::class, 'updateAllergen']);
    Router::get('/settings/allergens/{id}/delete', [\App\Controllers\Admin\SettingsController::class, 'destroyAllergen']);

    // تنظیمات — مواد تشکیل‌دهنده
    Router::get('/settings/ingredients', [\App\Controllers\Admin\SettingsController::class, 'ingredients']);
    Router::post('/settings/ingredients', [\App\Controllers\Admin\SettingsController::class, 'storeIngredient']);
    Router::post('/settings/ingredients/{id}', [\App\Controllers\Admin\SettingsController::class, 'updateIngredient']);
    Router::get('/settings/ingredients/{id}/delete', [\App\Controllers\Admin\SettingsController::class, 'destroyIngredient']);

    // مدیریت رسانه
    Router::get('/media', [\App\Controllers\Admin\MediaController::class, 'index']);
    Router::post('/media/upload', [\App\Controllers\Admin\MediaController::class, 'upload']);
    Router::post('/media/delete', [\App\Controllers\Admin\MediaController::class, 'delete']);
    Router::get('/media/list', [\App\Controllers\Admin\MediaController::class, 'list']);
    Router::get('/media/{id}', [\App\Controllers\Admin\MediaController::class, 'detail']);
});

// ── منوی عمومی (بدون لاگین) ──
Router::get('/menu/{slug}', [\App\Controllers\MenuController::class, 'show']);