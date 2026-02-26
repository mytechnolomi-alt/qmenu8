<?php
/** @var object $restaurant */
/** @var array $categories */
/** @var array $tags */
/** @var array $allergens */
/** @var array $ingredients */
$rid = $restaurant->id;
$currency = $restaurant->currency ?? 'تومان';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-plus-circle me-2"></i>افزودن آیتم جدید</h5>
    <a href="<?= url("admin/restaurants/{$rid}/menu-items") ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-right me-1"></i>بازگشت</a>
</div>

<form method="POST" action="<?= url("admin/restaurants/{$rid}/menu-items") ?>" enctype="multipart/form-data" id="itemForm">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <!-- اطلاعات پایه -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold"><i class="bi bi-info-circle me-1"></i>اطلاعات پایه</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">نام آیتم <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">نامک (slug)</label><input type="text" name="slug" class="form-control" dir="ltr"></div>
                        <div class="col-12">
                            <label class="form-label">دسته‌بندی‌ها <span class="text-danger">*</span></label>
                            <div class="border rounded p-2" style="max-height:150px;overflow-y:auto">
                                <?php foreach ($categories as $cat): ?>
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="categories[]" value="<?= $cat->id ?>" id="cat_<?= $cat->id ?>"><label class="form-check-label small" for="cat_<?= $cat->id ?>"><?= e($cat->name) ?></label></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-3"><label class="form-label">کالری</label><input type="number" name="calories" class="form-control" min="0"></div>
                        <div class="col-md-3"><label class="form-label">زمان آماده‌سازی (دقیقه)</label><input type="number" name="prep_time" class="form-control" min="0"></div>
                        <div class="col-12"><label class="form-label">توضیحات</label><textarea name="description" class="form-control" rows="3"></textarea></div>
                    </div>
                </div>
            </div>

            <!-- نوع محصول و قیمت‌گذاری -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold"><i class="bi bi-box me-1"></i>نوع محصول و قیمت‌گذاری</div>
                <div class="card-body">
                    <div class="btn-group w-100 mb-3" role="group">
                        <input type="radio" class="btn-check" name="product_type" value="simple" id="typeSimple" checked>
                        <label class="btn btn-outline-primary" for="typeSimple"><i class="bi bi-box me-1"></i>ساده</label>
                        <input type="radio" class="btn-check" name="product_type" value="variable" id="typeVariable">
                        <label class="btn btn-outline-primary" for="typeVariable"><i class="bi bi-diagram-3 me-1"></i>متغیر</label>
                    </div>

                    <div id="simplePriceSection">
                        <div class="row g-3">
                            <div class="col-md-5"><label class="form-label">قیمت (<?= $currency ?>) <span class="text-danger">*</span></label><input type="number" name="price" class="form-control" min="0" id="simplePrice"></div>
                            <div class="col-md-3"><label class="form-label">نوع تخفیف</label><select name="discount_type" class="form-select" id="discountType"><option value="percent">درصدی (%)</option><option value="amount">مبلغی (<?= $currency ?>)</option></select></div>
                            <div class="col-md-4"><label class="form-label">مقدار تخفیف</label><div class="input-group"><input type="number" name="discount_value" class="form-control" min="0" value="0" id="discountValue"><span class="input-group-text" id="discountUnit">%</span></div></div>
                        </div>
                        <div class="mt-2" id="simpleFinalPrice"></div>
                    </div>

                    <div id="variableSection" style="display:none">
                        <div class="mb-4">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h6 class="fw-bold mb-0"><i class="bi bi-tags me-1"></i>ویژگی‌ها</h6>
                                <button type="button" class="btn btn-sm btn-outline-success" id="addAttributeBtn"><i class="bi bi-plus me-1"></i>ویژگی جدید</button>
                            </div>
                            <div id="attributesContainer"></div>
                        </div>

                        <button type="button" class="btn btn-primary w-100 mb-4" id="generateVariationsBtn"><i class="bi bi-grid-3x3-gap me-1"></i>تولید تنوع‌ها</button>

                        <div id="variationsSection" style="display:none">
                            <h6 class="fw-bold mb-2"><i class="bi bi-table me-1"></i>تنوع‌ها</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle">
                                    <thead class="table-light"><tr>
                                        <th>ترکیب</th><th style="width:120px">قیمت</th><th style="width:100px">نوع تخفیف</th>
                                        <th style="width:90px">مقدار</th><th style="width:80px">موجودی</th>
                                        <th style="width:160px">رسانه</th>
                                        <th style="width:50px">فعال</th>
                                    </tr></thead>
                                    <tbody id="variationsBody"></tbody>
                                </table>
                            </div>
                            <!-- ═══ راهنمای رسانه تنوع‌ها ═══ -->
                            <div class="alert alert-light border py-2 mt-2 small">
                                <i class="bi bi-info-circle text-primary me-1"></i>
                                <strong>رسانه تنوع‌ها:</strong>
                                هر تنوع می‌تواند <strong>تصویر کاور</strong>، <strong>گالری عکس</strong> و <strong>ویدئو</strong> اختصاصی داشته باشد.
                                اگر خالی بگذارید، از رسانه‌های اصلی آیتم (ستون کناری) استفاده می‌شود.
                                <strong>تصویر آرشیو</strong> مشترک بین همه تنوع‌هاست و تغییر نمی‌کند.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- افزودنی‌ها -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex align-items-center justify-content-between">
                    <span class="fw-bold"><i class="bi bi-plus-circle me-1"></i>افزودنی‌ها (Extras)</span>
                    <button type="button" class="btn btn-sm btn-outline-success" id="addExtraBtn"><i class="bi bi-plus"></i></button>
                </div>
                <div class="card-body" id="extrasContainer"><p class="text-muted small mb-0" id="noExtrasMsg">هنوز افزودنی اضافه نشده</p></div>
            </div>
        </div>

        <!-- ستون کناری -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-bold py-2"><i class="bi bi-image me-1"></i>تصویر کاور</div>
                <div class="card-body text-center p-2">
                    <div id="preview_cover_image_id" class="mb-2" style="min-height:80px;background:#f8f9fa;border-radius:8px;display:flex;align-items:center;justify-content:center"><i class="bi bi-image display-6 text-muted opacity-25"></i></div>
                    <input type="hidden" name="cover_image_id" value="">
                    <button type="button" class="btn btn-sm btn-outline-primary w-100" data-media-picker="cover_image_id" data-media-type="image"><i class="bi bi-images me-1"></i>انتخاب از رسانه</button>
                    <button type="button" class="btn btn-sm btn-outline-danger w-100 mt-1" id="remove_cover_image_id" style="display:none" onclick="removeMediaSelection('cover_image_id')"><i class="bi bi-x me-1"></i>حذف</button>
                </div>
            </div>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-bold py-2"><i class="bi bi-grid me-1"></i>تصویر آرشیو</div>
                <div class="card-body text-center p-2">
                    <div id="preview_archive_image_id" class="mb-2" style="min-height:60px;background:#f8f9fa;border-radius:8px;display:flex;align-items:center;justify-content:center"><i class="bi bi-grid display-6 text-muted opacity-25"></i></div>
                    <input type="hidden" name="archive_image_id" value="">
                    <button type="button" class="btn btn-sm btn-outline-primary w-100" data-media-picker="archive_image_id" data-media-type="image"><i class="bi bi-images me-1"></i>انتخاب از رسانه</button>
                    <button type="button" class="btn btn-sm btn-outline-danger w-100 mt-1" id="remove_archive_image_id" style="display:none" onclick="removeMediaSelection('archive_image_id')"><i class="bi bi-x me-1"></i>حذف</button>
                    <small class="text-muted d-block mt-1">تصویر بندانگشتی لیست — مشترک بین همه تنوع‌ها</small>
                </div>
            </div>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-bold py-2 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-collection me-1"></i>گالری</span>
                    <button type="button" class="btn btn-sm btn-outline-success" id="addGalleryBtn"><i class="bi bi-plus"></i></button>
                </div>
                <div class="card-body p-2" id="galleryContainer"><p class="text-muted small mb-0 text-center" id="noGalleryMsg">بدون تصویر</p></div>
            </div>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-bold py-2"><i class="bi bi-camera-video me-1"></i>ویدئو</div>
                <div class="card-body text-center p-2">
                    <div id="preview_video_id" class="mb-2" style="min-height:60px;background:#f8f9fa;border-radius:8px;display:flex;align-items:center;justify-content:center"><i class="bi bi-camera-video display-6 text-muted opacity-25"></i></div>
                    <input type="hidden" name="video_id" value="">
                    <button type="button" class="btn btn-sm btn-outline-primary w-100" data-media-picker="video_id" data-media-type="video"><i class="bi bi-images me-1"></i>انتخاب از رسانه</button>
                    <button type="button" class="btn btn-sm btn-outline-danger w-100 mt-1" id="remove_video_id" style="display:none" onclick="removeMediaSelection('video_id')"><i class="bi bi-x me-1"></i>حذف</button>
                </div>
            </div>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold"><i class="bi bi-gear me-1"></i>تنظیمات</div>
                <div class="card-body">
                    <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" id="isActive" checked><label class="form-check-label" for="isActive">فعال</label></div>
                    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="is_featured" id="isFeatured"><label class="form-check-label" for="isFeatured">آیتم ویژه</label></div>
                    <label class="form-label small">نشان‌ها</label>
                    <?php foreach (['new'=>'جدید','popular'=>'پرطرفدار','spicy'=>'تند','vegetarian'=>'گیاهی','chef'=>'پیشنهاد سرآشپز'] as $bk=>$bv): ?>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="badges[]" value="<?= $bk ?>" id="badge_<?= $bk ?>"><label class="form-check-label small" for="badge_<?= $bk ?>"><?= $bv ?></label></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if (!empty($tags)): ?><div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white fw-bold"><i class="bi bi-bookmark me-1"></i>تگ‌ها</div><div class="card-body"><?php foreach ($tags as $tag): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="tags[]" value="<?= $tag->id ?>" id="tag_<?= $tag->id ?>"><label class="form-check-label small" for="tag_<?= $tag->id ?>"><?= e($tag->name) ?></label></div><?php endforeach; ?></div></div><?php endif; ?>
            <?php if (!empty($allergens)): ?><div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white fw-bold"><i class="bi bi-exclamation-triangle me-1"></i>حساسیت‌زاها</div><div class="card-body"><?php foreach ($allergens as $a): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="allergens[]" value="<?= $a->id ?>" id="allergen_<?= $a->id ?>"><label class="form-check-label small" for="allergen_<?= $a->id ?>"><?= e($a->name) ?></label></div><?php endforeach; ?></div></div><?php endif; ?>
            <?php if (!empty($ingredients)): ?><div class="card border-0 shadow-sm mb-4"><div class="card-header bg-white fw-bold"><i class="bi bi-egg me-1"></i>مواد تشکیل‌دهنده</div><div class="card-body" style="max-height:250px;overflow-y:auto"><?php foreach ($ingredients as $ing): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="ingredients[]" value="<?= $ing->id ?>" id="ingredient_<?= $ing->id ?>"><label class="form-check-label small" for="ingredient_<?= $ing->id ?>"><?= e($ing->name) ?></label></div><?php endforeach; ?></div></div><?php endif; ?>
        </div>
    </div>
    <div class="text-center mt-2 mb-5"><button type="submit" class="btn btn-primary px-5 py-2"><i class="bi bi-check-lg me-1"></i>ذخیره آیتم</button></div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var currency = '<?= $currency ?>';

    document.querySelectorAll('[name="product_type"]').forEach(function(r) {
        r.addEventListener('change', function() {
            var v = this.value === 'variable';
            document.getElementById('simplePriceSection').style.display = v ? 'none' : '';
            document.getElementById('variableSection').style.display = v ? '' : 'none';
        });
    });

    document.getElementById('discountType').addEventListener('change', function() {
        document.getElementById('discountUnit').textContent = this.value === 'percent' ? '%' : currency;
    });

    ['simplePrice','discountValue','discountType'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) { el.addEventListener('input', calcFinal); el.addEventListener('change', calcFinal); }
    });

    function calcFinal() {
        var p = parseInt(document.getElementById('simplePrice')?.value || 0);
        var dv = parseInt(document.getElementById('discountValue')?.value || 0);
        var dt = document.getElementById('discountType')?.value || 'percent';
        var el = document.getElementById('simpleFinalPrice');
        if (dv > 0 && p > 0) {
            var f = dt === 'percent' ? Math.round(p * (100 - Math.min(dv,100)) / 100) : Math.max(0, p - dv);
            el.innerHTML = '<div class="alert alert-success py-2 mb-0 small"><i class="bi bi-tag me-1"></i>قیمت اصلی: <s>'+p.toLocaleString()+'</s> '+currency+' → <strong>'+f.toLocaleString()+' '+currency+'</strong> ('+(p-f).toLocaleString()+' '+currency+' تخفیف)</div>';
        } else el.innerHTML = '';
    }

    // ═══ ویژگی‌ها ═══
    var attrIndex = 0;
    document.getElementById('addAttributeBtn').addEventListener('click', function() { addAttribute(); });

    function addAttribute(name, options) {
        name = name || ''; options = options || [];
        var idx = attrIndex++;
        var div = document.createElement('div'); div.className = 'card bg-light mb-2'; div.id = 'attr_'+idx;
        div.innerHTML = '<div class="card-body py-2 px-3"><div class="d-flex align-items-center gap-2 mb-2"><input type="text" name="attributes['+idx+'][name]" class="form-control form-control-sm" placeholder="نام ویژگی" value="'+esc(name)+'" required><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest(\'.card\').remove()"><i class="bi bi-trash"></i></button></div><div class="options-container" id="opts_'+idx+'"></div><button type="button" class="btn btn-sm btn-link text-success p-0 mt-1" onclick="addOption('+idx+')"><i class="bi bi-plus me-1"></i>افزودن مقدار</button></div>';
        document.getElementById('attributesContainer').appendChild(div);
        if (options.length) options.forEach(function(o) { addOption(idx, o); }); else addOption(idx);
    }

    window.addOption = function(ai, val) {
        val = val || '';
        var c = document.getElementById('opts_'+ai); var oi = c.children.length;
        var d = document.createElement('div'); d.className = 'd-flex align-items-center gap-2 mb-1';
        d.innerHTML = '<span class="text-muted small" style="width:20px">'+(oi+1)+'.</span><input type="text" name="attributes['+ai+'][options]['+oi+'][value]" class="form-control form-control-sm" placeholder="مقدار" value="'+esc(val)+'"><button type="button" class="btn btn-sm btn-outline-secondary" onclick="this.parentElement.remove()"><i class="bi bi-x"></i></button>';
        c.appendChild(d);
    };

    // ═══ تولید تنوع‌ها ═══
    document.getElementById('generateVariationsBtn').addEventListener('click', function() {
        var attrs = [];
        document.querySelectorAll('#attributesContainer .card').forEach(function(card, ai) {
            var name = card.querySelector('input[type="text"]')?.value?.trim(); if (!name) return;
            var opts = [];
            card.querySelectorAll('.options-container input[type="text"]').forEach(function(inp, oi) {
                if (inp.value.trim()) opts.push({index:oi, value:inp.value.trim()});
            });
            if (opts.length) attrs.push({index:ai, name:name, options:opts});
        });
        if (!attrs.length) { alert('حداقل یک ویژگی اضافه کنید'); return; }

        var combos = cartesian(attrs.map(function(a) {
            return a.options.map(function(o) { return {ai:a.index, an:a.name, oi:o.index, ov:o.value}; });
        }));

        var tbody = document.getElementById('variationsBody'); tbody.innerHTML = '';
        combos.forEach(function(combo, vi) {
            var label = combo.map(function(c){return c.ov;}).join(' / ');
            var keys = combo.map(function(c){return c.an+':'+c.ov;}).join(',');
            var tr = document.createElement('tr');
            tr.innerHTML =
                '<td><strong class="small">'+esc(label)+'</strong><input type="hidden" name="variations['+vi+'][option_keys]" value="'+esc(keys)+'"></td>' +
                '<td><input type="number" name="variations['+vi+'][price]" class="form-control form-control-sm" min="0" required></td>' +
                '<td><select name="variations['+vi+'][discount_type]" class="form-select form-select-sm"><option value="percent">%</option><option value="amount">'+currency+'</option></select></td>' +
                '<td><input type="number" name="variations['+vi+'][discount_value]" class="form-control form-control-sm" min="0" value="0"></td>' +
                '<td><input type="number" name="variations['+vi+'][stock]" class="form-control form-control-sm" min="0" placeholder="∞"></td>' +
                buildVarMediaCell(vi) +
                '<td class="text-center"><input type="checkbox" name="variations['+vi+'][is_active]" value="1" checked class="form-check-input"></td>';
            tbody.appendChild(tr);
        });
        document.getElementById('variationsSection').style.display = '';
    });

    function cartesian(a) { return a.reduce(function(acc,cur) { var r=[]; acc.forEach(function(x) { cur.forEach(function(y) { r.push(x.concat([y])); }); }); return r; }, [[]]); }

    // ═══ افزودنی‌ها ═══
    var ei = 0;
    document.getElementById('addExtraBtn').addEventListener('click', function() { addExtra(); });
    function addExtra(n, p) {
        n = n || ''; p = p || '';
        document.getElementById('noExtrasMsg').style.display = 'none';
        var c = document.getElementById('extrasContainer'); var idx = ei++;
        var d = document.createElement('div'); d.className = 'd-flex align-items-center gap-2 mb-2';
        d.innerHTML = '<input type="text" name="extras['+idx+'][name]" class="form-control form-control-sm" placeholder="نام" value="'+esc(n)+'"><input type="number" name="extras['+idx+'][price]" class="form-control form-control-sm" style="max-width:120px" placeholder="قیمت" min="0" value="'+p+'"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.parentElement.remove()"><i class="bi bi-x"></i></button>';
        c.appendChild(d);
    }

    // ═══ گالری اصلی ═══
    document.getElementById('addGalleryBtn')?.addEventListener('click', function(e) {
        e.preventDefault();
        window._varGalleryTarget = null; // مطمئن شو به گالری اصلی میره
        var fakeBtn = document.createElement('button');
        fakeBtn.setAttribute('data-media-picker', '__gallery__');
        fakeBtn.setAttribute('data-media-type', 'image');
        fakeBtn.setAttribute('data-media-multi', 'true');
        document.body.appendChild(fakeBtn);
        fakeBtn.click();
        fakeBtn.remove();
    });

    function esc(s) { var d = document.createElement('div'); d.textContent = s || ''; return d.innerHTML; }
});
</script>

<?php include BASE_PATH . '/views/admin/partials/media-picker.php'; ?>
<?php include BASE_PATH . '/views/admin/partials/variation-media-js.php'; ?>