<?php
/**
 * ═══════════════════════════════════════════
 *  QMenu — نصب‌کننده تحت وب
 *  آدرس: http://localhost/qmenu/install.php
 *  ⚠️ بعد از نصب حذفش کن!
 * ═══════════════════════════════════════════
 */

$rootPath = __DIR__;
$lockFile = $rootPath . '/storage/installed.lock';

// اگر قبلاً نصب شده
if (file_exists($lockFile) && !isset($_GET['force'])) {
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="UTF-8">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <style>@import url("https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;700&display=swap");*{font-family:Vazirmatn,sans-serif}body{background:#f0f2f5;display:flex;align-items:center;justify-content:center;min-height:100vh}</style>
    </head><body><div class="text-center"><h4>⚠️ QMenu قبلاً نصب شده</h4><p class="text-muted">برای نصب مجدد، فایل <code>storage/installed.lock</code> را حذف کنید.</p><a href="index.php?url=login" class="btn btn-primary mt-2">ورود به پنل</a></div></body></html>';
    exit;
}

session_start();

$step = $_GET['step'] ?? '1';
$error = '';

// ── پردازش فرم ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $step = $_POST['step'] ?? '1';

    // ── مرحله ۱ → ۲: ساخت جداول + اکانت ادمین ──
    if ($step === '2') {

        $adminName  = trim($_POST['admin_name'] ?? '');
        $adminEmail = trim($_POST['admin_email'] ?? '');
        $adminPhone = trim($_POST['admin_phone'] ?? '');
        $adminPass  = $_POST['admin_pass'] ?? '';

        if (!$adminName || !$adminEmail || !$adminPass || mb_strlen($adminPass) < 6) {
            $error = 'لطفاً همه فیلدهای ستاره‌دار را پر کنید (رمز حداقل ۶ کاراکتر)';
            $step = '2';
        } else {
            try {
                // ── اتصال از طریق کامپوننت db ──
                require_once $rootPath . '/components/db/init.php';
                $db = \Components\Db\DB::connection();

                // ── ایجاد جداول ──
                $tables = [];
                $errors = [];

                // جدول owners
                try {
                    $db->query("CREATE TABLE IF NOT EXISTS `owners` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `name` VARCHAR(100) NOT NULL,
                        `email` VARCHAR(150) NOT NULL UNIQUE,
                        `phone` VARCHAR(20) DEFAULT NULL,
                        `password` VARCHAR(255) NOT NULL,
                        `role` ENUM('owner','superadmin') NOT NULL DEFAULT 'owner',
                        `status` ENUM('active','suspended','trial') NOT NULL DEFAULT 'active',
                        `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
                        `last_login_at` TIMESTAMP NULL DEFAULT NULL,
                        `last_login_ip` VARCHAR(45) DEFAULT NULL,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                    $tables[] = 'owners';
                } catch (\Throwable $e) { $errors[] = 'owners: ' . $e->getMessage(); }

                // جدول password_resets
                try {
                    $db->query("CREATE TABLE IF NOT EXISTS `password_resets` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `email` VARCHAR(150) NOT NULL,
                        `token` VARCHAR(255) NOT NULL,
                        `used` TINYINT(1) DEFAULT 0,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        INDEX(`email`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                    $tables[] = 'password_resets';
                } catch (\Throwable $e) { $errors[] = 'password_resets: ' . $e->getMessage(); }

                // جدول media_files → از components/upload/install.php استفاده کنید

                // جدول restaurants
                try {
                    $db->query("CREATE TABLE IF NOT EXISTS `restaurants` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `owner_id` INT UNSIGNED NOT NULL,
                        `name` VARCHAR(150) NOT NULL,
                        `slug` VARCHAR(150) NOT NULL UNIQUE,
                        `description` TEXT DEFAULT NULL,
                        `phone` VARCHAR(20) DEFAULT NULL,
                        `address` VARCHAR(500) DEFAULT NULL,
                        `city` VARCHAR(100) DEFAULT NULL,
                        `province` VARCHAR(100) DEFAULT NULL,
                        `lat` DECIMAL(10,7) DEFAULT NULL,
                        `lng` DECIMAL(10,7) DEFAULT NULL,
                        `logo_id` INT UNSIGNED DEFAULT NULL,
                        `cover_id` INT UNSIGNED DEFAULT NULL,
                        `currency` VARCHAR(20) DEFAULT 'تومان',
                        `tax_percent` DECIMAL(5,2) DEFAULT 0,
                        `service_charge_percent` DECIMAL(5,2) DEFAULT 0,
                        `is_active` TINYINT(1) DEFAULT 1,
                        `settings` JSON DEFAULT NULL,
                        `social_links` JSON DEFAULT NULL,
                        `working_hours` JSON DEFAULT NULL,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        FOREIGN KEY (`owner_id`) REFERENCES `owners`(`id`) ON DELETE CASCADE,
                        INDEX(`owner_id`),
                        INDEX(`slug`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                    $tables[] = 'restaurants';
                } catch (\Throwable $e) { $errors[] = 'restaurants: ' . $e->getMessage(); }

                // جدول plans
                try {
                    $db->query("CREATE TABLE IF NOT EXISTS `plans` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `name` VARCHAR(50) NOT NULL,
                        `slug` VARCHAR(50) NOT NULL UNIQUE,
                        `price_monthly` INT UNSIGNED DEFAULT 0,
                        `price_yearly` INT UNSIGNED DEFAULT 0,
                        `max_categories` INT DEFAULT 5,
                        `max_items` INT DEFAULT 20,
                        `max_branches` INT DEFAULT 1,
                        `max_images_per_item` INT DEFAULT 1,
                        `has_ordering` TINYINT(1) DEFAULT 0,
                        `has_analytics` TINYINT(1) DEFAULT 0,
                        `has_custom_domain` TINYINT(1) DEFAULT 0,
                        `has_multi_language` TINYINT(1) DEFAULT 0,
                        `is_active` TINYINT(1) DEFAULT 1,
                        `sort_order` INT DEFAULT 0,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                    $tables[] = 'plans';
                } catch (\Throwable $e) { $errors[] = 'plans: ' . $e->getMessage(); }

                // جدول subscriptions
                try {
                    $db->query("CREATE TABLE IF NOT EXISTS `subscriptions` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `owner_id` INT UNSIGNED NOT NULL,
                        `plan_id` INT UNSIGNED NOT NULL,
                        `started_at` TIMESTAMP NULL,
                        `expires_at` TIMESTAMP NULL,
                        `status` ENUM('active','expired','cancelled') DEFAULT 'active',
                        `payment_reference` VARCHAR(100) DEFAULT NULL,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        FOREIGN KEY (`owner_id`) REFERENCES `owners`(`id`) ON DELETE CASCADE,
                        FOREIGN KEY (`plan_id`) REFERENCES `plans`(`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                    $tables[] = 'subscriptions';
                } catch (\Throwable $e) { $errors[] = 'subscriptions: ' . $e->getMessage(); }

                // ── فاز ۲: جداول منو ──

                // جدول دسته‌بندی‌ها
                try {
                    $db->query("CREATE TABLE IF NOT EXISTS `categories` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `restaurant_id` INT UNSIGNED NOT NULL,
                        `parent_id` INT UNSIGNED DEFAULT NULL,
                        `name` VARCHAR(150) NOT NULL,
                        `slug` VARCHAR(150) NOT NULL,
                        `description` TEXT DEFAULT NULL,
                        `icon` VARCHAR(50) DEFAULT NULL,
                        `image_id` INT UNSIGNED DEFAULT NULL,
                        `sort_order` INT DEFAULT 0,
                        `is_active` TINYINT(1) DEFAULT 1,
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE,
                        INDEX(`restaurant_id`, `is_active`, `sort_order`),
                        INDEX(`slug`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                    $tables[] = 'categories';
                } catch (\Throwable $e) { $errors[] = 'categories: ' . $e->getMessage(); }

                // جدول آیتم‌های منو
                try {
                    $db->query("CREATE TABLE IF NOT EXISTS `menu_items` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `restaurant_id` INT UNSIGNED NOT NULL,
                        `category_id` INT UNSIGNED NOT NULL,
                        `name` VARCHAR(200) NOT NULL,
                        `slug` VARCHAR(200) NOT NULL,
                        `description` TEXT DEFAULT NULL,
                        `price` INT UNSIGNED NOT NULL DEFAULT 0,
                        `discount_price` INT UNSIGNED DEFAULT NULL,
                        `image_id` INT UNSIGNED DEFAULT NULL,
                        `calories` INT UNSIGNED DEFAULT NULL,
                        `prep_time` INT UNSIGNED DEFAULT NULL COMMENT 'دقیقه',
                        `is_active` TINYINT(1) DEFAULT 1,
                        `is_featured` TINYINT(1) DEFAULT 0,
                        `is_new` TINYINT(1) DEFAULT 0,
                        `sort_order` INT DEFAULT 0,
                        `badges` JSON DEFAULT NULL COMMENT 'پرفروش، تند، گیاهی و...',
                        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE,
                        FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE,
                        INDEX(`restaurant_id`, `is_active`),
                        INDEX(`category_id`, `sort_order`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                    $tables[] = 'menu_items';
                } catch (\Throwable $e) { $errors[] = 'menu_items: ' . $e->getMessage(); }

                // تنوع‌ها (سایزها)
                try {
                    $db->query("CREATE TABLE IF NOT EXISTS `item_variants` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `item_id` INT UNSIGNED NOT NULL,
                        `name` VARCHAR(100) NOT NULL COMMENT 'کوچک، متوسط، بزرگ',
                        `price` INT UNSIGNED NOT NULL DEFAULT 0,
                        `sort_order` INT DEFAULT 0,
                        `is_active` TINYINT(1) DEFAULT 1,
                        FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                    $tables[] = 'item_variants';
                } catch (\Throwable $e) { $errors[] = 'item_variants: ' . $e->getMessage(); }

                // افزودنی‌ها
                try {
                    $db->query("CREATE TABLE IF NOT EXISTS `item_extras` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `item_id` INT UNSIGNED NOT NULL,
                        `name` VARCHAR(100) NOT NULL COMMENT 'پنیر اضافه، سس مخصوص',
                        `price` INT UNSIGNED NOT NULL DEFAULT 0,
                        `sort_order` INT DEFAULT 0,
                        `is_active` TINYINT(1) DEFAULT 1,
                        FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                    $tables[] = 'item_extras';
                } catch (\Throwable $e) { $errors[] = 'item_extras: ' . $e->getMessage(); }

                // تگ‌ها
                try {
                    $db->query("CREATE TABLE IF NOT EXISTS `tags` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `restaurant_id` INT UNSIGNED NOT NULL,
                        `name` VARCHAR(50) NOT NULL,
                        `color` VARCHAR(7) DEFAULT '#6366f1',
                        FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                    $db->query("CREATE TABLE IF NOT EXISTS `item_tags` (
                        `item_id` INT UNSIGNED NOT NULL,
                        `tag_id` INT UNSIGNED NOT NULL,
                        PRIMARY KEY (`item_id`, `tag_id`),
                        FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE,
                        FOREIGN KEY (`tag_id`) REFERENCES `tags`(`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                    $tables[] = 'tags';
                } catch (\Throwable $e) { $errors[] = 'tags: ' . $e->getMessage(); }

                // حساسیت‌زاها
                try {
                    $db->query("CREATE TABLE IF NOT EXISTS `allergens` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `name` VARCHAR(50) NOT NULL,
                        `icon` VARCHAR(50) DEFAULT NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                    $db->query("CREATE TABLE IF NOT EXISTS `item_allergens` (
                        `item_id` INT UNSIGNED NOT NULL,
                        `allergen_id` INT UNSIGNED NOT NULL,
                        PRIMARY KEY (`item_id`, `allergen_id`),
                        FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE,
                        FOREIGN KEY (`allergen_id`) REFERENCES `allergens`(`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                    // درج حساسیت‌زاهای پیش‌فرض
                    if (!$db->exists('allergens', ['name' => 'گلوتن'])) {
                        $db->insert('allergens', ['name' => 'گلوتن', 'icon' => 'wheat']);
                        $db->insert('allergens', ['name' => 'لبنیات', 'icon' => 'milk']);
                        $db->insert('allergens', ['name' => 'تخم‌مرغ', 'icon' => 'egg']);
                        $db->insert('allergens', ['name' => 'آجیل', 'icon' => 'nut']);
                        $db->insert('allergens', ['name' => 'سویا', 'icon' => 'soy']);
                        $db->insert('allergens', ['name' => 'ماهی', 'icon' => 'fish']);
                        $db->insert('allergens', ['name' => 'میگو', 'icon' => 'shrimp']);
                    }
                    $tables[] = 'allergens';
                } catch (\Throwable $e) { $errors[] = 'allergens: ' . $e->getMessage(); }

                // گالری آیتم
                try {
                    $db->query("CREATE TABLE IF NOT EXISTS `item_images` (
                        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        `item_id` INT UNSIGNED NOT NULL,
                        `media_id` INT UNSIGNED NOT NULL,
                        `sort_order` INT DEFAULT 0,
                        FOREIGN KEY (`item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                    $tables[] = 'item_images';
                } catch (\Throwable $e) { $errors[] = 'item_images: ' . $e->getMessage(); }

                // درج پلن‌ها
                try {
                    if (!$db->exists('plans', ['slug' => 'free'])) {
                        $db->insert('plans', ['name'=>'رایگان','slug'=>'free','price_monthly'=>0,'price_yearly'=>0,'max_categories'=>3,'max_items'=>15,'max_branches'=>1,'max_images_per_item'=>1,'sort_order'=>1,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
                        $db->insert('plans', ['name'=>'برنزی','slug'=>'bronze','price_monthly'=>99000,'price_yearly'=>990000,'max_categories'=>10,'max_items'=>50,'max_branches'=>1,'max_images_per_item'=>3,'has_analytics'=>1,'sort_order'=>2,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
                        $db->insert('plans', ['name'=>'نقره‌ای','slug'=>'silver','price_monthly'=>199000,'price_yearly'=>1990000,'max_categories'=>25,'max_items'=>150,'max_branches'=>3,'max_images_per_item'=>5,'has_ordering'=>1,'has_analytics'=>1,'sort_order'=>3,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
                        $db->insert('plans', ['name'=>'طلایی','slug'=>'gold','price_monthly'=>349000,'price_yearly'=>3490000,'max_categories'=>999,'max_items'=>999,'max_branches'=>10,'max_images_per_item'=>10,'has_ordering'=>1,'has_analytics'=>1,'has_custom_domain'=>1,'has_multi_language'=>1,'sort_order'=>4,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
                    }
                } catch (\Throwable $e) { $errors[] = 'plans insert: ' . $e->getMessage(); }

                // اگر خطای مهمی بود نشون بده
                if (!empty($errors) && !in_array('owners', $tables)) {
                    $error = 'خطا در ساخت جداول:<br>' . implode('<br>', $errors);
                    $step = '2';
                } else

                // ── چک ایمیل تکراری ──
                if ($db->exists('owners', ['email' => $adminEmail])) {
                    $error = 'این ایمیل قبلاً ثبت شده است';
                    $step = '2';
                } else {
                    // ── ایجاد اکانت ادمین ──
                    $db->insert('owners', [
                        'name'       => $adminName,
                        'email'      => strtolower($adminEmail),
                        'phone'      => $adminPhone,
                        'password'   => password_hash($adminPass, PASSWORD_BCRYPT, ['cost' => 12]),
                        'role'       => 'owner',
                        'status'     => 'active',
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);

                    // ── قفل نصب ──
                    @mkdir($rootPath . '/storage', 0755, true);
                    file_put_contents($lockFile, date('Y-m-d H:i:s'));

                    header('Location: install.php?step=3');
                    exit;
                }

            } catch (\Throwable $e) {
                $error = 'خطا: ' . $e->getMessage();
                $step = '2';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نصب QMenu</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;700&display=swap');
        :root { --qm: #6366f1; }
        * { font-family: 'Vazirmatn', sans-serif; }
        body { background: #f0f2f5; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; }
        .card-install { max-width: 560px; width: 100%; background: #fff; border-radius: 16px; box-shadow: 0 4px 24px rgba(0,0,0,.06); padding: 2.5rem; }
        .logo-box { width: 56px; height: 56px; background: var(--qm); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.5rem; font-weight: 700; margin: 0 auto 1rem; }
        .btn-primary { background: var(--qm); border-color: var(--qm); }
        .btn-primary:hover { background: #4f46e5; border-color: #4f46e5; }
        .form-label { font-weight: 500; font-size: .88rem; }
        .steps { display: flex; gap: .5rem; justify-content: center; margin-bottom: 2rem; }
        .step { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .85rem; font-weight: 700; }
        .step.active { background: var(--qm); color: #fff; }
        .step.done { background: #22c55e; color: #fff; }
        .step.wait { background: #e5e7eb; color: #9ca3af; }
        .line { width: 50px; height: 2px; background: #e5e7eb; align-self: center; }
        .chk { display: flex; align-items: center; gap: .75rem; padding: .4rem 0; }
        .chk-icon { width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .75rem; flex-shrink: 0; }
        .chk-ok { background: #dcfce7; color: #16a34a; }
        .chk-no { background: #fef2f2; color: #dc2626; }
    </style>
</head>
<body>
<div class="card-install">
    <div class="logo-box">Q</div>
    <h4 class="text-center fw-bold mb-1">نصب QMenu</h4>
    <p class="text-center text-muted small mb-4">سیستم منوی دیجیتال رستوران و کافه</p>

    <!-- مراحل -->
    <div class="steps">
        <div class="step <?= $step == '1' ? 'active' : ($step > 1 ? 'done' : 'wait') ?>"><?= $step > 1 ? '✓' : '۱' ?></div>
        <div class="line"></div>
        <div class="step <?= $step == '2' ? 'active' : ($step > 2 ? 'done' : 'wait') ?>"><?= $step > 2 ? '✓' : '۲' ?></div>
        <div class="line"></div>
        <div class="step <?= $step == '3' ? 'done' : 'wait' ?>"><?= $step == '3' ? '✓' : '۳' ?></div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- ═══ مرحله ۱: پیش‌نیازها ═══ -->
    <?php if ($step === '1'): ?>

        <h6 class="fw-bold mb-3"><i class="bi bi-gear me-1"></i> بررسی پیش‌نیازها</h6>

        <?php
        // تست اتصال دیتابیس از طریق کامپوننت
        $dbOk = false;
        $dbError = '';
        try {
            require_once $rootPath . '/components/db/init.php';
            $testDb = \Components\Db\DB::connection();
            $dbOk = true;
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }

        // چک‌های اجباری
        $checks = [
            ['PHP 8.1+', version_compare(PHP_VERSION, '8.1.0', '>='), 'نسخه: ' . PHP_VERSION],
            ['PDO MySQL', extension_loaded('pdo_mysql'), 'افزونه اتصال دیتابیس'],
            ['mbstring', extension_loaded('mbstring'), 'پشتیبانی متن فارسی'],
            ['JSON', extension_loaded('json'), 'افزونه JSON'],
            ['پوشه storage', is_writable($rootPath . '/storage'), 'قابل نوشتن باشد'],
            ['کامپوننت db', file_exists($rootPath . '/components/db/init.php'), 'components/db/init.php'],
            ['کامپوننت upload', file_exists($rootPath . '/components/upload/init.php'), 'components/upload/init.php'],
            ['اتصال دیتابیس', $dbOk, $dbOk ? 'اتصال برقرار است' : 'خطا: ' . $dbError],
        ];

        // چک‌های اختیاری (هشدار)
        $hasGd = extension_loaded('gd') || extension_loaded('imagick');
        $warnings = [
            ['GD / Imagick', $hasGd, $hasGd ? 'نصب است' : 'نصب نیست — آپلود تصویر ممکنه محدود باشه'],
        ];

        $allOk = true;
        foreach ($checks as $c) { if (!$c[1]) $allOk = false; }
        ?>

        <div class="mb-4">
            <?php foreach ($checks as [$name, $ok, $detail]): ?>
                <div class="chk">
                    <div class="chk-icon <?= $ok ? 'chk-ok' : 'chk-no' ?>">
                        <i class="bi bi-<?= $ok ? 'check' : 'x' ?>"></i>
                    </div>
                    <div>
                        <div class="small fw-bold"><?= $name ?></div>
                        <div class="text-muted" style="font-size:.72rem"><?= htmlspecialchars($detail) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php foreach ($warnings as [$name, $ok, $detail]): ?>
                <div class="chk">
                    <div class="chk-icon" style="background:<?= $ok ? '#dcfce7' : '#fef9c3' ?>;color:<?= $ok ? '#16a34a' : '#ca8a04' ?>">
                        <i class="bi bi-<?= $ok ? 'check' : 'exclamation-triangle' ?>"></i>
                    </div>
                    <div>
                        <div class="small fw-bold"><?= $name ?> <span class="text-muted fw-normal">(اختیاری)</span></div>
                        <div class="text-muted" style="font-size:.72rem"><?= htmlspecialchars($detail) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!$allOk): ?>
            <div class="alert alert-warning py-2 small">
                <i class="bi bi-exclamation-triangle me-1"></i>
                موارد قرمز رو برطرف کنید و صفحه رو رفرش کنید.
                <?php if (!$dbOk): ?>
                    <br><strong>دیتابیس:</strong> تنظیمات اتصال در فایل کامپوننت <code>components/db</code> رو چک کنید.
                <?php endif; ?>
            </div>
            <a href="install.php" class="btn btn-outline-secondary w-100">
                <i class="bi bi-arrow-clockwise me-1"></i> بررسی مجدد
            </a>
        <?php else: ?>
            <a href="install.php?step=2" class="btn btn-primary w-100 py-2">
                همه چی اوکیه، مرحله بعد <i class="bi bi-arrow-left ms-1"></i>
            </a>
        <?php endif; ?>

    <!-- ═══ مرحله ۲: ایجاد اکانت ادمین ═══ -->
    <?php elseif ($step === '2'): ?>

        <h6 class="fw-bold mb-3"><i class="bi bi-person-plus me-1"></i> ایجاد حساب مدیر</h6>
        <p class="text-muted small mb-3">جداول دیتابیس ساخته میشن و حساب شما ایجاد میشه.</p>

        <form method="POST">
            <input type="hidden" name="step" value="2">
            <div class="mb-3">
                <label class="form-label">نام و نام خانوادگی <span class="text-danger">*</span></label>
                <input type="text" name="admin_name" class="form-control" required placeholder="مثلاً: علی احمدی"
                       value="<?= htmlspecialchars($_POST['admin_name'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">ایمیل <span class="text-danger">*</span></label>
                <input type="email" name="admin_email" class="form-control" required placeholder="info@example.com" dir="ltr"
                       value="<?= htmlspecialchars($_POST['admin_email'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">شماره موبایل</label>
                <input type="tel" name="admin_phone" class="form-control" placeholder="09123456789" dir="ltr"
                       value="<?= htmlspecialchars($_POST['admin_phone'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">رمز عبور <span class="text-danger">*</span></label>
                <input type="password" name="admin_pass" class="form-control" required minlength="6" placeholder="حداقل ۶ کاراکتر">
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2">
                <i class="bi bi-check-lg me-1"></i> نصب و ایجاد حساب
            </button>
        </form>

    <!-- ═══ مرحله ۳: تمام ═══ -->
    <?php elseif ($step === '3'): ?>

        <div class="text-center py-3">
            <div class="chk-icon chk-ok mx-auto mb-3" style="width:64px;height:64px;font-size:1.8rem">
                <i class="bi bi-check-lg"></i>
            </div>
            <h5 class="fw-bold mb-2">نصب با موفقیت انجام شد! 🎉</h5>
            <p class="text-muted small mb-4">جداول ساخته شدن و حسابتون آماده‌ست.</p>

            <div class="alert alert-warning text-start py-2 small mb-4">
                <i class="bi bi-exclamation-triangle me-1"></i>
                <strong>مهم:</strong> فایل <code>install.php</code> رو حذف کنید!
            </div>

            <a href="index.php?url=login" class="btn btn-primary px-5 py-2">
                <i class="bi bi-box-arrow-in-left me-1"></i> ورود به پنل مدیریت
            </a>
        </div>

    <?php endif; ?>
</div>
</body>
</html>
