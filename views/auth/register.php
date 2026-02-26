<form method="POST" action="<?= url('register') ?>" autocomplete="off">
    <?= csrf_field() ?>

    <div class="mb-3">
        <label class="form-label" for="name">نام و نام خانوادگی</label>
        <input type="text" id="name" name="name" class="form-control"
               value="<?= e(old('name')) ?>" placeholder="مثلاً: علی احمدی" required autofocus>
    </div>
    <div class="mb-3">
        <label class="form-label" for="email">ایمیل</label>
        <input type="email" id="email" name="email" class="form-control"
               value="<?= e(old('email')) ?>" placeholder="info@example.com" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="phone">شماره موبایل</label>
        <input type="tel" id="phone" name="phone" class="form-control"
               value="<?= e(old('phone')) ?>" placeholder="09123456789" required pattern="09[0-9]{9}" dir="ltr">
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">رمز عبور</label>
        <input type="password" id="password" name="password" class="form-control" placeholder="حداقل ۶ کاراکتر" required minlength="6">
    </div>
    <div class="mb-4">
        <label class="form-label" for="password_confirmation">تکرار رمز عبور</label>
        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="تکرار رمز عبور" required>
    </div>

    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
        <i class="bi bi-person-plus me-1"></i> ثبت‌نام
    </button>

    <p class="text-center mt-3 mb-0 small text-muted">
        حساب دارید؟ <a href="<?= url('login') ?>" class="text-decoration-none fw-bold">وارد شوید</a>
    </p>
</form>
