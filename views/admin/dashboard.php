<div class="row mb-4">
    <div class="col">
        <h4 class="fw-bold mb-1">سلام <?= e($user->name ?? '') ?> 👋</h4>
        <p class="text-muted mb-0 small">امروز <?= to_persian_num(jalali_date('Y/m/d')) ?></p>
    </div>
    <div class="col-auto">
        <a href="<?= url('admin/restaurants/create') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> رستوران جدید
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-shop"></i></div>
                <div>
                    <div class="text-muted small">رستوران‌ها</div>
                    <div class="fw-bold fs-5"><?= to_persian_num((string)($restaurantCount ?? 0)) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-cup-hot"></i></div>
                <div><div class="text-muted small">آیتم‌های منو</div><div class="fw-bold fs-5"><?= to_persian_num((string)($itemCount ?? 0)) ?></div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-qr-code"></i></div>
                <div><div class="text-muted small">اسکن QR</div><div class="fw-bold fs-5">۰</div></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="bi bi-receipt"></i></div>
                <div><div class="text-muted small">سفارش‌ها</div><div class="fw-bold fs-5">۰</div></div>
            </div>
        </div>
    </div>
</div>

<?php if (($restaurantCount ?? 0) === 0): ?>
<div class="card border-0 shadow-sm">
    <div class="card-body p-4 text-center">
        <i class="bi bi-rocket-takeoff text-primary" style="font-size:3rem"></i>
        <h5 class="fw-bold mt-3">شروع سریع</h5>
        <p class="text-muted mb-4">اول رستورانت رو ثبت کن، بعد منوت رو بساز.</p>
        <a href="<?= url('admin/restaurants/create') ?>" class="btn btn-primary px-4">
            <i class="bi bi-plus-lg me-1"></i> ثبت رستوران
        </a>
    </div>
</div>
<?php endif; ?>
