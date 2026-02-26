<?php
/**
 * Variation Media JS/CSS — include در create.php و edit.php
 * ═══════════════════════════════════════════════════════
 * CSS + JS برای ستون رسانه در جدول تنوع‌ها
 * هر تنوع: تصویر کاور + گالری + ویدئو
 * بدون نیاز به تغییر media-picker.php
 */
?>
<style>
.var-media-cell{display:flex;flex-direction:column;gap:3px}
.vm-row{display:flex;align-items:center;gap:3px;min-height:28px}
.vm-thumb{width:26px;height:26px;border-radius:4px;background:#f8f9fa;display:flex;align-items:center;justify-content:center;flex-shrink:0;overflow:hidden;border:1px solid #e9ecef}
.vm-thumb img{width:100%;height:100%;object-fit:cover}
.vm-thumb i{font-size:.6rem;color:#ccc}
.vm-btn{padding:1px 5px!important;font-size:.65rem!important;line-height:1.3;white-space:nowrap}
.vm-gallery{display:flex;flex-wrap:wrap;gap:2px}
.vm-gal-item{position:relative;width:26px;height:26px;border-radius:4px;overflow:hidden;border:1px solid #e9ecef;flex-shrink:0}
.vm-gal-item img{width:100%;height:100%;object-fit:cover}
.vm-gal-item .vm-gal-rm{position:absolute;top:-1px;right:-1px;width:13px;height:13px;border-radius:50%;background:#dc3545;color:#fff;border:none;font-size:7px;display:flex;align-items:center;justify-content:center;cursor:pointer;padding:0;line-height:1}
.vm-lbl{font-size:.58rem;color:#6b7280;width:28px;text-align:center;flex-shrink:0}
</style>

<script>
/**
 * ═══ Variation Media Functions ═══
 * buildVarMediaCell(vi, existingData) → HTML string
 * openVarGallery(vi)                 → مودال مدیا در حالت multi-select
 * addVarGalleryItem(vi, id, url)     → افزودن به گالری تنوع
 */

// esc باید سراسری باشد تا buildVarMediaCell بتواند استفاده کند
if (typeof window.esc !== 'function') {
    window.esc = function(s) { var d = document.createElement('div'); d.textContent = s || ''; return d.innerHTML; };
}

// Track which variation gallery is being edited
window._varGalleryTarget = null;

function buildVarMediaCell(vi, ex) {
    ex = ex || {};
    var coverVal = ex.cover_image_id || '';
    var coverShow = coverVal ? '' : 'display:none';
    var coverThumb = ex.cover_image_url ? '<img src="'+esc(ex.cover_image_url)+'">' : '<i class="bi bi-image"></i>';

    var videoVal = ex.video_id || '';
    var videoShow = videoVal ? '' : 'display:none';
    var videoThumb = ex.video_url ? '<i class="bi bi-camera-video-fill text-info" style="font-size:.7rem"></i>' : '<i class="bi bi-camera-video"></i>';

    var h = '<td class="p-1" style="width:160px"><div class="var-media-cell">';

    // ─── کاور ───
    h += '<div class="vm-row">';
    h += '<span class="vm-lbl">کاور</span>';
    h += '<input type="hidden" name="variations['+vi+'][cover_image_id]" value="'+coverVal+'">';
    h += '<div id="preview_variations['+vi+'][cover_image_id]" class="vm-thumb">'+coverThumb+'</div>';
    h += '<button type="button" class="btn btn-outline-primary vm-btn" data-media-picker="variations['+vi+'][cover_image_id]" data-media-type="image" title="تصویر کاور"><i class="bi bi-image"></i></button>';
    h += '<button type="button" class="btn btn-outline-danger vm-btn" id="remove_variations['+vi+'][cover_image_id]" style="'+coverShow+'" onclick="removeMediaSelection(\'variations['+vi+'][cover_image_id]\')"><i class="bi bi-x"></i></button>';
    h += '</div>';

    // ─── گالری ───
    h += '<div class="vm-row">';
    h += '<span class="vm-lbl">گالری</span>';
    h += '<div id="varGallery_'+vi+'" class="vm-gallery">';
    // Pre-fill existing gallery items
    if (ex.gallery && ex.gallery.length) {
        ex.gallery.forEach(function(g) {
            h += '<div class="vm-gal-item">';
            h += '<img src="'+esc(g.file_url)+'">';
            h += '<input type="hidden" name="variations['+vi+'][gallery][]" value="'+g.media_id+'">';
            h += '<button type="button" class="vm-gal-rm" onclick="this.closest(\'.vm-gal-item\').remove()">×</button>';
            h += '</div>';
        });
    }
    h += '</div>';
    h += '<button type="button" class="btn btn-outline-success vm-btn" onclick="openVarGallery('+vi+')" title="گالری تصاویر"><i class="bi bi-collection"></i></button>';
    h += '</div>';

    // ─── ویدئو ───
    h += '<div class="vm-row">';
    h += '<span class="vm-lbl">ویدئو</span>';
    h += '<input type="hidden" name="variations['+vi+'][video_id]" value="'+videoVal+'">';
    h += '<div id="preview_variations['+vi+'][video_id]" class="vm-thumb">'+videoThumb+'</div>';
    h += '<button type="button" class="btn btn-outline-info vm-btn" data-media-picker="variations['+vi+'][video_id]" data-media-type="video" title="ویدئو"><i class="bi bi-camera-video"></i></button>';
    h += '<button type="button" class="btn btn-outline-danger vm-btn" id="remove_variations['+vi+'][video_id]" style="'+videoShow+'" onclick="removeMediaSelection(\'variations['+vi+'][video_id]\')"><i class="bi bi-x"></i></button>';
    h += '</div>';

    h += '</div></td>';
    return h;
}

/**
 * باز کردن مدیا پیکر multi-select برای گالری یک تنوع خاص
 */
function openVarGallery(vi) {
    window._varGalleryTarget = vi;
    var btn = document.createElement('button');
    btn.setAttribute('data-media-picker', '__gallery__');
    btn.setAttribute('data-media-type', 'image');
    btn.setAttribute('data-media-multi', 'true');
    document.body.appendChild(btn);
    btn.click();
    btn.remove();
}

/**
 * افزودن عکس به گالری یک تنوع
 */
function addVarGalleryItem(vi, fileId, fileUrl) {
    var container = document.getElementById('varGallery_' + vi);
    if (!container) return;
    var d = document.createElement('div');
    d.className = 'vm-gal-item';
    d.innerHTML = '<img src="'+fileUrl+'">' +
        '<input type="hidden" name="variations['+vi+'][gallery][]" value="'+fileId+'">' +
        '<button type="button" class="vm-gal-rm" onclick="this.closest(\'.vm-gal-item\').remove()">×</button>';
    container.appendChild(d);
}

// ═══ Override addGalleryItem برای پشتیبانی گالری تنوع‌ها ═══
(function() {
    // ذخیره تابع اصلی اگه قبلاً تعریف شده
    var _origAddGalleryItem = window.addGalleryItem || null;

    window.addGalleryItem = function(fileId, fileUrl) {
        // اگه در حال انتخاب برای گالری تنوع هستیم
        if (window._varGalleryTarget !== null && window._varGalleryTarget !== undefined) {
            addVarGalleryItem(window._varGalleryTarget, fileId, fileUrl);
            return;
        }
        // در غیر اینصورت: گالری اصلی آیتم
        if (_origAddGalleryItem) {
            _origAddGalleryItem(fileId, fileUrl);
            return;
        }
        // fallback: همون منطق پیش‌فرض
        var noMsg = document.getElementById('noGalleryMsg');
        if (noMsg) noMsg.style.display = 'none';
        var c = document.getElementById('galleryContainer');
        if (!c) return;
        var d = document.createElement('div');
        d.className = 'd-inline-block position-relative m-1';
        d.innerHTML = '<img src="'+fileUrl+'" class="rounded" style="width:70px;height:70px;object-fit:cover">' +
            '<input type="hidden" name="gallery[]" value="'+fileId+'">' +
            '<button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 p-0" style="width:18px;height:18px;font-size:.6rem;line-height:1" onclick="this.parentElement.remove()">×</button>';
        c.appendChild(d);
    };

    // ریست هدف بعد از بسته شدن مودال
    var modalEl = document.getElementById('mediaPickerModal');
    if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', function() {
            window._varGalleryTarget = null;
        });
    }
})();
</script>