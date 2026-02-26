<?php
/** @var object $restaurant */
/** @var int $categoryCount */
/** @var int $itemCount */
/** @var string $currentTheme */
/** @var string $menuUrl */
/** @var array $themes */
$rid = $restaurant->id;
$slug = $restaurant->slug;
?>

<style>
/* ═══ Tab Navigation ═══ */
.menu-tabs{display:flex;gap:4px;background:#fff;border-radius:14px;padding:5px;box-shadow:0 1px 4px rgba(0,0,0,.05);margin-bottom:28px;border:1px solid #eee}
.menu-tab{flex:1;text-align:center;padding:11px 16px;border-radius:10px;font-size:.88rem;font-weight:600;color:#64748b;cursor:pointer;transition:all .25s;border:none;background:none;display:flex;align-items:center;justify-content:center;gap:8px}
.menu-tab:hover{color:#4f46e5;background:#f5f3ff}
.menu-tab.active{background:#6366f1;color:#fff;box-shadow:0 2px 8px rgba(99,102,241,.3)}
.menu-tab i{font-size:1.1rem}
.tab-panel{display:none;animation:tabFade .3s ease}
.tab-panel.active{display:block}
@keyframes tabFade{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}

/* ═══ Link Card ═══ */
.link-card{background:linear-gradient(135deg,#6366f1 0%,#818cf8 100%);border-radius:20px;padding:28px;color:#fff;position:relative;overflow:hidden}
.link-card::before{content:'';position:absolute;top:-40px;right:-40px;width:160px;height:160px;background:rgba(255,255,255,.08);border-radius:50%}
.link-card::after{content:'';position:absolute;bottom:-30px;left:-20px;width:100px;height:100px;background:rgba(255,255,255,.05);border-radius:50%}
.link-card *{position:relative;z-index:1}
.link-card h6{font-weight:700;font-size:1rem;margin-bottom:4px}
.link-card p{font-size:.82rem;opacity:.85;margin-bottom:16px}
.link-input-wrap{display:flex;gap:8px;background:rgba(255,255,255,.15);border-radius:12px;padding:4px;backdrop-filter:blur(4px)}
.link-input-wrap input{flex:1;background:none;border:none;color:#fff;font-size:.82rem;padding:8px 12px;outline:none;min-width:0}
.link-input-wrap input::placeholder{color:rgba(255,255,255,.5)}
.link-input-wrap .btn{border:none;background:rgba(255,255,255,.2);color:#fff;font-size:.8rem;padding:6px 14px;border-radius:8px;white-space:nowrap}
.link-input-wrap .btn:hover{background:rgba(255,255,255,.3)}
.link-actions{display:flex;gap:8px;margin-top:14px;flex-wrap:wrap}
.link-actions .btn{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2);color:#fff;font-size:.8rem;padding:7px 16px;border-radius:10px;backdrop-filter:blur(4px)}
.link-actions .btn:hover{background:rgba(255,255,255,.25)}
.copy-toast{background:rgba(255,255,255,.2);color:#fff;border-radius:8px;padding:6px 12px;font-size:.78rem;display:none;margin-top:10px;backdrop-filter:blur(4px)}
.copy-toast.show{display:inline-flex;align-items:center;gap:6px;animation:toastPop .3s ease}
@keyframes toastPop{from{opacity:0;transform:scale(.9)}to{opacity:1;transform:scale(1)}}

/* ═══ QR Section ═══ */
.qr-section{display:flex;gap:24px;margin-top:24px}
@media(max-width:767px){.qr-section{flex-direction:column}}
.qr-display{flex-shrink:0;text-align:center}
.qr-frame{background:#fff;border-radius:20px;padding:20px;display:inline-block;box-shadow:0 4px 20px rgba(0,0,0,.06);border:1px solid #f0f0f0;position:relative}
.qr-frame::after{content:'اسکن کنید';position:absolute;bottom:-10px;left:50%;transform:translateX(-50%);background:#6366f1;color:#fff;font-size:.65rem;padding:3px 12px;border-radius:20px;white-space:nowrap;font-weight:600}
.qr-options{flex:1}
.qr-option-card{background:#fff;border-radius:14px;padding:20px;border:1px solid #eee;height:100%;display:flex;flex-direction:column}
.color-row{display:flex;align-items:center;gap:12px;margin-bottom:20px}
.color-preview{width:40px;height:40px;border-radius:10px;border:2px solid #e5e7eb;cursor:pointer;transition:transform .15s}
.color-preview:hover{transform:scale(1.1)}
.color-presets{display:flex;gap:6px;flex-wrap:wrap}
.color-dot{width:28px;height:28px;border-radius:8px;cursor:pointer;border:2px solid transparent;transition:all .15s}
.color-dot:hover{transform:scale(1.15)}
.color-dot.active{border-color:#6366f1;box-shadow:0 0 0 2px rgba(99,102,241,.3)}
.download-btn{margin-top:auto;padding:12px;border-radius:12px;font-weight:600;font-size:.9rem;display:flex;align-items:center;justify-content:center;gap:8px;transition:all .2s}
.download-btn:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(99,102,241,.3)}

/* ═══ Download Modal ═══ */
.dl-modal-bg{position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:2000;display:none;align-items:center;justify-content:center;backdrop-filter:blur(3px)}
.dl-modal-bg.show{display:flex}
.dl-modal{background:#fff;border-radius:20px;padding:28px;width:90%;max-width:400px;animation:modalPop .25s ease;box-shadow:0 20px 60px rgba(0,0,0,.15)}
@keyframes modalPop{from{opacity:0;transform:scale(.9) translateY(20px)}to{opacity:1;transform:scale(1) translateY(0)}}
.dl-modal h5{font-weight:700;font-size:1.05rem;margin-bottom:4px}
.dl-modal p{color:#64748b;font-size:.82rem;margin-bottom:18px}
.size-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:16px}
.size-option{border:2px solid #e5e7eb;border-radius:12px;padding:12px;text-align:center;cursor:pointer;transition:all .2s}
.size-option:hover{border-color:#a5b4fc;background:#f5f3ff}
.size-option.selected{border-color:#6366f1;background:#ede9fe;box-shadow:0 0 0 3px rgba(99,102,241,.15)}
.size-option .size-num{font-size:1.1rem;font-weight:700;color:#1e293b}
.size-option .size-label{font-size:.7rem;color:#64748b;margin-top:2px}
.size-option .size-use{font-size:.62rem;color:#94a3b8;margin-top:1px}
.custom-size-row{display:flex;gap:8px;align-items:center;margin-bottom:18px}
.custom-size-row input{flex:1;border:2px solid #e5e7eb;border-radius:10px;padding:10px 12px;font-size:.9rem;text-align:center;outline:none;transition:border-color .2s}
.custom-size-row input:focus{border-color:#6366f1}
.custom-size-row span{color:#94a3b8;font-size:.8rem;white-space:nowrap}

/* ═══ Theme Tab ═══ */
.theme-grid{display:grid;grid-template-columns:1fr;gap:16px}
@media(min-width:768px){.theme-grid{grid-template-columns:repeat(2,1fr)}}
.theme-card{border:2px solid #e5e7eb;border-radius:16px;overflow:hidden;cursor:pointer;transition:all .25s;background:#fff}
.theme-card:hover{border-color:#a5b4fc;box-shadow:0 8px 24px rgba(99,102,241,.08);transform:translateY(-2px)}
.theme-card.active{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.12)}
.theme-card.coming{opacity:.6;cursor:default;pointer-events:none}
.theme-preview{height:170px;overflow:hidden;position:relative;background:#f8fafc}
.theme-badge{position:absolute;top:10px;right:10px;z-index:2}
.theme-body{padding:14px 16px}
.theme-body h6{font-weight:700;font-size:.92rem;margin-bottom:3px;display:flex;align-items:center;gap:8px}
.theme-body p{color:#64748b;font-size:.78rem;margin-bottom:10px;line-height:1.5}
.theme-actions{display:flex;gap:8px}

/* Mini theme preview */
.tm{width:100%;height:100%;padding:12px;overflow:hidden}
.tm-starter{background:linear-gradient(180deg,#0f172a,#1e293b)}
.tm-starter .tm-hdr{text-align:center;margin-bottom:10px}
.tm-starter .tm-logo{width:30px;height:30px;border-radius:8px;background:linear-gradient(135deg,#6366f1,#818cf8);margin:0 auto 5px}
.tm-starter .tm-ttl{height:6px;width:45%;background:rgba(248,250,252,.7);border-radius:3px;margin:0 auto}
.tm-starter .tm-nav{display:flex;gap:4px;justify-content:center;margin-bottom:10px}
.tm-starter .tm-pill{height:5px;width:26px;background:#334155;border-radius:3px}
.tm-starter .tm-pill.on{background:#6366f1}
.tm-starter .tm-row{display:flex;justify-content:space-between;background:#1e293b;border-radius:7px;padding:6px 8px;margin-bottom:5px;align-items:center}
.tm-starter .tm-lines{flex:1}
.tm-starter .tm-l{height:3px;background:#334155;border-radius:2px;margin-bottom:3px}
.tm-starter .tm-sq{width:24px;height:24px;border-radius:5px;background:#334155;flex-shrink:0;margin-right:8px}

/* Mobile preview */
.phone-wrap{display:flex;justify-content:center;margin-top:20px}
.phone-frame{width:320px;height:580px;background:#111827;border-radius:40px;padding:12px;position:relative;box-shadow:0 20px 60px rgba(0,0,0,.12)}
.phone-notch{width:110px;height:24px;background:#111827;border-radius:0 0 16px 16px;position:absolute;top:0;left:50%;transform:translateX(-50%);z-index:2}
.phone-screen{width:100%;height:100%;border:none;border-radius:28px;background:#fff}
.phone-bar{position:absolute;bottom:8px;left:50%;transform:translateX(-50%);width:120px;height:4px;background:#555;border-radius:4px}
</style>

<!-- ═══ Tabs ═══ -->
<div class="menu-tabs">
    <button class="menu-tab active" onclick="switchTab('link')" id="tabLink">
        <i class="bi bi-qr-code"></i>لینک و QR Code
    </button>
    <button class="menu-tab" onclick="switchTab('theme')" id="tabTheme">
        <i class="bi bi-palette"></i>قالب و پیش‌نمایش
    </button>
</div>

<!-- ═══════════════════════════════════════
     تب ۱: لینک و QR Code
═══════════════════════════════════════ -->
<div class="tab-panel active" id="panelLink">

    <!-- لینک منو -->
    <div class="link-card">
        <h6><i class="bi bi-link-45deg me-1"></i>لینک منوی دیجیتال</h6>
        <p>این لینک را با مشتریان خود به اشتراک بگذارید</p>
        <div class="link-input-wrap">
            <input type="text" id="menuUrlInput" value="<?= e($menuUrl) ?>" readonly dir="ltr">
            <button class="btn" onclick="copyLink()"><i class="bi bi-clipboard me-1"></i>کپی</button>
        </div>
        <div class="link-actions">
            <a href="<?= e($menuUrl) ?>" target="_blank" class="btn">
                <i class="bi bi-box-arrow-up-right me-1"></i>مشاهده منو
            </a>
            <button class="btn" onclick="shareMenu()">
                <i class="bi bi-share me-1"></i>اشتراک‌گذاری
            </button>
        </div>
        <div class="copy-toast" id="copyToast"><i class="bi bi-check-circle"></i>لینک کپی شد!</div>
    </div>

    <!-- QR Code -->
    <div class="qr-section">
        <div class="qr-display">
            <div class="qr-frame">
                <div id="qrcode" style="width:200px;height:200px;display:flex;align-items:center;justify-content:center">
                    <div class="spinner-border spinner-border-sm text-muted"></div>
                </div>
            </div>
        </div>
        <div class="qr-options">
            <div class="qr-option-card">
                <label class="form-label small fw-bold mb-2"><i class="bi bi-palette me-1"></i>رنگ QR Code</label>
                <div class="color-row">
                    <input type="color" id="qrColor" value="#0f172a" class="color-preview" onchange="onColorChange(this.value)">
                    <div class="color-presets">
                        <div class="color-dot active" style="background:#0f172a" onclick="setQRColor('#0f172a',this)" title="مشکی"></div>
                        <div class="color-dot" style="background:#6366f1" onclick="setQRColor('#6366f1',this)" title="بنفش"></div>
                        <div class="color-dot" style="background:#059669" onclick="setQRColor('#059669',this)" title="سبز"></div>
                        <div class="color-dot" style="background:#dc2626" onclick="setQRColor('#dc2626',this)" title="قرمز"></div>
                        <div class="color-dot" style="background:#d97706" onclick="setQRColor('#d97706',this)" title="نارنجی"></div>
                        <div class="color-dot" style="background:#0284c7" onclick="setQRColor('#0284c7',this)" title="آبی"></div>
                    </div>
                </div>

                <div class="small text-muted mb-3" style="line-height:1.6">
                    <i class="bi bi-info-circle me-1 text-primary"></i>
                    QR Code را دانلود و روی میزها، بسته‌بندی یا شبکه‌های اجتماعی استفاده کنید.
                </div>

                <button class="btn btn-primary download-btn w-100" onclick="openDownloadModal()">
                    <i class="bi bi-download"></i>دانلود QR Code
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════
     تب ۲: قالب و پیش‌نمایش
═══════════════════════════════════════ -->
<div class="tab-panel" id="panelTheme">
    <div class="row g-4">
        <div class="col-lg-7">
            <h6 class="fw-bold mb-3"><i class="bi bi-palette me-2"></i>انتخاب قالب</h6>
            <div class="theme-grid">
                <?php foreach ($themes as $themeKey => $theme): ?>
                <div class="theme-card <?= $themeKey === $currentTheme ? 'active' : '' ?>" data-theme="<?= $themeKey ?>">
                    <div class="theme-preview">
                        <div class="tm tm-<?= $themeKey ?>">
                            <div class="tm-hdr"><div class="tm-logo"></div><div class="tm-ttl"></div></div>
                            <div class="tm-nav"><div class="tm-pill on"></div><div class="tm-pill"></div><div class="tm-pill"></div></div>
                            <div class="tm-row"><div class="tm-lines"><div class="tm-l" style="width:70%"></div><div class="tm-l" style="width:45%"></div></div><div class="tm-sq"></div></div>
                            <div class="tm-row"><div class="tm-lines"><div class="tm-l" style="width:55%"></div><div class="tm-l" style="width:35%"></div></div><div class="tm-sq"></div></div>
                            <div class="tm-row"><div class="tm-lines"><div class="tm-l" style="width:80%"></div><div class="tm-l" style="width:50%"></div></div><div class="tm-sq"></div></div>
                        </div>
                        <?php if ($themeKey === $currentTheme): ?>
                        <div class="theme-badge"><span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>فعال</span></div>
                        <?php endif; ?>
                    </div>
                    <div class="theme-body">
                        <h6>
                            <i class="bi <?= $theme['icon'] ?> text-primary"></i>
                            <?= e($theme['name']) ?>
                        </h6>
                        <p><?= e($theme['description']) ?></p>
                        <div class="theme-actions">
                            <button class="btn btn-sm btn-outline-secondary" onclick="event.stopPropagation();previewTheme('<?= $themeKey ?>')">
                                <i class="bi bi-eye me-1"></i>پیش‌نمایش
                            </button>
                            <?php if ($themeKey !== $currentTheme): ?>
                            <button class="btn btn-sm btn-primary" onclick="event.stopPropagation();activateTheme('<?= $themeKey ?>')">
                                <i class="bi bi-check-lg me-1"></i>فعال‌سازی
                            </button>
                            <?php else: ?>
                            <span class="btn btn-sm btn-success pe-none"><i class="bi bi-check-circle me-1"></i>فعال است</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- قالب‌های آینده -->
                <div class="theme-card coming">
                    <div class="theme-preview" style="background:#f1f5f9;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:8px;color:#94a3b8">
                        <i class="bi bi-palette2" style="font-size:2.5rem;opacity:.4"></i>
                        <span class="small fw-bold" style="opacity:.5">کلاسیک</span>
                    </div>
                    <div class="theme-body">
                        <h6><span class="text-muted">کلاسیک</span><span class="badge bg-warning text-dark" style="font-size:.6rem">به‌زودی</span></h6>
                        <p>قالب روشن و ساده با خوانایی بالا</p>
                    </div>
                </div>
                <div class="theme-card coming">
                    <div class="theme-preview" style="background:#fef3c7;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:8px;color:#92400e">
                        <i class="bi bi-brightness-high" style="font-size:2.5rem;opacity:.4"></i>
                        <span class="small fw-bold" style="opacity:.5">مینیمال</span>
                    </div>
                    <div class="theme-body">
                        <h6><span class="text-muted">مینیمال</span><span class="badge bg-warning text-dark" style="font-size:.6rem">به‌زودی</span></h6>
                        <p>طراحی مینیمال با فوکوس روی محتوا</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- پیش‌نمایش موبایل -->
        <div class="col-lg-5">
            <h6 class="fw-bold mb-3"><i class="bi bi-phone me-2"></i>پیش‌نمایش</h6>
            <div class="phone-wrap">
                <div class="phone-frame">
                    <div class="phone-notch"></div>
                    <iframe id="previewFrame" src="<?= e($menuUrl) ?>" class="phone-screen"></iframe>
                    <div class="phone-bar"></div>
                </div>
            </div>
            <div class="text-center mt-3">
                <a href="<?= e($menuUrl) ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i>باز کردن در مرورگر
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ═══ مودال دانلود QR ═══ -->
<div class="dl-modal-bg" id="dlModal" onclick="if(event.target===this)closeDlModal()">
    <div class="dl-modal">
        <div class="d-flex justify-content-between align-items-start mb-1">
            <div>
                <h5><i class="bi bi-download me-2 text-primary"></i>دانلود QR Code</h5>
                <p>اندازه تصویر خروجی را انتخاب کنید</p>
            </div>
            <button class="btn btn-sm btn-light" onclick="closeDlModal()" style="border-radius:50%;width:32px;height:32px;padding:0"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="size-grid" style="grid-template-columns:repeat(3,1fr)">
            <div class="size-option" onclick="selectSize(2500,this)">
                <div class="size-num">2500px</div>
                <div class="size-label">بسیار بزرگ</div>
                <div class="size-use">بنر و تابلو</div>
            </div>
            <div class="size-option" onclick="selectSize(1500,this)">
                <div class="size-num">1500px</div>
                <div class="size-label">بزرگ</div>
                <div class="size-use">پوستر و چاپ</div>
            </div>
            <div class="size-option selected" onclick="selectSize(1000,this)">
                <div class="size-num">1000px</div>
                <div class="size-label">متوسط</div>
                <div class="size-use">کارت و منو</div>
            </div>
            <div class="size-option" onclick="selectSize(500,this)">
                <div class="size-num">500px</div>
                <div class="size-label">کوچک</div>
                <div class="size-use">شبکه اجتماعی</div>
            </div>
            <div class="size-option" onclick="selectSize(200,this)">
                <div class="size-num">200px</div>
                <div class="size-label">مینیاتوری</div>
                <div class="size-use">وب و پیام‌رسان</div>
            </div>
        </div>

        <div class="custom-size-row">
            <span>یا اندازه دلخواه:</span>
            <input type="number" id="customSizeInput" min="100" max="5000" placeholder="px" value="1000">
            <span>پیکسل</span>
        </div>

        <button class="btn btn-primary w-100 py-2 fw-bold" style="border-radius:12px;font-size:.92rem" onclick="doDownload()">
            <i class="bi bi-download me-2"></i>دانلود PNG
        </button>
    </div>
</div>

<!-- QRCode.js -->
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>

<script>
(function(){
    const MENU_URL = '<?= e($menuUrl) ?>';
    const SAVE_URL = '<?= url("admin/restaurants/{$rid}/menu/save-theme") ?>';
    const CSRF = '<?= csrf_token() ?>';
    const SLUG = '<?= $slug ?>';
    let qrColor = '#0f172a';
    let selectedDlSize = 1000;

    // ═══ Tabs ═══
    window.switchTab = function(tab) {
        document.querySelectorAll('.menu-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        document.getElementById('tab' + cap(tab)).classList.add('active');
        document.getElementById('panel' + cap(tab)).classList.add('active');
    };
    function cap(s){ return s.charAt(0).toUpperCase() + s.slice(1); }

    // ═══ QR Code ═══
    function generateQR() {
        var el = document.getElementById('qrcode');
        el.innerHTML = '';
        if(typeof QRCode === 'undefined') {
            el.innerHTML = '<div class="text-center text-muted p-3"><i class="bi bi-wifi-off" style="font-size:2rem;opacity:.3"></i><p class="small mt-2">برای ساخت QR Code نیاز به اینترنت است</p></div>';
            return;
        }
        new QRCode(el, {
            text: MENU_URL,
            width: 200,
            height: 200,
            colorDark: qrColor,
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H,
        });
    }

    window.setQRColor = function(color, dot) {
        qrColor = color;
        document.getElementById('qrColor').value = color;
        document.querySelectorAll('.color-dot').forEach(d => d.classList.remove('active'));
        if(dot) dot.classList.add('active');
        generateQR();
    };

    window.onColorChange = function(color) {
        qrColor = color;
        document.querySelectorAll('.color-dot').forEach(d => d.classList.remove('active'));
        generateQR();
    };

    // Init
    if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', generateQR);
    else setTimeout(generateQR, 100);

    // ═══ Copy & Share ═══
    window.copyLink = function() {
        var inp = document.getElementById('menuUrlInput');
        if(navigator.clipboard) navigator.clipboard.writeText(inp.value);
        else { inp.select(); document.execCommand('copy'); }
        var toast = document.getElementById('copyToast');
        toast.classList.add('show');
        setTimeout(function(){ toast.classList.remove('show'); }, 2500);
    };

    window.shareMenu = function() {
        if(navigator.share) {
            navigator.share({ title:'<?= addslashes($restaurant->name) ?>', text:'منوی دیجیتال <?= addslashes($restaurant->name) ?>', url:MENU_URL });
        } else { copyLink(); }
    };

    // ═══ Download Modal ═══
    window.openDownloadModal = function() {
        document.getElementById('dlModal').classList.add('show');
        document.body.style.overflow = 'hidden';
    };
    window.closeDlModal = function() {
        document.getElementById('dlModal').classList.remove('show');
        document.body.style.overflow = '';
    };

    window.selectSize = function(size, el) {
        selectedDlSize = size;
        document.getElementById('customSizeInput').value = size;
        document.querySelectorAll('.size-option').forEach(s => s.classList.remove('selected'));
        if(el) el.classList.add('selected');
    };

    document.getElementById('customSizeInput')?.addEventListener('input', function(){
        selectedDlSize = parseInt(this.value) || 1000;
        document.querySelectorAll('.size-option').forEach(s => s.classList.remove('selected'));
        // highlight matching preset
        document.querySelectorAll('.size-option').forEach(s => {
            var num = parseInt(s.querySelector('.size-num')?.textContent);
            if(num === selectedDlSize) s.classList.add('selected');
        });
    });

    window.doDownload = function() {
        var size = parseInt(document.getElementById('customSizeInput').value) || 1000;
        size = Math.max(100, Math.min(5000, size));

        // Generate high-res QR in memory
        var tmp = document.createElement('div');
        tmp.style.cssText = 'position:fixed;left:-9999px;top:-9999px';
        document.body.appendChild(tmp);

        new QRCode(tmp, {
            text: MENU_URL,
            width: size,
            height: size,
            colorDark: qrColor,
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H,
        });

        setTimeout(function(){
            var canvas = tmp.querySelector('canvas');
            if(canvas) {
                var a = document.createElement('a');
                a.href = canvas.toDataURL('image/png');
                a.download = 'qrcode-' + SLUG + '-' + size + 'px.png';
                a.click();
            } else {
                var img = tmp.querySelector('img');
                if(img) { var a = document.createElement('a'); a.href = img.src; a.download = 'qrcode-' + SLUG + '.png'; a.click(); }
            }
            tmp.remove();
            closeDlModal();
        }, 500);
    };

    // ═══ Theme ═══
    window.previewTheme = function(theme) {
        var frame = document.getElementById('previewFrame');
        if(frame) {
            var sep = MENU_URL.includes('?') ? '&' : '?';
            frame.src = MENU_URL + sep + 'theme=' + theme;
        }
    };

    window.activateTheme = async function(theme) {
        try {
            var res = await fetch(SAVE_URL, {
                method: 'POST',
                headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN':CSRF, 'X-Requested-With':'XMLHttpRequest' },
                body: JSON.stringify({ theme:theme, csrf_token:CSRF }),
            });
            var json = await res.json();
            if(json.success) location.reload();
            else alert(json.message || 'خطا');
        } catch(e) { alert('خطا در ارتباط'); }
    };

})();
</script>