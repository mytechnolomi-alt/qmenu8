<?php
/** @var array $allergens */
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-exclamation-triangle me-2"></i>مدیریت حساسیت‌زاها</h5>
    <a href="<?= url('admin/settings/ingredients') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-egg me-1"></i>مواد تشکیل‌دهنده
    </a>
</div>

<!-- فرم افزودن -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold"><i class="bi bi-plus-circle me-1"></i>افزودن حساسیت‌زای جدید</div>
    <div class="card-body">
        <form method="POST" action="<?= url('admin/settings/allergens') ?>" class="row g-3 align-items-end">
            <?= csrf_field() ?>
            <div class="col-md-5">
                <label class="form-label">نام <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" required placeholder="مثلاً: لبنیات">
            </div>
            <div class="col-md-4">
                <label class="form-label">آیکون (اختیاری)</label>
                <input type="text" name="icon" class="form-control" placeholder="مثلاً: milk, wheat, egg">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-plus-lg me-1"></i>افزودن
                </button>
            </div>
        </form>
    </div>
</div>

<!-- لیست -->
<?php if (empty($allergens)): ?>
    <div class="text-center text-muted py-5">
        <i class="bi bi-exclamation-triangle display-4 d-block mb-3 opacity-25"></i>
        <p>هنوز حساسیت‌زایی تعریف نشده</p>
    </div>
<?php else: ?>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:50px">#</th>
                    <th>نام</th>
                    <th>آیکون</th>
                    <th style="width:200px">عملیات</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($allergens as $i => $item): ?>
                <tr>
                    <td class="text-muted small"><?= $i+1 ?></td>
                    <td>
                        <!-- حالت نمایش -->
                        <span class="view-mode-<?= $item->id ?>"><?= e($item->name) ?></span>
                        <!-- حالت ویرایش -->
                        <form method="POST" action="<?= url("admin/settings/allergens/{$item->id}") ?>"
                              class="edit-form-<?= $item->id ?> d-none">
                            <?= csrf_field() ?>
                            <div class="d-flex gap-2">
                                <input type="text" name="name" class="form-control form-control-sm" value="<?= e($item->name) ?>" required>
                                <input type="text" name="icon" class="form-control form-control-sm" value="<?= e($item->icon) ?>" placeholder="آیکون">
                                <button type="submit" class="btn btn-sm btn-success flex-shrink-0"><i class="bi bi-check"></i></button>
                                <button type="button" class="btn btn-sm btn-secondary flex-shrink-0"
                                        onclick="toggleEdit(<?= $item->id ?>, false)"><i class="bi bi-x"></i></button>
                            </div>
                        </form>
                    </td>
                    <td class="text-muted small view-mode-<?= $item->id ?>"><?= e($item->icon ?? '—') ?></td>
                    <td>
                        <span class="view-mode-<?= $item->id ?>">
                            <button class="btn btn-sm btn-outline-primary" onclick="toggleEdit(<?= $item->id ?>, true)">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <a href="<?= url("admin/settings/allergens/{$item->id}/delete") ?>"
                               class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('حذف شود؟')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script>
function toggleEdit(id, show) {
    document.querySelectorAll(`.view-mode-${id}`).forEach(el => el.classList.toggle('d-none', show));
    document.querySelector(`.edit-form-${id}`).classList.toggle('d-none', !show);
}
</script>
