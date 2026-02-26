<form method="POST" action="<?= url('login') ?>" autocomplete="off">
    <?= csrf_field() ?>

    <div class="mb-3">
        <label class="form-label" for="email">ایمیل</label>
        <input type="email" id="email" name="email" class="form-control"
               value="<?= e(old('email')) ?>" placeholder="info@example.com" required autofocus>
    </div>

    <div class="mb-3">
        <label class="form-label" for="password">رمز عبور</label>
        <div class="input-group">
            <input type="password" id="password" name="password" class="form-control" placeholder="رمز عبور" required>
            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword()">
                <i class="bi bi-eye" id="eye-icon"></i>
            </button>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="remember" name="remember">
            <label class="form-check-label small" for="remember">مرا به خاطر بسپار</label>
        </div>
        <a href="<?= url('forgot-password') ?>" class="small text-decoration-none">فراموشی رمز؟</a>
    </div>

    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
        <i class="bi bi-box-arrow-in-left me-1"></i> ورود
    </button>

    <p class="text-center mt-3 mb-0 small text-muted">
        حساب ندارید؟ <a href="<?= url('register') ?>" class="text-decoration-none fw-bold">ثبت‌نام کنید</a>
    </p>
</form>

<script>
function togglePassword() {
    const p = document.getElementById('password');
    const i = document.getElementById('eye-icon');
    if (p.type === 'password') { p.type = 'text'; i.classList.replace('bi-eye', 'bi-eye-slash'); }
    else { p.type = 'password'; i.classList.replace('bi-eye-slash', 'bi-eye'); }
}
</script>
