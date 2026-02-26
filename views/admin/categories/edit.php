<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="mb-3">
            <a href="<?= url("admin/restaurants/{$restaurant->id}/categories") ?>" class="text-muted text-decoration-none small">
                <i class="bi bi-arrow-right me-1"></i>بازگشت به دسته‌بندی‌ها
            </a>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form method="POST" action="<?= url("admin/restaurants/{$restaurant->id}/categories/{$category->id}") ?>">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label">نام دسته‌بندی <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control"
                               value="<?= e(old('name', $category->name)) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">توضیحات</label>
                        <textarea name="description" class="form-control" rows="2"><?= e(old('description', $category->description ?? '')) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">آیکون</label>
                        <input type="text" name="icon" class="form-control" dir="ltr"
                               value="<?= e(old('icon', $category->icon ?? '')) ?>" placeholder="bi-cup-hot">
                    </div>

                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active"
                                   <?= $category->is_active ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_active">فعال باشد</label>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="<?= url("admin/restaurants/{$restaurant->id}/categories") ?>" class="btn btn-outline-secondary">بازگشت</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-lg me-1"></i> بروزرسانی
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
