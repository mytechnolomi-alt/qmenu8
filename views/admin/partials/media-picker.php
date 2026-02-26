<?php
/**
 * مودال انتخاب رسانه — نسخه Multi-Select
 * ═══════════════════════════════════════════
 * استفاده:
 *   تکی:  data-media-picker="cover_image_id" data-media-type="image"
 *   گالری: data-media-picker="__gallery__" data-media-type="image" data-media-multi="true"
 */

$mediaListUrl     = url('admin/media/list');
$mediaUploadUrl   = url('admin/media/upload');
$componentAjaxUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/components/upload/ajax_handler.php';
?>

<!-- مودال انتخاب رسانه -->
<div class="modal fade" id="mediaPickerModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold"><i class="bi bi-images me-1"></i>انتخاب رسانه</h6>
                <span class="badge bg-primary ms-2" id="mpSelectedCount" style="display:none">0 انتخاب</span>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <ul class="nav nav-pills nav-fill mb-3" role="tablist">
                    <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#mpGallery">کتابخانه رسانه</a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#mpUpload">آپلود جدید</a></li>
                </ul>
                <div class="tab-content">
                    <!-- تب گالری -->
                    <div class="tab-pane fade show active" id="mpGallery">
                        <div class="d-flex gap-2 mb-3">
                            <input type="text" class="form-control form-control-sm" id="mpSearch" placeholder="جستجو...">
                            <select class="form-select form-select-sm" style="max-width:120px" id="mpTypeFilter">
                                <option value="">همه</option>
                                <option value="image">تصاویر</option>
                                <option value="video">ویدئو</option>
                            </select>
                        </div>
                        <div id="mpGrid" class="row g-2" style="max-height:400px;overflow-y:auto"></div>
                        <div class="text-center mt-2">
                            <button class="btn btn-sm btn-outline-secondary" id="mpLoadMore" style="display:none">بارگذاری بیشتر</button>
                        </div>
                    </div>
                    <!-- تب آپلود -->
                    <div class="tab-pane fade" id="mpUpload">
                        <div id="mpDropZone" class="border border-2 border-dashed rounded-3 p-5 text-center" style="cursor:pointer">
                            <i class="bi bi-cloud-upload display-5 text-muted"></i>
                            <p class="text-muted mt-2 mb-1">بکشید اینجا یا کلیک کنید</p>
                            <small class="text-muted" id="mpUploadHint">یک فایل انتخاب کنید</small>
                            <input type="file" id="mpFileInput" accept="image/*,video/*" class="d-none">
                        </div>
                        <div id="mpUploadProgress" class="mt-2" style="display:none">
                            <div class="progress"><div class="progress-bar progress-bar-striped progress-bar-animated" id="mpUploadBar" style="width:0%"></div></div>
                            <small class="text-muted" id="mpUploadStatus"></small>
                        </div>
                        <div id="mpUploadedList" class="mt-2" style="display:none">
                            <small class="text-muted fw-bold d-block mb-1">فایل‌های آپلود شده:</small>
                            <div id="mpUploadedItems" class="d-flex flex-wrap gap-2"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">انصراف</button>
                <button type="button" class="btn btn-sm btn-primary" id="mpSelectBtn" disabled>
                    <i class="bi bi-check-lg me-1"></i><span id="mpSelectBtnText">انتخاب</span>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.mp-item{cursor:pointer;position:relative;border-radius:8px;overflow:hidden;border:3px solid transparent;transition:.2s}
.mp-item:hover{border-color:#6366f1aa}
.mp-item.selected{border-color:#6366f1;box-shadow:0 0 0 2px #6366f1}
.mp-item .check{position:absolute;top:4px;right:4px;width:22px;height:22px;border-radius:50%;background:#6366f1;color:#fff;display:none;align-items:center;justify-content:center;font-size:.7rem;z-index:2}
.mp-item.selected .check{display:flex}
.mp-thumb{width:100%;padding-top:100%;position:relative;background:#f3f4f6}
.mp-thumb img,.mp-thumb video,.mp-thumb .mp-icon{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover}
.mp-thumb .mp-icon{display:flex;align-items:center;justify-content:center;background:#1a1a2e;color:#fff;font-size:1.5rem}
.mp-name{font-size:.65rem;padding:2px 4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mp-uploaded-thumb{width:60px;height:60px;border-radius:6px;overflow:hidden;position:relative;border:2px solid #22c55e}
.mp-uploaded-thumb img{width:100%;height:100%;object-fit:cover}
.mp-uploaded-thumb .mp-u-ok{position:absolute;top:2px;right:2px;width:16px;height:16px;border-radius:50%;background:#22c55e;color:#fff;display:flex;align-items:center;justify-content:center;font-size:.5rem}
</style>

<script>
window.MediaPicker = (function(){
    var LIST_URL       = '<?= $mediaListUrl ?>';
    var UPLOAD_URL     = '<?= $mediaUploadUrl ?>';
    var COMPONENT_AJAX = '<?= $componentAjaxUrl ?>';
    var APP_CSRF       = document.querySelector('meta[name="csrf-token"]')?.content || '';
    var USER_ID        = '<?= \Core\Auth::id() ?>';

    var currentField = null, currentType = '';
    var multiSelect  = false;
    var selectedFile  = null;        // تک انتخابی
    var selectedFiles = [];          // چند انتخابی — از گالری
    var uploadedInSession = [];      // چند انتخابی — آپلود شده در این session
    var currentPage = 1, totalPages = 1;
    var modal = null;

    function init() {
        var modalEl = document.getElementById('mediaPickerModal');
        if (!modalEl) return;
        modal = new bootstrap.Modal(modalEl);

        // ═══ باز کردن مودال ═══
        document.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-media-picker]');
            if (!btn) return;
            e.preventDefault();

            currentField = btn.dataset.mediaPicker;
            currentType  = btn.dataset.mediaType || '';
            multiSelect  = (btn.dataset.mediaMulti === 'true') || (currentField === '__gallery__');

            selectedFile = null;
            selectedFiles = [];
            uploadedInSession = [];
            updateSelectBtn();

            document.getElementById('mpTypeFilter').value = currentType;
            document.getElementById('mpFileInput').multiple = multiSelect;
            document.getElementById('mpUploadHint').textContent = multiSelect
                ? 'می‌توانید چند فایل همزمان انتخاب کنید'
                : 'یک فایل انتخاب کنید';
            document.getElementById('mpUploadedList').style.display = 'none';
            document.getElementById('mpUploadedItems').innerHTML = '';

            currentPage = 1;
            loadMedia(true);
            modal.show();
        });

        // جستجو
        var st; document.getElementById('mpSearch')?.addEventListener('input', function() {
            clearTimeout(st); st = setTimeout(function(){ currentPage=1; loadMedia(true); }, 300);
        });

        // فیلتر
        document.getElementById('mpTypeFilter')?.addEventListener('change', function() { currentPage=1; loadMedia(true); });

        // بارگذاری بیشتر
        document.getElementById('mpLoadMore')?.addEventListener('click', function() { currentPage++; loadMedia(false); });

        // ═══ دکمه انتخاب ═══
        document.getElementById('mpSelectBtn')?.addEventListener('click', function() {
            if (multiSelect) {
                // ترکیب انتخاب‌شده‌ها از گالری + آپلود‌شده‌ها
                var all = selectedFiles.concat(uploadedInSession);
                if (all.length === 0) return;
                if (typeof window.addGalleryItem === 'function') {
                    all.forEach(function(f) { window.addGalleryItem(f.id, f.file_url); });
                }
                modal.hide();
                return;
            }

            // تک انتخابی
            if (!selectedFile || !currentField) return;
            if (currentField === '__gallery__') {
                if (typeof window.addGalleryItem === 'function') window.addGalleryItem(selectedFile.id, selectedFile.file_url);
                modal.hide(); return;
            }
            var inp = document.querySelector('input[name="'+currentField+'"]');
            if (inp) inp.value = selectedFile.id;
            var prev = document.getElementById('preview_'+currentField);
            if (prev) {
                if (selectedFile.file_type==='image') prev.innerHTML='<img src="'+selectedFile.file_url+'" class="img-fluid rounded" style="max-height:150px">';
                else if (selectedFile.file_type==='video') prev.innerHTML='<video src="'+selectedFile.file_url+'" class="w-100 rounded" style="max-height:150px" controls></video>';
            }
            var rb = document.getElementById('remove_'+currentField);
            if (rb) rb.style.display = '';
            modal.hide();
        });

        // ═══ آپلود — Drag & Drop ═══
        var dz = document.getElementById('mpDropZone');
        var fi = document.getElementById('mpFileInput');
        if (dz && fi) {
            dz.addEventListener('click', function(){ fi.click(); });
            dz.addEventListener('dragover', function(e){ e.preventDefault(); dz.classList.add('border-primary'); });
            dz.addEventListener('dragleave', function(){ dz.classList.remove('border-primary'); });
            dz.addEventListener('drop', function(e){
                e.preventDefault(); dz.classList.remove('border-primary');
                handleFiles(e.dataTransfer.files);
            });
            fi.addEventListener('change', function(){ handleFiles(fi.files); fi.value=''; });
        }
    }

    // ═══════════════════════════════════
    //  UI helpers
    // ═══════════════════════════════════

    function updateSelectBtn() {
        var btn = document.getElementById('mpSelectBtn');
        var txt = document.getElementById('mpSelectBtnText');
        var badge = document.getElementById('mpSelectedCount');

        if (multiSelect) {
            var n = selectedFiles.length + uploadedInSession.length;
            btn.disabled = (n === 0);
            txt.textContent = n > 0 ? 'افزودن '+n+' فایل به گالری' : 'انتخاب';
            badge.textContent = n + ' انتخاب';
            badge.style.display = n > 0 ? '' : 'none';
        } else {
            btn.disabled = !selectedFile;
            txt.textContent = 'انتخاب';
            badge.style.display = 'none';
        }
    }

    // ═══════════════════════════════════
    //  لیست فایل‌ها
    // ═══════════════════════════════════

    async function loadMedia(reset) {
        var grid = document.getElementById('mpGrid');
        if (!grid) return;
        if (reset) grid.innerHTML = '<div class="col-12 text-center py-3"><div class="spinner-border spinner-border-sm text-muted"></div></div>';

        var q = document.getElementById('mpSearch')?.value || '';
        var t = document.getElementById('mpTypeFilter')?.value || '';
        var ok = false, files = [], pages = 1;

        // تلاش ۱: controller
        try {
            var p = new URLSearchParams({page:currentPage}); if(q) p.set('q',q); if(t) p.set('type',t);
            var r = await fetch(LIST_URL+'&'+p, {headers:{'X-Requested-With':'XMLHttpRequest'}});
            var j = await r.json();
            if (j.success) { files=j.data?.files||j.files||[]; pages=j.data?.pages||j.pages||1; ok=true; }
        } catch(e){}

        // تلاش ۲: component
        if (!ok) { try {
            var p2 = new URLSearchParams({action:'list',page:currentPage,per_page:24,order_by:'created_at',order_dir:'DESC'});
            if(q) p2.set('search',q); if(t) p2.set('type',t);
            var r2 = await fetch(COMPONENT_AJAX+'?'+p2); var j2 = await r2.json();
            if(j2.success){files=j2.data?.files||j2.files||[];pages=j2.data?.pages||j2.pages||1;ok=true;}
        } catch(e){} }

        if (reset) grid.innerHTML = '';
        totalPages = pages;
        document.getElementById('mpLoadMore').style.display = currentPage<totalPages?'':'none';
        if (!ok) { if(reset) grid.innerHTML='<div class="col-12 text-center py-4 text-danger">خطا</div>'; return; }
        if (files.length===0 && reset) { grid.innerHTML='<div class="col-12 text-center py-4 text-muted">فایلی یافت نشد</div>'; return; }

        files.forEach(function(f) {
            var col = document.createElement('div');
            col.className = 'col-4 col-md-3 col-lg-2';
            var isImg = f.file_type==='image';
            var thumb = f.thumbnail_url || f.thumbnail_path || f.file_url;

            col.innerHTML = '<div class="mp-item" data-fid="'+f.id+'">'+
                '<div class="check"><i class="bi bi-check-lg"></i></div>'+
                '<div class="mp-thumb">'+(isImg?'<img src="'+thumb+'" loading="lazy">':'<div class="mp-icon"><i class="bi bi-play-circle"></i></div>')+'</div>'+
                '<div class="mp-name">'+esc(f.original_name)+'</div></div>';

            var el = col.querySelector('.mp-item');
            var fObj = {id:f.id, file_url:f.file_url, file_type:f.file_type, original_name:f.original_name};

            el.addEventListener('click', function() {
                if (multiSelect) {
                    // toggle
                    var idx = selectedFiles.findIndex(function(x){return x.id===f.id;});
                    if (idx >= 0) { selectedFiles.splice(idx,1); el.classList.remove('selected'); }
                    else { selectedFiles.push(fObj); el.classList.add('selected'); }
                    updateSelectBtn();
                } else {
                    grid.querySelectorAll('.mp-item').forEach(function(x){x.classList.remove('selected');});
                    el.classList.add('selected');
                    selectedFile = fObj;
                    updateSelectBtn();
                }
            });

            // حفظ حالت انتخاب بعد load more
            if (multiSelect && selectedFiles.some(function(x){return x.id===f.id;})) el.classList.add('selected');

            grid.appendChild(col);
        });
    }

    // ═══════════════════════════════════
    //  آپلود
    // ═══════════════════════════════════

    function handleFiles(fileList) {
        if (!fileList || !fileList.length) return;
        if (multiSelect) uploadMany(Array.from(fileList));
        else uploadOne(fileList[0]);
    }

    async function uploadMany(arr) {
        var bar=document.getElementById('mpUploadBar'), status=document.getElementById('mpUploadStatus');
        var prog=document.getElementById('mpUploadProgress');
        prog.style.display='';
        bar.className='progress-bar progress-bar-striped progress-bar-animated';

        for (var i=0; i<arr.length; i++) {
            bar.style.width = Math.round((i/arr.length)*100)+'%';
            status.textContent = 'آپلود '+(i+1)+'/'+arr.length+': '+arr[i].name;
            var res = await doUpload(arr[i]);
            if (res) {
                uploadedInSession.push(res);
                showThumb(res);
                updateSelectBtn();
            }
        }

        bar.style.width='100%';
        bar.classList.remove('progress-bar-animated');
        bar.classList.add('bg-success');
        status.textContent = arr.length+' فایل آپلود شد ✅';

        document.querySelector('a[href="#mpGallery"]')?.click();
        currentPage=1;
        setTimeout(function(){ loadMedia(true); },300);

        setTimeout(function(){ prog.style.display='none'; bar.style.width='0%'; bar.className='progress-bar'; },3000);
    }

    async function uploadOne(file) {
        var bar=document.getElementById('mpUploadBar'), status=document.getElementById('mpUploadStatus');
        var prog=document.getElementById('mpUploadProgress');
        prog.style.display='';
        bar.className='progress-bar progress-bar-striped progress-bar-animated';
        bar.style.width='10%';
        status.textContent='در حال آپلود...';

        var res = await doUpload(file);
        if (res) {
            bar.style.width='100%';bar.classList.remove('progress-bar-animated');bar.classList.add('bg-success');
            status.textContent='✅ آپلود شد';
            selectedFile=res; updateSelectBtn();
            document.querySelector('a[href="#mpGallery"]')?.click();
            currentPage=1; setTimeout(function(){loadMedia(true);},300);
        } else { bar.classList.add('bg-danger'); }

        setTimeout(function(){ prog.style.display='none'; bar.style.width='0%'; bar.className='progress-bar'; },3000);
    }

    async function doUpload(file) {
        var bar=document.getElementById('mpUploadBar'), status=document.getElementById('mpUploadStatus');

        // تلاش ۱: controller
        try {
            var fd=new FormData(); fd.append('file',file); fd.append('folder','general'); fd.append('csrf_token',APP_CSRF);
            var r=await xhrUpload(UPLOAD_URL,fd,bar);
            if(r&&r.success&&r.data) return {id:r.data.id,file_url:r.data.file_url,file_type:r.data.file_type||'image',original_name:r.data.original_name||file.name};
        } catch(e){}

        // تلاش ۲: component
        try {
            var csrf='';
            try{var cr=await fetch(COMPONENT_AJAX+'?action=csrf_token');var cj=await cr.json();if(cj.success)csrf=cj.data?.token||cj.token||'';}catch(e){}
            var fd2=new FormData(); fd2.append('files',file); fd2.append('folder','general');
            if(csrf) fd2.append('csrf_token',csrf); if(USER_ID) fd2.append('user_id',USER_ID);
            var r2=await xhrUpload(COMPONENT_AJAX+'?action=upload',fd2,bar);
            if(r2&&r2.success&&r2.data) return {id:r2.data.id,file_url:r2.data.file_url,file_type:r2.data.file_type||'image',original_name:r2.data.original_name||file.name};
            if(r2) status.textContent='❌ '+(r2.message||'خطا');
        } catch(e){ status.textContent='❌ خطا'; }

        return null;
    }

    function xhrUpload(url,fd,bar) {
        return new Promise(function(ok,fail){
            var x=new XMLHttpRequest(); x.open('POST',url);
            x.setRequestHeader('X-Requested-With','XMLHttpRequest');
            x.upload.onprogress=function(e){if(e.lengthComputable) bar.style.width=Math.round(e.loaded/e.total*100)+'%';};
            x.onload=function(){try{ok(JSON.parse(x.responseText));}catch(e){fail(e);}};
            x.onerror=function(){fail(new Error('net'));};
            x.send(fd);
        });
    }

    function showThumb(f) {
        document.getElementById('mpUploadedList').style.display='';
        var d=document.createElement('div'); d.className='mp-uploaded-thumb';
        d.innerHTML='<img src="'+f.file_url+'"><div class="mp-u-ok"><i class="bi bi-check"></i></div>';
        document.getElementById('mpUploadedItems').appendChild(d);
    }

    // ═══════════════════════════════════

    window.removeMediaSelection = function(fn) {
        var i=document.querySelector('input[name="'+fn+'"]'); if(i) i.value='';
        var p=document.getElementById('preview_'+fn); if(p) p.innerHTML='<i class="bi bi-image display-6 text-muted opacity-25"></i>';
        var r=document.getElementById('remove_'+fn); if(r) r.style.display='none';
    };

    function esc(s){var d=document.createElement('div');d.textContent=s||'';return d.innerHTML;}

    if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',init); else init();
    return {loadMedia:loadMedia};
})();
</script>