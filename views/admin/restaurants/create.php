<?php
/** @var string $pageTitle */
?>

<style>
.rest-form-card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:28px;margin-bottom:20px}
.rest-form-card h6{font-weight:700;font-size:.92rem;margin-bottom:20px;display:flex;align-items:center;gap:8px;color:#1e293b}
.rest-form-card h6 i{color:#6366f1}

/* Logo Upload */
.logo-upload{display:flex;align-items:center;gap:20px;margin-bottom:20px}
.logo-preview{width:100px;height:100px;border-radius:50%;background:#f1f5f9;border:3px dashed #d1d5db;display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;position:relative;cursor:pointer;transition:all .25s}
.logo-preview:hover{border-color:#6366f1;background:#f5f3ff}
.logo-preview img{width:100%;height:100%;object-fit:cover;border-radius:50%}
.logo-preview .logo-placeholder{text-align:center;color:#94a3b8}
.logo-preview .logo-placeholder i{font-size:1.5rem;display:block;margin-bottom:2px}
.logo-preview .logo-placeholder span{font-size:.6rem}
.logo-upload-info{flex:1}
.logo-upload-info h6{font-size:.82rem;margin-bottom:4px !important}
.logo-upload-info p{font-size:.72rem;color:#64748b;margin:0;line-height:1.5}
.logo-actions{display:flex;gap:6px;margin-top:8px}
.logo-actions .btn{font-size:.75rem;padding:4px 12px;border-radius:8px}
.logo-uploading{position:absolute;inset:0;background:rgba(255,255,255,.85);display:flex;align-items:center;justify-content:center;border-radius:50%}

.form-label{font-size:.82rem;font-weight:600;color:#374151;margin-bottom:6px}
.form-control,.form-select{border:1px solid #d1d5db;border-radius:12px;padding:10px 14px;font-size:.88rem;transition:border-color .2s,box-shadow .2s}
.form-control:focus,.form-select:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1)}
textarea.form-control{min-height:80px;resize:vertical}
.form-hint{font-size:.7rem;color:#9ca3af;margin-top:4px}
</style>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="bi bi-plus-circle text-primary me-2"></i>رستوران جدید</h4>
        <p class="text-muted small mb-0">اطلاعات رستوران یا کافه خود را وارد کنید.</p>
    </div>
    <a href="<?= url('admin/restaurants') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-right me-1"></i>بازگشت
    </a>
</div>

<form method="POST" action="<?= url('admin/restaurants') ?>">
    <?= csrf_field() ?>

    <!-- logo_id از AJAX آپلود -->
    <input type="hidden" name="logo_id" id="logoIdInput" value="">

    <!-- ═══ لوگو ═══ -->
    <div class="rest-form-card">
        <h6><i class="bi bi-image"></i>لوگو</h6>
        <div class="logo-upload">
            <div class="logo-preview" id="logoPreview" onclick="document.getElementById('logoFileInput').click()">
                <div class="logo-placeholder" id="logoPlaceholder">
                    <i class="bi bi-camera"></i>
                    <span>آپلود لوگو</span>
                </div>
                <img id="logoImg" src="" alt="" style="display:none">
                <div class="logo-uploading" id="logoSpinner" style="display:none">
                    <div class="spinner-border spinner-border-sm text-primary"></div>
                </div>
            </div>
            <div class="logo-upload-info">
                <h6>تصویر لوگوی رستوران</h6>
                <p>فرمت‌های مجاز: JPG, PNG, WebP — حداکثر ۲ مگابایت<br>ابعاد پیشنهادی: ۵۰۰×۵۰۰ پیکسل (مربعی)</p>
                <div class="logo-actions">
                    <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('logoFileInput').click()">
                        <i class="bi bi-upload me-1"></i>انتخاب تصویر
                    </button>
                    <button type="button" class="btn btn-outline-danger" id="logoRemoveBtn" style="display:none" onclick="removeLogo()">
                        <i class="bi bi-trash me-1"></i>حذف
                    </button>
                </div>
            </div>
        </div>
        <!-- فایل اینپوت مخفی (فقط برای انتخاب — آپلود واقعی AJAX) -->
        <input type="file" id="logoFileInput" accept="image/jpeg,image/png,image/webp,image/gif" class="d-none">
    </div>

    <!-- ═══ اطلاعات اصلی ═══ -->
    <div class="rest-form-card">
        <h6><i class="bi bi-shop"></i>اطلاعات اصلی</h6>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">نام رستوران <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" placeholder="مثلاً: کافه لمیز" required
                       value="<?= e($_POST['name'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">شناسه (slug)</label>
                <input type="text" name="slug" class="form-control" placeholder="cafe-lamiz" dir="ltr"
                       value="<?= e($_POST['slug'] ?? '') ?>">
                <div class="form-hint">خالی بگذارید تا خودکار ساخته شود. فقط حروف انگلیسی، عدد و خط تیره.</div>
            </div>
            <div class="col-12">
                <label class="form-label">توضیحات</label>
                <textarea name="description" class="form-control" placeholder="معرفی کوتاه رستوران..."><?= e($_POST['description'] ?? '') ?></textarea>
            </div>
        </div>
    </div>

    <!-- ═══ اطلاعات تماس ═══ -->
    <div class="rest-form-card">
        <h6><i class="bi bi-telephone"></i>اطلاعات تماس و مکان</h6>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">شماره تلفن</label>
                <input type="text" name="phone" class="form-control" placeholder="021-12345678" dir="ltr"
                       value="<?= e($_POST['phone'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">شهر</label>
                <input type="text" name="city" class="form-control" placeholder="تهران"
                       value="<?= e($_POST['city'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label">آدرس کامل</label>
                <textarea name="address" class="form-control" rows="2" placeholder="آدرس دقیق..."><?= e($_POST['address'] ?? '') ?></textarea>
            </div>
        </div>
    </div>

    <!-- ═══ تنظیمات ═══ -->
    <div class="rest-form-card">
        <h6><i class="bi bi-gear"></i>تنظیمات</h6>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">واحد پول</label>
                <select name="currency" class="form-select">
                    <option value="تومان" <?= ($_POST['currency'] ?? '') === 'تومان' ? 'selected' : '' ?>>تومان</option>
                    <option value="ریال" <?= ($_POST['currency'] ?? '') === 'ریال' ? 'selected' : '' ?>>ریال</option>
                    <option value="دلار" <?= ($_POST['currency'] ?? '') === 'دلار' ? 'selected' : '' ?>>دلار</option>
                    <option value="یورو" <?= ($_POST['currency'] ?? '') === 'یورو' ? 'selected' : '' ?>>یورو</option>
                </select>
            </div>
        </div>
    </div>

    <!-- ═══ دکمه‌ها ═══ -->
    <div class="d-flex justify-content-between">
        <a href="<?= url('admin/restaurants') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-x-lg me-1"></i>انصراف
        </a>
        <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-check-lg me-1"></i>ایجاد رستوران
        </button>
    </div>
</form>

<script>
(function(){
    var fileInput    = document.getElementById('logoFileInput');
    var logoIdInput  = document.getElementById('logoIdInput');
    var logoImg      = document.getElementById('logoImg');
    var placeholder  = document.getElementById('logoPlaceholder');
    var removeBtn    = document.getElementById('logoRemoveBtn');
    var spinner      = document.getElementById('logoSpinner');
    var csrfToken    = document.querySelector('input[name="csrf_token"]').value;

    fileInput.addEventListener('change', function(){
        var file = this.files[0];
        if (!file) return;

        // اعتبارسنجی سمت کلاینت
        var allowed = ['image/jpeg','image/png','image/webp','image/gif'];
        if (!allowed.includes(file.type)) {
            alert('فرمت تصویر نامعتبر. فقط JPG, PNG, WebP و GIF مجاز است.');
            this.value = '';
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            alert('حجم تصویر نباید بیشتر از ۲ مگابایت باشد.');
            this.value = '';
            return;
        }

        // نمایش اسپینر
        spinner.style.display = 'flex';

        // آپلود AJAX به MediaController
        var formData = new FormData();
        formData.append('file', file);
        formData.append('csrf_token', csrfToken);

        fetch('<?= url("admin/media/upload") ?>', {
            method: 'POST',
            body: formData
        })
        .then(function(res){ return res.json(); })
        .then(function(data){
            spinner.style.display = 'none';
            if (data.success && data.data && data.data.id) {
                // ذخیره media_id
                logoIdInput.value = data.data.id;

                // پیش‌نمایش
                var imgUrl = data.data.file_url || data.data.url || '';
                logoImg.src = imgUrl;
                logoImg.style.display = '';
                placeholder.style.display = 'none';
                removeBtn.style.display = '';
            } else {
                alert(data.message || 'خطا در آپلود لوگو');
            }
        })
        .catch(function(){
            spinner.style.display = 'none';
            alert('خطا در ارتباط با سرور');
        });

        this.value = '';
    });

    window.removeLogo = function(){
        logoIdInput.value = '';
        logoImg.style.display = 'none';
        logoImg.src = '';
        placeholder.style.display = '';
        removeBtn.style.display = 'none';
    };
})();
</script>