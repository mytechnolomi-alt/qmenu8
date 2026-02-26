<?php
/** @var array $files */
/** @var int $total */
/** @var int $pages */
/** @var int $page */
/** @var string $type */
/** @var string $search */

$componentAjaxUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/components/upload/ajax_handler.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-images me-2"></i>مدیریت رسانه</h5>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadModal">
        <i class="bi bi-cloud-upload me-1"></i>آپلود فایل جدید
    </button>
</div>

<!-- فیلترها -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-2">
        <form method="GET" action="<?= url('admin/media') ?>" class="d-flex align-items-center gap-3">
            <select name="type" class="form-select form-select-sm" style="max-width:150px" onchange="this.form.submit()">
                <option value="">همه انواع</option>
                <option value="image" <?= $type==='image'?'selected':'' ?>>تصاویر</option>
                <option value="video" <?= $type==='video'?'selected':'' ?>>ویدئوها</option>
            </select>
            <div class="input-group input-group-sm" style="max-width:300px">
                <input type="text" name="q" class="form-control" placeholder="جستجو..." value="<?= e($search) ?>">
                <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
            </div>
            <span class="text-muted small ms-auto"><?= number_format($total) ?> فایل</span>
        </form>
    </div>
</div>

<!-- گرید فایل‌ها -->
<div class="row g-3">
    <?php if (empty($files)): ?>
        <div class="col-12 text-center py-5 text-muted">
            <i class="bi bi-cloud-upload display-4 opacity-25"></i>
            <p class="mt-2">هنوز فایلی آپلود نشده</p>
        </div>
    <?php endif; ?>

    <?php foreach ($files as $file): ?>
    <div class="col-6 col-md-4 col-lg-3 col-xl-2" id="media_<?= $file->id ?>">
        <div class="card border-0 shadow-sm h-100 media-card" data-id="<?= $file->id ?>" style="cursor:pointer">
            <div class="position-relative" style="padding-top:100%;overflow:hidden;background:#f3f4f6;border-radius:8px 8px 0 0">
                <?php if ($file->file_type === 'image'): ?>
                    <img src="<?= e($file->thumbnail_url ?: $file->file_url) ?>"
                         class="position-absolute top-0 start-0 w-100 h-100" style="object-fit:cover">
                <?php elseif ($file->file_type === 'video'): ?>
                    <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center" style="background:#1a1a2e">
                        <i class="bi bi-play-circle text-white" style="font-size:2.5rem;opacity:.7"></i>
                    </div>
                <?php else: ?>
                    <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center">
                        <i class="bi bi-file-earmark text-muted" style="font-size:2.5rem"></i>
                    </div>
                <?php endif; ?>

                <?php if ($file->usage_count > 0): ?>
                    <span class="position-absolute top-0 end-0 m-1 badge bg-primary" style="font-size:.6rem">
                        <i class="bi bi-link-45deg"></i> <?= $file->usage_count ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="card-body p-2">
                <p class="small mb-0 text-truncate" title="<?= e($file->original_name) ?>"><?= e($file->original_name) ?></p>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <span class="text-muted" style="font-size:.65rem"><?= formatSize($file->file_size) ?></span>
                    <div class="btn-group btn-group-sm">
                        <a href="<?= e($file->file_url) ?>" target="_blank" class="btn btn-outline-secondary" style="padding:1px 4px" title="مشاهده">
                            <i class="bi bi-eye" style="font-size:.7rem"></i>
                        </a>
                        <a href="<?= e($file->file_url) ?>" download class="btn btn-outline-secondary" style="padding:1px 4px" title="دانلود">
                            <i class="bi bi-download" style="font-size:.7rem"></i>
                        </a>
                        <?php if ($file->usage_count === 0): ?>
                        <button class="btn btn-outline-danger" style="padding:1px 4px" title="حذف"
                                onclick="deleteMedia(<?= $file->id ?>,this)">
                            <i class="bi bi-trash" style="font-size:.7rem"></i>
                        </button>
                        <?php else: ?>
                        <button class="btn btn-outline-secondary" style="padding:1px 4px" disabled title="در حال استفاده">
                            <i class="bi bi-lock" style="font-size:.7rem"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- صفحه‌بندی -->
<?php if ($pages > 1): ?>
<nav class="mt-4">
    <ul class="pagination pagination-sm justify-content-center">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
            <li class="page-item <?= $p===$page?'active':'' ?>">
                <a class="page-link" href="<?= url("admin/media?page={$p}&type={$type}&q=" . urlencode($search)) ?>"><?= $p ?></a>
            </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>

<!-- مودال آپلود -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h6 class="modal-title fw-bold"><i class="bi bi-cloud-upload me-1"></i>آپلود فایل</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <form id="uploadForm" enctype="multipart/form-data">
                <div id="uploadDropZone" class="border border-2 border-dashed rounded-3 p-5 text-center mb-3" style="cursor:pointer;transition:all .2s">
                    <i class="bi bi-cloud-upload display-5 text-muted"></i>
                    <p class="text-muted mt-2 mb-0">فایل را بکشید اینجا یا کلیک کنید</p>
                    <small class="text-muted">تصویر (JPG, PNG, WebP) یا ویدئو (MP4, WebM) — حداکثر 50MB</small>
                    <input type="file" id="uploadFileInput" multiple accept="image/*,video/*" class="d-none">
                </div>
                <div id="uploadProgress" style="display:none">
                    <div class="progress mb-2"><div class="progress-bar progress-bar-striped progress-bar-animated" id="uploadBar" style="width:0%"></div></div>
                    <p class="small text-muted text-center" id="uploadStatus">در حال آپلود...</p>
                </div>
                <div id="uploadResults"></div>
            </form>
        </div>
    </div></div>
</div>

<!-- مودال پیش‌نمایش -->
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h6 class="modal-title fw-bold" id="previewTitle"></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body text-center p-0" id="previewBody"></div>
        <div class="modal-footer justify-content-between" id="previewFooter"></div>
    </div></div>
</div>

<script>
(function() {
    const COMPONENT_AJAX = '<?= $componentAjaxUrl ?>';
    const CONTROLLER_UPLOAD = '<?= url('admin/media/upload') ?>';
    const CONTROLLER_DELETE = '<?= url('admin/media/delete') ?>';
    const CONTROLLER_DETAIL = '<?= url('admin/media/') ?>';
    const APP_CSRF = '<?= csrf_token() ?>';
    const USER_ID = '<?= \Core\Auth::id() ?>';

    // ═══ آپلود ═══
    const dropZone = document.getElementById('uploadDropZone');
    const fileInput = document.getElementById('uploadFileInput');

    if (dropZone && fileInput) {
        dropZone.addEventListener('click', function() { fileInput.click(); });
        dropZone.addEventListener('dragover', function(e) { e.preventDefault(); dropZone.classList.add('border-primary','bg-light'); });
        dropZone.addEventListener('dragleave', function() { dropZone.classList.remove('border-primary','bg-light'); });
        dropZone.addEventListener('drop', function(e) { e.preventDefault(); dropZone.classList.remove('border-primary','bg-light'); uploadFiles(e.dataTransfer.files); });
        fileInput.addEventListener('change', function() { uploadFiles(fileInput.files); });
    }

    async function uploadFiles(files) {
        const bar = document.getElementById('uploadBar');
        const status = document.getElementById('uploadStatus');
        const results = document.getElementById('uploadResults');
        document.getElementById('uploadProgress').style.display = '';

        // تلاش اول: آپلود از طریق کامپوننت
        let componentCsrf = '';
        try {
            const cr = await fetch(COMPONENT_AJAX + '?action=csrf_token');
            const cj = await cr.json();
            if (cj.success) componentCsrf = cj.data?.token || cj.token || '';
        } catch(e) {
            // fallback: از CSRF اپلیکیشن استفاده می‌کنیم
        }

        for (let i = 0; i < files.length; i++) {
            status.textContent = 'آپلود ' + (i+1) + '/' + files.length + ': ' + files[i].name;
            bar.style.width = Math.round((i/files.length)*100) + '%';

            let uploaded = false;

            // ── تلاش ۱: کامپوننت ajax_handler ──
            if (componentCsrf) {
                try {
                    const fd = new FormData();
                    fd.append('files', files[i]);
                    fd.append('folder', 'general');
                    fd.append('csrf_token', componentCsrf);
                    if (USER_ID) fd.append('user_id', USER_ID);

                    const res = await fetch(COMPONENT_AJAX + '?action=upload', { method: 'POST', body: fd });
                    const json = await res.json();
                    if (json.success) {
                        results.innerHTML += '<div class="alert alert-success py-1 px-2 small mb-1"><i class="bi bi-check-circle me-1"></i>' + escHtml(files[i].name) + '</div>';
                        uploaded = true;
                        // رفرش CSRF کامپوننت
                        try {
                            const cr2 = await fetch(COMPONENT_AJAX + '?action=csrf_token');
                            const cj2 = await cr2.json();
                            if (cj2.success) componentCsrf = cj2.data?.token || cj2.token || '';
                        } catch(e) {}
                    } else {
                        console.warn('Component upload failed:', json.message);
                    }
                } catch (e) {
                    console.warn('Component upload error:', e);
                }
            }

            // ── تلاش ۲: controller اپلیکیشن ──
            if (!uploaded) {
                try {
                    const fd = new FormData();
                    fd.append('file', files[i]);
                    fd.append('folder', 'general');
                    fd.append('csrf_token', APP_CSRF);

                    const res = await fetch(CONTROLLER_UPLOAD, {
                        method: 'POST',
                        body: fd,
                        headers: {'X-Requested-With': 'XMLHttpRequest'}
                    });
                    const json = await res.json();
                    if (json.success) {
                        results.innerHTML += '<div class="alert alert-success py-1 px-2 small mb-1"><i class="bi bi-check-circle me-1"></i>' + escHtml(files[i].name) + '</div>';
                        uploaded = true;
                    } else {
                        results.innerHTML += '<div class="alert alert-danger py-1 px-2 small mb-1"><i class="bi bi-x-circle me-1"></i>' + escHtml(files[i].name) + ': ' + (json.message||'خطا') + '</div>';
                    }
                } catch (e) {
                    results.innerHTML += '<div class="alert alert-danger py-1 px-2 small mb-1"><i class="bi bi-x-circle me-1"></i>' + escHtml(files[i].name) + ': خطا</div>';
                }
            }
        }

        bar.style.width = '100%';
        status.textContent = 'تکمیل شد! صفحه رفرش می‌شود...';
        setTimeout(function() { location.reload(); }, 1500);
    }

    // ═══ حذف — با CSRF ═══
    window.deleteMedia = async function(id, btn) {
        if (!confirm('آیا مطمئنید؟')) return;
        btn.disabled = true;
        try {
            const fd = new FormData();
            fd.append('file_id', id);
            fd.append('csrf_token', APP_CSRF);

            const res = await fetch(CONTROLLER_DELETE, {
                method: 'POST',
                body: fd,
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            });
            const json = await res.json();
            if (json.success) {
                var el = document.getElementById('media_' + id);
                if (el) el.remove();
            } else {
                alert(json.message || 'خطا در حذف');
                btn.disabled = false;
            }
        } catch(e) {
            alert('خطا در حذف');
            btn.disabled = false;
        }
    };

    // ═══ پیش‌نمایش ═══
    document.querySelectorAll('.media-card').forEach(function(card) {
        var imgArea = card.querySelector('.position-relative');
        if (imgArea) {
            imgArea.addEventListener('click', async function() {
                var id = card.dataset.id;
                try {
                    var res = await fetch(CONTROLLER_DETAIL + id, {
                        headers: {'X-Requested-With': 'XMLHttpRequest'}
                    });
                    var json = await res.json();
                    if (!json.success) return;
                    var f = json.file;
                    document.getElementById('previewTitle').textContent = f.original_name;
                    var body = document.getElementById('previewBody');
                    if (f.file_type === 'image') {
                        body.innerHTML = '<img src="' + f.file_url + '" class="img-fluid">';
                    } else if (f.file_type === 'video') {
                        body.innerHTML = '<video src="' + f.file_url + '" controls class="w-100" style="max-height:500px"></video>';
                    } else {
                        body.innerHTML = '<div class="p-5 text-muted"><i class="bi bi-file-earmark display-3"></i></div>';
                    }
                    var foot = document.getElementById('previewFooter');
                    foot.innerHTML = '<span class="small text-muted">' + formatSizeJS(f.file_size) + ' — ' + f.mime_type + (f.width ? ' — '+f.width+'×'+f.height : '') + '</span>' +
                        '<a href="' + f.file_url + '" download class="btn btn-sm btn-outline-primary"><i class="bi bi-download me-1"></i>دانلود</a>';
                    new bootstrap.Modal(document.getElementById('previewModal')).show();
                } catch(e) {
                    console.error('Preview error:', e);
                }
            });
        }
    });

    function formatSizeJS(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes/1024).toFixed(1) + ' KB';
        return (bytes/1048576).toFixed(1) + ' MB';
    }

    function escHtml(s) {
        var d = document.createElement('div');
        d.textContent = s || '';
        return d.innerHTML;
    }
})();
</script>

<?php
function formatSize(int $bytes): string {
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes/1024, 1) . ' KB';
    return round($bytes/1048576, 1) . ' MB';
}
?>