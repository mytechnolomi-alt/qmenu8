<?php
/**
 * ═══════════════════════════════════════
 *  QMenu — مدیریت قالب‌ها
 *  نصب / فعال‌سازی / غیرفعال / حذف
 * ═══════════════════════════════════════
 * @var array $themes
 */
$totalThemes  = count($themes);
$activeThemes = count(array_filter($themes, fn($t) => $t['active']));
?>

<style>
/* ═══ Header Stats ═══ */
.ti-stats{display:flex;gap:12px;margin-bottom:24px;flex-wrap:wrap}
.ti-stat{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:14px 20px;display:flex;align-items:center;gap:12px;flex:1;min-width:160px}
.ti-stat-icon{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.2rem}
.ti-stat-num{font-size:1.3rem;font-weight:800;line-height:1}
.ti-stat-label{font-size:.72rem;color:#64748b;margin-top:2px}

/* ═══ Theme List ═══ */
.ti-list{display:flex;flex-direction:column;gap:10px;margin-bottom:28px}
.ti-card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;overflow:hidden;transition:all .25s}
.ti-card:hover{border-color:#c7d2fe;box-shadow:0 4px 16px rgba(99,102,241,.06)}
.ti-card.disabled{opacity:.65}
.ti-card.disabled .ti-cover img{filter:grayscale(.6)}

.ti-inner{display:flex;gap:0}
@media(max-width:575px){.ti-inner{flex-direction:column}}

.ti-cover{width:180px;min-height:120px;flex-shrink:0;background:#f1f5f9;overflow:hidden;position:relative}
@media(max-width:575px){.ti-cover{width:100%;height:140px}}
.ti-cover img{width:100%;height:100%;object-fit:cover;transition:transform .3s}
.ti-card:hover .ti-cover img{transform:scale(1.03)}

.ti-body{flex:1;padding:16px 18px;display:flex;flex-direction:column;justify-content:center;min-width:0}
.ti-body h6{font-size:.95rem;font-weight:700;margin-bottom:3px;display:flex;align-items:center;gap:8px}
.ti-meta{font-size:.72rem;color:#64748b;margin-bottom:6px;display:flex;gap:10px;flex-wrap:wrap}
.ti-meta span{display:flex;align-items:center;gap:3px}
.ti-desc{font-size:.78rem;color:#64748b;line-height:1.5;margin-bottom:8px}
.ti-colors{display:flex;gap:3px;margin-bottom:8px}
.ti-color{width:16px;height:16px;border-radius:50%;border:2px solid #fff;box-shadow:0 0 0 1px #ddd}
.ti-features{display:flex;flex-wrap:wrap;gap:3px;margin-bottom:8px}
.ti-feat{font-size:.6rem;padding:2px 8px;border-radius:20px;background:#f1f5f9;color:#64748b}

.ti-actions{flex-shrink:0;display:flex;flex-direction:column;justify-content:center;gap:6px;padding:16px;border-right:1px solid #f0f0f0}
@media(max-width:575px){.ti-actions{flex-direction:row;border-right:none;border-top:1px solid #f0f0f0;padding:12px 16px}}
.ti-actions .btn{font-size:.78rem;padding:6px 14px;border-radius:10px;white-space:nowrap}

.ti-badge{font-size:.62rem;padding:2px 8px;border-radius:20px;font-weight:600}
.ti-badge-active{background:#dcfce7;color:#16a34a}
.ti-badge-inactive{background:#fef3c7;color:#d97706}
.ti-badge-default{background:#ede9fe;color:#7c3aed}

/* ═══ Upload Section ═══ */
.ti-upload-card{background:#fff;border:2px dashed #d1d5db;border-radius:18px;padding:32px;text-align:center;transition:all .25s;cursor:pointer}
.ti-upload-card:hover,.ti-upload-card.dragover{border-color:#6366f1;background:#f5f3ff}
.ti-upload-icon{width:64px;height:64px;border-radius:50%;background:#f1f5f9;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:1.6rem;color:#6366f1}
.ti-file-info{background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:12px 16px;display:none;margin-top:16px;text-align:right}
.ti-file-info.show{display:flex;align-items:center;gap:10px}

/* ═══ Structure Guide ═══ */
.ti-guide{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:20px;margin-top:16px}
.ti-guide pre{background:#1e293b;color:#e2e8f0;border-radius:10px;padding:16px;font-size:.78rem;line-height:1.8;direction:ltr;text-align:left;overflow-x:auto}

/* ═══ Delete Confirm Modal ═══ */
.ti-modal-bg{position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:2000;display:none;align-items:center;justify-content:center;backdrop-filter:blur(3px)}
.ti-modal-bg.show{display:flex}
.ti-modal{background:#fff;border-radius:20px;padding:28px;width:90%;max-width:400px;animation:tiPop .25s ease;box-shadow:0 20px 60px rgba(0,0,0,.15)}
@keyframes tiPop{from{opacity:0;transform:scale(.9)}to{opacity:1;transform:scale(1)}}
</style>

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="bi bi-brush text-primary me-2"></i>مدیریت قالب‌ها</h4>
        <p class="text-muted small mb-0">قالب‌های نصب‌شده را مدیریت کنید یا قالب جدید نصب کنید.</p>
    </div>
</div>

<!-- ═══ آمار ═══ -->
<div class="ti-stats">
    <div class="ti-stat">
        <div class="ti-stat-icon" style="background:#ede9fe;color:#7c3aed"><i class="bi bi-palette"></i></div>
        <div><div class="ti-stat-num"><?= $totalThemes ?></div><div class="ti-stat-label">کل قالب‌ها</div></div>
    </div>
    <div class="ti-stat">
        <div class="ti-stat-icon" style="background:#dcfce7;color:#16a34a"><i class="bi bi-check-circle"></i></div>
        <div><div class="ti-stat-num"><?= $activeThemes ?></div><div class="ti-stat-label">فعال</div></div>
    </div>
    <div class="ti-stat">
        <div class="ti-stat-icon" style="background:#fef3c7;color:#d97706"><i class="bi bi-pause-circle"></i></div>
        <div><div class="ti-stat-num"><?= $totalThemes - $activeThemes ?></div><div class="ti-stat-label">غیرفعال</div></div>
    </div>
</div>

<!-- ═══ لیست قالب‌ها ═══ -->
<?php if (!empty($themes)): ?>
<h6 class="fw-bold mb-3"><i class="bi bi-grid me-2"></i>قالب‌های نصب‌شده</h6>
<div class="ti-list">
    <?php foreach ($themes as $key => $theme): ?>
    <div class="ti-card <?= !$theme['active'] ? 'disabled' : '' ?>" id="themeRow_<?= $key ?>">
        <div class="ti-inner">
            <!-- کاور -->
            <div class="ti-cover">
                <img src="<?= url("admin/themes/{$key}/cover") ?>" alt="<?= e($theme['name']) ?>" loading="lazy">
            </div>

            <!-- اطلاعات -->
            <div class="ti-body">
                <h6>
                    <i class="bi <?= e($theme['icon']) ?> text-primary"></i>
                    <?= e($theme['name']) ?>
                    <?php if ($theme['is_default']): ?>
                        <span class="ti-badge ti-badge-default">پیش‌فرض</span>
                    <?php elseif ($theme['active']): ?>
                        <span class="ti-badge ti-badge-active">فعال</span>
                    <?php else: ?>
                        <span class="ti-badge ti-badge-inactive">غیرفعال</span>
                    <?php endif; ?>
                </h6>

                <div class="ti-meta">
                    <span><i class="bi bi-tag text-muted"></i>v<?= e($theme['version']) ?></span>
                    <span><i class="bi bi-person text-muted"></i><?= e($theme['author']) ?></span>
                    <span><i class="bi bi-file-earmark text-muted"></i><?= $theme['file_count'] ?> فایل</span>
                    <span><i class="bi bi-hdd text-muted"></i><?= $theme['size_human'] ?></span>
                </div>

                <?php if ($theme['description']): ?>
                <div class="ti-desc"><?= e(mb_substr($theme['description'], 0, 120)) ?></div>
                <?php endif; ?>

                <?php if (!empty($theme['colors'])): ?>
                <div class="ti-colors">
                    <?php foreach ($theme['colors'] as $c): ?>
                    <div class="ti-color" style="background:<?= e($c) ?>" title="<?= e($c) ?>"></div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php if (!empty($theme['features'])): ?>
                <div class="ti-features">
                    <?php foreach (array_slice($theme['features'], 0, 5) as $f): ?>
                    <span class="ti-feat"><?= e($f) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- دکمه‌ها -->
            <div class="ti-actions">
                <?php if ($theme['is_default']): ?>
                    <!-- starter غیرقابل تغییر -->
                    <span class="btn btn-sm btn-light pe-none text-muted"><i class="bi bi-lock me-1"></i>ثابت</span>
                <?php else: ?>
                    <?php if ($theme['active']): ?>
                        <button class="btn btn-sm btn-outline-warning" onclick="toggleTheme('<?= $key ?>', this)" title="غیرفعال کردن">
                            <i class="bi bi-pause-circle me-1"></i>غیرفعال
                        </button>
                    <?php else: ?>
                        <button class="btn btn-sm btn-outline-success" onclick="toggleTheme('<?= $key ?>', this)" title="فعال کردن">
                            <i class="bi bi-check-circle me-1"></i>فعال
                        </button>
                    <?php endif; ?>

                    <button class="btn btn-sm btn-outline-danger" onclick="confirmDelete('<?= $key ?>', '<?= addslashes($theme['name']) ?>')">
                        <i class="bi bi-trash me-1"></i>حذف
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="text-center text-muted py-5">
    <i class="bi bi-palette display-4 opacity-25 d-block mb-3"></i>
    <p>هنوز قالبی نصب نشده. اولین قالب را آپلود کنید!</p>
</div>
<?php endif; ?>

<!-- ═══ آپلود قالب جدید ═══ -->
<h6 class="fw-bold mb-3 mt-4"><i class="bi bi-cloud-upload me-2"></i>نصب قالب جدید</h6>
<form method="POST" action="<?= url('admin/themes/install') ?>" enctype="multipart/form-data" id="uploadForm">
    <?= csrf_field() ?>

    <div class="ti-upload-card" id="dropZone">
        <div class="ti-upload-icon"><i class="bi bi-file-earmark-zip"></i></div>
        <p class="fw-bold text-dark mb-1">فایل ZIP قالب را بکشید و رها کنید</p>
        <p class="text-muted small mb-0">یا کلیک کنید — حداکثر ۱۰ مگابایت</p>
        <input type="file" name="theme_zip" id="fileInput" accept=".zip" class="d-none">
    </div>

    <!-- فایل انتخاب‌شده -->
    <div class="ti-file-info" id="fileInfo">
        <i class="bi bi-file-earmark-zip fs-4 text-primary"></i>
        <div class="flex-grow-1">
            <div class="fw-bold small" id="fileName"></div>
            <div class="text-muted" style="font-size:.72rem" id="fileSize"></div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearFile()"><i class="bi bi-x-lg"></i></button>
    </div>

    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold mt-3" id="uploadBtn" disabled style="border-radius:12px">
        <i class="bi bi-cloud-upload me-1"></i>نصب قالب
    </button>
</form>

<!-- ═══ راهنما ═══ -->
<div class="ti-guide">
    <h6 class="fw-bold small mb-3"><i class="bi bi-info-circle text-primary me-1"></i>ساختار مورد نیاز فایل ZIP</h6>
    <pre>theme-name/
├── index.php      ← <span style="color:#f87171">الزامی</span> — فایل اصلی قالب
├── info.json      ← <span style="color:#fbbf24">پیشنهادی</span> — متادیتا
├── cover.jpg      ← <span style="color:#fbbf24">پیشنهادی</span> — پیش‌نمایش
└── assets/        ← <span style="color:#94a3b8">اختیاری</span> — CSS/JS/تصاویر</pre>
    <div class="small text-muted mt-2">
        <i class="bi bi-check-circle text-success me-1"></i>اگر قالب قبلاً وجود داشته باشد، نسخه قبلی بک‌آپ می‌شود.
        <br>
        <i class="bi bi-check-circle text-success me-1"></i>نام قالب از <code>info.json → slug</code> یا نام فولدر استخراج می‌شود.
    </div>
</div>

<!-- ═══ مودال تأیید حذف ═══ -->
<div class="ti-modal-bg" id="deleteModal" onclick="if(event.target===this)closeDeleteModal()">
    <div class="ti-modal">
        <div class="text-center mb-3">
            <div style="width:56px;height:56px;border-radius:50%;background:#fef2f2;display:flex;align-items:center;justify-content:center;margin:0 auto 12px">
                <i class="bi bi-trash fs-4 text-danger"></i>
            </div>
            <h5 class="fw-bold">حذف قالب</h5>
            <p class="text-muted small" id="deleteMsg">آیا مطمئنید؟</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-light flex-fill py-2" onclick="closeDeleteModal()" style="border-radius:12px">انصراف</button>
            <button class="btn btn-danger flex-fill py-2 fw-bold" id="confirmDeleteBtn" onclick="doDelete()" style="border-radius:12px">
                <i class="bi bi-trash me-1"></i>حذف
            </button>
        </div>
    </div>
</div>

<script>
(function(){
    const TOGGLE_URL = '<?= url("admin/themes/toggle") ?>';
    const DELETE_URL = '<?= url("admin/themes/delete") ?>';
    const CSRF      = '<?= csrf_token() ?>';

    let deleteSlug = '';

    // ═══ Toggle Active ═══
    window.toggleTheme = async function(slug, btn){
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        try {
            const res = await fetch(TOGGLE_URL, {
                method: 'POST',
                headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'X-Requested-With':'XMLHttpRequest'},
                body: JSON.stringify({ slug, csrf_token: CSRF })
            });
            const json = await res.json();
            if (json.success) {
                location.reload();
            } else {
                alert(json.message || 'خطا');
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>تلاش مجدد';
            }
        } catch(e) {
            alert('خطا در ارتباط');
            btn.disabled = false;
        }
    };

    // ═══ Delete ═══
    window.confirmDelete = function(slug, name){
        deleteSlug = slug;
        document.getElementById('deleteMsg').textContent = 'قالب «' + name + '» برای همیشه حذف می‌شود. ادامه می‌دهید؟';
        document.getElementById('deleteModal').classList.add('show');
        document.body.style.overflow = 'hidden';
    };
    window.closeDeleteModal = function(){
        document.getElementById('deleteModal').classList.remove('show');
        document.body.style.overflow = '';
    };
    window.doDelete = async function(){
        var btn = document.getElementById('confirmDeleteBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        try {
            const res = await fetch(DELETE_URL, {
                method:'POST',
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'X-Requested-With':'XMLHttpRequest'},
                body: JSON.stringify({ slug: deleteSlug, csrf_token: CSRF })
            });
            const json = await res.json();
            if (json.success) {
                closeDeleteModal();
                var row = document.getElementById('themeRow_' + deleteSlug);
                if (row) {
                    row.style.transition = 'all .3s';
                    row.style.opacity = '0';
                    row.style.transform = 'translateX(40px)';
                    setTimeout(function(){ row.remove(); }, 300);
                }
            } else {
                alert(json.message || 'خطا در حذف');
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-trash me-1"></i>حذف';
            }
        } catch(e) {
            alert('خطا در ارتباط');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-trash me-1"></i>حذف';
        }
    };

    // ═══ File Upload ═══
    var dropZone  = document.getElementById('dropZone');
    var fileInput = document.getElementById('fileInput');
    var fileInfo  = document.getElementById('fileInfo');
    var uploadBtn = document.getElementById('uploadBtn');
    var form      = document.getElementById('uploadForm');

    dropZone.addEventListener('click', function(){ fileInput.click(); });
    dropZone.addEventListener('dragover', function(e){ e.preventDefault(); dropZone.classList.add('dragover'); });
    dropZone.addEventListener('dragleave', function(){ dropZone.classList.remove('dragover'); });
    dropZone.addEventListener('drop', function(e){
        e.preventDefault(); dropZone.classList.remove('dragover');
        if(e.dataTransfer.files.length){ fileInput.files = e.dataTransfer.files; showFile(e.dataTransfer.files[0]); }
    });
    fileInput.addEventListener('change', function(){ if(fileInput.files.length) showFile(fileInput.files[0]); });

    function showFile(f){
        if(!f.name.toLowerCase().endsWith('.zip')){ alert('فقط فایل ZIP مجاز است'); fileInput.value=''; return; }
        if(f.size > 10*1024*1024){ alert('حجم فایل نباید بیشتر از ۱۰ مگابایت باشد'); fileInput.value=''; return; }
        document.getElementById('fileName').textContent = f.name;
        document.getElementById('fileSize').textContent = formatSize(f.size);
        fileInfo.classList.add('show');
        dropZone.style.display = 'none';
        uploadBtn.disabled = false;
    }

    window.clearFile = function(){
        fileInput.value = '';
        fileInfo.classList.remove('show');
        dropZone.style.display = '';
        uploadBtn.disabled = true;
    };

    form.addEventListener('submit', function(){
        uploadBtn.disabled = true;
        uploadBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>در حال نصب...';
    });

    function formatSize(b){
        if(b<1024) return b+' B';
        if(b<1048576) return (b/1024).toFixed(1)+' KB';
        return (b/1048576).toFixed(1)+' MB';
    }
})();
</script>