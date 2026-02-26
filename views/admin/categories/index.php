<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="<?= url('admin/restaurants') ?>" class="text-muted text-decoration-none small">
            <i class="bi bi-arrow-right me-1"></i><?= e($restaurant->name) ?>
        </a>
    </div>
    <a href="<?= url("admin/restaurants/{$restaurant->id}/categories/create") ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> دسته‌بندی جدید
    </a>
</div>

<?php if (empty($categories)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-5 text-center">
            <i class="bi bi-bookmark-star text-muted" style="font-size:3rem"></i>
            <h5 class="mt-3 fw-bold">هنوز دسته‌بندی ندارید</h5>
            <p class="text-muted">دسته‌بندی‌ها مثل «نوشیدنی سرد»، «پیتزا»، «دسر» و...</p>
            <a href="<?= url("admin/restaurants/{$restaurant->id}/categories/create") ?>" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> ایجاد اولین دسته‌بندی
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px"></th>
                        <th>نام</th>
                        <th style="width:120px" class="text-center">آیتم‌ها</th>
                        <th style="width:100px" class="text-center">وضعیت</th>
                        <th style="width:180px"></th>
                    </tr>
                </thead>
                <tbody id="sortable-categories">
                    <?php foreach ($categories as $cat): ?>
                        <tr data-id="<?= $cat->id ?>">
                            <td class="text-muted" style="cursor:grab"><i class="bi bi-grip-vertical"></i></td>
                            <td>
                                <div class="fw-bold"><?= e($cat->name) ?></div>
                                <?php if (!empty($cat->description)): ?>
                                    <small class="text-muted"><?= e(truncate($cat->description, 60)) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a href="<?= url("admin/restaurants/{$restaurant->id}/menu-items?category={$cat->id}") ?>"
                                   class="badge bg-primary bg-opacity-10 text-primary text-decoration-none">
                                    <?= to_persian_num((string) $cat->items_count) ?> آیتم
                                </a>
                            </td>
                            <td class="text-center">
                                <?php if ($cat->is_active): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success">فعال</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary">غیرفعال</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1 justify-content-end">
                                    <a href="<?= url("admin/restaurants/{$restaurant->id}/menu-items/create?category={$cat->id}") ?>"
                                       class="btn btn-outline-success btn-sm" title="افزودن آیتم">
                                        <i class="bi bi-plus"></i>
                                    </a>
                                    <a href="<?= url("admin/restaurants/{$restaurant->id}/categories/{$cat->id}/edit") ?>"
                                       class="btn btn-outline-primary btn-sm" title="ویرایش">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if ($cat->items_count == 0): ?>
                                        <form method="POST" action="<?= url("admin/restaurants/{$restaurant->id}/categories/{$cat->id}/delete") ?>"
                                              onsubmit="return confirm('حذف دسته‌بندی «<?= e($cat->name) ?>»؟')">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-outline-danger btn-sm" title="حذف"><i class="bi bi-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        <a href="<?= url("admin/restaurants/{$restaurant->id}/menu-items") ?>" class="btn btn-outline-info btn-sm">
            <i class="bi bi-cup-hot me-1"></i> مشاهده همه آیتم‌ها
        </a>
    </div>
<?php endif; ?>
