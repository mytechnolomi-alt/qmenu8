<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= e($pageTitle ?? 'پنل مدیریت') ?> — QMenu</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;700&display=swap');
        :root {
            --qm-primary:#6366f1; --qm-primary-dark:#4f46e5;
            --qm-sidebar-w:260px; --qm-sidebar-bg:#1e1e2e; --qm-sidebar-text:#a6adc8;
            --qm-sidebar-hover:#313244; --qm-header-h:64px; --qm-body-bg:#f0f2f5;
        }
        *{font-family:'Vazirmatn',sans-serif}
        body{background:var(--qm-body-bg);overflow-x:hidden}
        .qm-sidebar{position:fixed;top:0;right:0;width:var(--qm-sidebar-w);height:100vh;background:var(--qm-sidebar-bg);z-index:1040;transition:transform .3s;overflow-y:auto}
        .qm-sidebar-brand{height:var(--qm-header-h);display:flex;align-items:center;padding:0 1.25rem;border-bottom:1px solid #313244}
        .qm-sidebar-brand .logo{width:36px;height:36px;background:var(--qm-primary);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:1.1rem;flex-shrink:0}
        .qm-sidebar-brand span{color:#cdd6f4;font-weight:700;font-size:1.1rem;margin-right:.75rem}
        .qm-nav{padding:1rem 0;list-style:none;margin:0}
        .qm-nav-label{color:#585b70;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;padding:.75rem 1.25rem .25rem}
        .qm-nav-item a{display:flex;align-items:center;padding:.6rem 1.25rem;color:var(--qm-sidebar-text);text-decoration:none;font-size:.88rem;transition:all .15s}
        .qm-nav-item a:hover{background:var(--qm-sidebar-hover);color:#cdd6f4}
        .qm-nav-item a.active{background:rgba(99,102,241,.15);color:var(--qm-primary);font-weight:500}
        .qm-nav-item a i{font-size:1.15rem;width:28px;text-align:center;margin-left:.6rem;flex-shrink:0}
        .qm-main{margin-right:var(--qm-sidebar-w);min-height:100vh}
        .qm-header{height:var(--qm-header-h);background:#fff;border-bottom:1px solid #e5e7eb;display:flex;align-items:center;justify-content:space-between;padding:0 1.5rem;position:sticky;top:0;z-index:1030}
        .qm-content{padding:1.5rem}
        .qm-sidebar-toggle{display:none;background:none;border:none;font-size:1.4rem;color:#333;cursor:pointer}
        .qm-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:1035}
        @media(max-width:991.98px){
            .qm-sidebar{transform:translateX(100%)}.qm-sidebar.show{transform:translateX(0)}
            .qm-main{margin-right:0}.qm-sidebar-toggle{display:inline-flex}
            .qm-overlay.show{display:block}
        }
        .stat-card{background:#fff;border-radius:12px;padding:1.25rem;box-shadow:0 1px 3px rgba(0,0,0,.04);border:1px solid #f0f0f0}
        .stat-card .stat-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.3rem}
        .btn-primary{background:var(--qm-primary);border-color:var(--qm-primary)}
        .btn-primary:hover{background:var(--qm-primary-dark);border-color:var(--qm-primary-dark)}
        .qm-toast-container{position:fixed;top:1rem;left:1rem;z-index:9999}
    </style>
</head>
<body>

<div class="qm-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<?php
    $currentUrl = $_GET['url'] ?? '';
    $user = \Core\Auth::user();
    $db = \Components\Db\DB::connection();

    // تشخیص رستوران فعلی از URL
    $activeRestId = null;
    if (preg_match('/restaurants\/(\d+)/', $currentUrl, $m)) {
        $activeRestId = $m[1];
    }
    // اگه فقط یک رستوران داره، اون رو بذار
    if (!$activeRestId) {
        $myRests = $db->from('restaurants')->where('owner_id', \Core\Auth::id())->limit(2)->get();
        if (count($myRests) === 1) $activeRestId = $myRests[0]->id;
    }
?>

<aside class="qm-sidebar" id="sidebar">
    <div class="qm-sidebar-brand">
        <div class="logo">Q</div>
        <span>QMenu</span>
    </div>
    <ul class="qm-nav">
        <li class="qm-nav-label">منوی اصلی</li>
        <li class="qm-nav-item">
            <a href="<?= url('admin/dashboard') ?>" class="<?= $currentUrl === 'admin/dashboard' ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2-fill"></i> داشبورد
            </a>
        </li>
        <li class="qm-nav-item">
            <a href="<?= url('admin/restaurants') ?>" class="<?= str_contains($currentUrl, 'restaurants') && !str_contains($currentUrl, 'categories') && !str_contains($currentUrl, 'menu-items') && !str_contains($currentUrl, '/menu') ? 'active' : '' ?>">
                <i class="bi bi-shop"></i> رستوران‌ها
            </a>
        </li>

        <li class="qm-nav-label">مدیریت منو</li>
        <?php if ($activeRestId): ?>
        <li class="qm-nav-item">
            <a href="<?= url("admin/restaurants/{$activeRestId}/categories") ?>"
               class="<?= str_contains($currentUrl, 'categories') ? 'active' : '' ?>">
                <i class="bi bi-bookmark-star"></i> دسته‌بندی‌ها
            </a>
        </li>
        <li class="qm-nav-item">
            <a href="<?= url("admin/restaurants/{$activeRestId}/menu-items") ?>"
               class="<?= str_contains($currentUrl, 'menu-items') ? 'active' : '' ?>">
                <i class="bi bi-cup-hot"></i> آیتم‌های منو
            </a>
        </li>
        <?php else: ?>
        <li class="qm-nav-item">
            <a href="<?= url('admin/restaurants') ?>" class="text-muted">
                <i class="bi bi-bookmark-star"></i> اول رستوران انتخاب کنید
            </a>
        </li>
        <?php endif; ?>

        <li class="qm-nav-label">انتشار</li>
        <?php if ($activeRestId): ?>
        <li class="qm-nav-item">
            <a href="<?= url("admin/restaurants/{$activeRestId}/menu") ?>"
               class="<?= preg_match('/restaurants\/\d+\/menu$/', $currentUrl) ? 'active' : '' ?>">
                <i class="bi bi-phone"></i> منو
            </a>
        </li>
        <li class="qm-nav-item">
            <a href="<?= url("admin/restaurants/{$activeRestId}/menu-settings") ?>"
               class="<?= str_contains($currentUrl, 'menu-settings') ? 'active' : '' ?>">
                <i class="bi bi-sliders2"></i> تنظیمات منو
            </a>
        </li>
        <?php else: ?>
        <li class="qm-nav-item">
            <a href="<?= url('admin/restaurants') ?>" class="text-muted">
                <i class="bi bi-phone"></i> اول رستوران انتخاب کنید
            </a>
        </li>
        <?php endif; ?>
        <li class="qm-nav-item">
            <a href="<?= url('admin/dashboard') ?>"><i class="bi bi-receipt"></i> سفارش‌ها <small class="text-muted">(به‌زودی)</small></a>
        </li>
        <li class="qm-nav-item">
            <a href="<?= url('admin/dashboard') ?>"><i class="bi bi-graph-up"></i> آنالیتیکس <small class="text-muted">(به‌زودی)</small></a>
        </li>

        <li class="qm-nav-label">تنظیمات</li>
        <li class="qm-nav-item">
            <a href="<?= url('admin/media') ?>"
               class="<?= str_contains($currentUrl, 'admin/media') ? 'active' : '' ?>">
                <i class="bi bi-images"></i> مدیریت رسانه
            </a>
        </li>
        <li class="qm-nav-item">
            <a href="<?= url('admin/themes/install') ?>"
               class="<?= str_contains($currentUrl, 'themes/install') ? 'active' : '' ?>">
                <i class="bi bi-brush"></i> نصب قالب
            </a>
        </li>
        <li class="qm-nav-item">
            <a href="<?= url('admin/settings/allergens') ?>"
               class="<?= str_contains($currentUrl, 'settings/allergens') ? 'active' : '' ?>">
                <i class="bi bi-exclamation-triangle"></i> حساسیت‌زاها
            </a>
        </li>
        <li class="qm-nav-item">
            <a href="<?= url('admin/settings/ingredients') ?>"
               class="<?= str_contains($currentUrl, 'settings/ingredients') ? 'active' : '' ?>">
                <i class="bi bi-egg"></i> مواد تشکیل‌دهنده
            </a>
        </li>
    </ul>
</aside>

<div class="qm-main">
    <header class="qm-header">
        <div class="d-flex align-items-center gap-3">
            <button class="qm-sidebar-toggle" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
            <h5 class="mb-0 fw-bold" style="font-size:.95rem"><?= e($pageTitle ?? '') ?></h5>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="dropdown">
                <button class="btn btn-light btn-sm dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                    <div class="rounded-circle bg-primary text-white d-flex align-items:center justify-content-center"
                         style="width:32px;height:32px;font-size:.8rem;font-weight:600">
                        <?= mb_substr($user->name ?? 'U', 0, 1) ?>
                    </div>
                    <span class="d-none d-md-inline small"><?= e($user->name ?? '') ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-start">
                    <li><a class="dropdown-item small" href="<?= url('admin/dashboard') ?>"><i class="bi bi-person me-2"></i>پروفایل</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="<?= url('logout') ?>">
                            <?= csrf_field() ?>
                            <button class="dropdown-item small text-danger"><i class="bi bi-box-arrow-left me-2"></i>خروج</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <main class="qm-content">
        <?php $flash = get_flash(); if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show py-2" role="alert">
                <small><?= e($flash['message']) ?></small>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?= $pageContent ?>
    </main>
</div>

<div class="qm-toast-container" id="toastContainer"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('sidebarOverlay').classList.toggle('show');
}
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content;
</script>
</body>
</html>