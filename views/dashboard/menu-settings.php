<?php
/**
 * ═══════════════════════════════════════
 *  QMenu — تنظیمات نمایش منو
 *  صفحه داشبورد ادمین
 * ═══════════════════════════════════════
 * @var array  $display       ['cover_image'=>bool, 'gallery'=>bool, ...]
 * @var int    $restaurantId
 * @var object $restaurant
 */

$labels = [
    'cover_image'  => ['تصویر کاور',       'bi-image',              'تصویر اصلی هر آیتم در لیست و صفحه جزئیات'],
    'gallery'      => ['گالری تصاویر',      'bi-images',             'اسلایدر گالری تصاویر در صفحه جزئیات آیتم'],
    'video'        => ['ویدئو',             'bi-play-circle',        'پخش ویدئو در صفحه جزئیات آیتم'],
    'category'     => ['دسته‌بندی',         'bi-grid',               'نوار دسته‌بندی‌ها و عنوان بخش‌ها'],
    'calories'     => ['کالری',             'bi-fire',               'نمایش مقدار کالری در جزئیات آیتم'],
    'prep_time'    => ['زمان آماده‌سازی',   'bi-clock',              'زمان تقریبی آماده‌سازی'],
    'description'  => ['توضیحات',           'bi-text-paragraph',     'متن توضیحات آیتم در لیست و جزئیات'],
    'price'        => ['قیمت',              'bi-tag',                'نمایش قیمت، تخفیف و قیمت تنوع‌ها'],
    'allergens'    => ['حساسیت‌زاها',       'bi-exclamation-triangle','لیست مواد حساسیت‌زا'],
    'ingredients'  => ['مواد تشکیل‌دهنده',  'bi-egg',                'لیست مواد اولیه آیتم'],
];
?>

<!-- ═══ Page Header ═══ -->
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="bi bi-sliders2 text-primary me-2"></i>تنظیمات نمایش منو</h4>
        <p class="text-muted small mb-0">مشخص کنید کدام بخش‌ها در منوی عمومی رستوران نمایش داده شوند.</p>
    </div>
    <a href="<?= url("admin/restaurants/{$restaurantId}/menu") ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-right me-1"></i>بازگشت به منو
    </a>
</div>

<form action="<?= url("admin/restaurants/{$restaurantId}/menu-settings") ?>" method="POST">
    <?= csrf_field() ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr class="bg-light">
                            <th class="border-0 pe-0" style="width:52px"></th>
                            <th class="border-0">بخش</th>
                            <th class="border-0 text-muted fw-normal small d-none d-md-table-cell">توضیح</th>
                            <th class="border-0 text-center" style="width:80px">نمایش</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($labels as $key => [$label, $icon, $hint]): ?>
                        <tr>
                            <td class="text-center pe-0">
                                <i class="bi <?= $icon ?> fs-5 text-primary opacity-75"></i>
                            </td>
                            <td>
                                <span class="fw-semibold"><?= $label ?></span>
                                <div class="text-muted small d-md-none"><?= $hint ?></div>
                            </td>
                            <td class="text-muted small d-none d-md-table-cell"><?= $hint ?></td>
                            <td class="text-center">
                                <div class="form-check form-switch d-flex justify-content-center mb-0">
                                    <input class="form-check-input"
                                           type="checkbox"
                                           role="switch"
                                           name="<?= $key ?>"
                                           id="sw_<?= $key ?>"
                                           value="1"
                                           <?= !empty($display[$key]) ? 'checked' : '' ?>>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer bg-white border-top d-flex align-items-center justify-content-between py-3">
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-success" onclick="toggleAll(true)">
                    <i class="bi bi-check-all me-1"></i>انتخاب همه
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleAll(false)">
                    <i class="bi bi-x-lg me-1"></i>لغو همه
                </button>
            </div>
            <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-check2 me-1"></i>ذخیره تنظیمات
            </button>
        </div>
    </div>

    <!-- ═══ Preview Hint ═══ -->
    <div class="card border-0 shadow-sm mt-3">
        <div class="card-body d-flex align-items-start gap-3">
            <i class="bi bi-info-circle text-info fs-5 mt-1"></i>
            <div>
                <div class="fw-semibold mb-1">پیش‌نمایش</div>
                <p class="text-muted small mb-0">
                    پس از ذخیره تنظیمات، منوی عمومی رستوران فوراً بر اساس گزینه‌های انتخابی بروزرسانی می‌شود.
                    برای مشاهده نتیجه، لینک منوی رستوران خود را در یک تب جدید باز کنید.
                </p>
            </div>
        </div>
    </div>

</form>

<script>
function toggleAll(state) {
    document.querySelectorAll('.form-check-input[type="checkbox"]').forEach(function(cb) {
        cb.checked = state;
    });
}
</script>