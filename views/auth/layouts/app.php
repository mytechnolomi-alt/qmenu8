<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? '') ?> — QMenu</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;700&display=swap');
        :root { --qm-primary: #6366f1; --qm-primary-dark: #4f46e5; }
        body { font-family: 'Vazirmatn', sans-serif; background: #f0f2f5; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .auth-card { width: 100%; max-width: 440px; background: #fff; border-radius: 16px; box-shadow: 0 4px 24px rgba(0,0,0,.06); padding: 2.5rem; }
        .auth-logo { width: 56px; height: 56px; background: var(--qm-primary); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.5rem; font-weight: 700; margin: 0 auto 1.5rem; }
        .form-control:focus { border-color: var(--qm-primary); box-shadow: 0 0 0 .2rem rgba(99,102,241,.15); }
        .btn-primary { background: var(--qm-primary); border-color: var(--qm-primary); }
        .btn-primary:hover { background: var(--qm-primary-dark); border-color: var(--qm-primary-dark); }
        .form-label { font-weight: 500; font-size: .9rem; }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-logo">Q</div>
        <h4 class="text-center mb-1 fw-bold"><?= e($pageTitle ?? 'QMenu') ?></h4>
        <p class="text-center text-muted mb-4" style="font-size:.9rem">مدیریت منوی دیجیتال رستوران</p>

        <?php $flash = get_flash(); if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?> py-2 small"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <?= $pageContent ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
