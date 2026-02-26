<form method="POST" action="<?= url('forgot-password') ?>">
    <?= csrf_field() ?>

    <p class="text-muted small mb-3">ایمیل خود را وارد کنید تا لینک بازیابی رمز برایتان ارسال شود.</p>

    <div class="mb-4">
        <label class="form-label" for="email">ایمیل</label>
        <input type="email" id="email" name="email" class="form-control" placeholder="info@example.com" required autofocus>
    </div>

    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
        <i class="bi bi-envelope me-1"></i> ارسال لینک بازیابی
    </button>

    <p class="text-center mt-3 mb-0 small">
        <a href="<?= url('login') ?>" class="text-decoration-none"><i class="bi bi-arrow-right me-1"></i>بازگشت به ورود</a>
    </p>
</form>
