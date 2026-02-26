<?php
/** @var object $restaurant */
/** @var array $items */
/** @var array $categories */
$rid = $restaurant->id;
$currency = $restaurant->currency ?? 'تومان';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-grid me-2"></i>آیتم‌های منو</h5>
    <a href="<?= url("admin/restaurants/{$rid}/menu-items/create") ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>آیتم جدید
    </a>
</div>

<!-- فیلترها -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-2">
        <form class="row g-2 align-items-center" method="GET" action="<?= url("admin/restaurants/{$rid}/menu-items") ?>">
            <div class="col-auto">
                <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">همه دسته‌ها</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat->id ?>" <?= ($currentCategory ?? '')==$cat->id?'selected':'' ?>><?= e($cat->name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="جستجو..." value="<?= e($search ?? '') ?>">
            </div>
            <div class="col-auto">
                <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
            </div>
        </form>
    </div>
</div>

<?php if (empty($items)): ?>
    <div class="text-center text-muted py-5">
        <i class="bi bi-inbox display-4 d-block mb-3 opacity-25"></i>
        <p>هنوز آیتمی ثبت نشده</p>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px">#</th>
                        <th>نام</th>
                        <th>دسته‌بندی</th>
                        <th>نوع</th>
                        <th>قیمت</th>
                        <th>وضعیت</th>
                        <th style="width:120px"></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $i => $item): ?>
                    <tr>
                        <td class="text-muted small"><?= $i+1 ?></td>
                        <td>
                            <div class="fw-bold"><?= e($item->name) ?></div>
                            <?php if ($item->is_featured): ?>
                                <span class="badge bg-warning text-dark" style="font-size:.65rem">ویژه</span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-muted"><?= e($item->category_names ?? '—') ?></td>
                        <td>
                            <?php if ($item->product_type === 'variable'): ?>
                                <span class="badge bg-info">متغیر <small>(<?= $item->variation_count ?? 0 ?>)</small></span>
                            <?php else: ?>
                                <span class="badge bg-secondary">ساده</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($item->product_type === 'variable'): ?>
                                <span class="text-muted small">از</span>
                                <?= number_format($item->min_price ?? 0) ?>
                                <small class="text-muted"><?= $currency ?></small>
                            <?php else: ?>
                                <?php
                                $dv = (int)($item->discount_value ?? 0);
                                $dt = $item->discount_type ?? 'percent';
                                if ($dv > 0):
                                    $final = $dt === 'percent'
                                        ? round($item->price * (100 - min($dv,100)) / 100)
                                        : max(0, $item->price - $dv);
                                ?>
                                    <span class="text-decoration-line-through text-muted small"><?= number_format($item->price) ?></span>
                                    <span class="text-success fw-bold"><?= number_format($final) ?></span>
                                    <small class="text-muted"><?= $currency ?></small>
                                    <span class="badge bg-danger ms-1" style="font-size:.6rem">
                                        <?= $dt==='percent' ? $dv.'%' : number_format($dv).' '.$currency ?>
                                    </span>
                                <?php else: ?>
                                    <?= number_format($item->price) ?>
                                    <small class="text-muted"><?= $currency ?></small>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($item->is_active): ?>
                                <span class="badge bg-success">فعال</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">غیرفعال</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?= url("admin/restaurants/{$rid}/menu-items/{$item->id}/edit") ?>"
                               class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            <a href="<?= url("admin/restaurants/{$rid}/menu-items/{$item->id}/delete") ?>"
                               class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('حذف شود؟')"><i class="bi bi-trash"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
