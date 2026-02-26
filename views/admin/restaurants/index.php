<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted mb-0 small">لیست رستوران‌ها و کافه‌هایی که مدیریت می‌کنید</p>
    <a href="<?= url('admin/restaurants/create') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> رستوران جدید
    </a>
</div>

<?php if (empty($restaurants)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-5 text-center">
            <i class="bi bi-shop text-muted" style="font-size:3rem"></i>
            <h5 class="mt-3 fw-bold">هنوز رستورانی ثبت نکرده‌اید</h5>
            <p class="text-muted">اولین رستوران خودتان را ثبت کنید.</p>
            <a href="<?= url('admin/restaurants/create') ?>" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> ثبت رستوران
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($restaurants as $restaurant): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center"
                                 style="width:48px;height:48px;font-size:1.2rem;flex-shrink:0">
                                <i class="bi bi-shop"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold"><?= e($restaurant->name) ?></h6>
                                <small class="text-muted" dir="ltr">/m/<?= e($restaurant->slug) ?></small>
                            </div>
                        </div>

                        <?php if (!empty($restaurant->city) || !empty($restaurant->province)): ?>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-geo-alt me-1"></i>
                                <?= e(($restaurant->city ?? '') . (!empty($restaurant->province) ? '، ' . $restaurant->province : '')) ?>
                            </p>
                        <?php endif; ?>

                        <div class="d-flex align-items-center gap-2 mb-3">
                            <?php if ($restaurant->is_active): ?>
                                <span class="badge bg-success bg-opacity-10 text-success">فعال</span>
                            <?php else: ?>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary">غیرفعال</span>
                            <?php endif; ?>
                            <small class="text-muted"><?= time_ago($restaurant->created_at) ?></small>
                        </div>

                        <div class="d-flex gap-2">
                            <a href="<?= url('admin/restaurants/' . $restaurant->id . '/categories') ?>"
                               class="btn btn-outline-success btn-sm flex-fill">
                                <i class="bi bi-bookmark-star me-1"></i> دسته‌بندی
                            </a>
                            <a href="<?= url('admin/restaurants/' . $restaurant->id . '/menu-items') ?>"
                               class="btn btn-outline-info btn-sm flex-fill">
                                <i class="bi bi-cup-hot me-1"></i> آیتم‌ها
                            </a>
                        </div>
                        <div class="d-flex gap-2 mt-2">
                            <a href="<?= url('admin/restaurants/' . $restaurant->id . '/edit') ?>"
                               class="btn btn-outline-primary btn-sm flex-fill">
                                <i class="bi bi-pencil me-1"></i> ویرایش
                            </a>
                            <a href="<?= url('m/' . $restaurant->slug) ?>" target="_blank"
                               class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-eye"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
