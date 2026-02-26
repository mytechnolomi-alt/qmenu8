<?php
/** @var object $restaurant */
/** @var array $categories */
/** @var array $itemsByCategory */
$currency = $restaurant->currency ?? 'تومان';
$settings = json_decode($restaurant->settings ?? '{}', true) ?: [];
$themeColor = $settings['theme_color'] ?? '#6366f1';
$socialLinks = json_decode($restaurant->social_links ?? '{}', true) ?: [];

function calcFinal(int $price, string $type, int $value): int {
    if ($value <= 0) return $price;
    return $type === 'percent' ? (int)round($price * (100 - min($value, 100)) / 100) : max(0, $price - $value);
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= e($restaurant->name) ?> — منوی دیجیتال</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&display=swap');
        :root{--primary:<?=$themeColor?>;--primary-light:<?=$themeColor?>22;--bg:#fafafa;--card:#fff;--text:#1a1a2e;--muted:#6b7280;--border:#f0f0f0;--radius:16px;--danger:#dc2626;--success:#16a34a}
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Vazirmatn',system-ui,sans-serif}
        body{background:var(--bg);color:var(--text);min-height:100vh;-webkit-font-smoothing:antialiased}
        .menu-header{position:relative;overflow:hidden}
        .cover{height:200px;background:linear-gradient(135deg,var(--primary),#667eea);background-size:cover;background-position:center}
        .info{position:relative;background:var(--card);margin:-40px 16px 0;padding:20px;border-radius:var(--radius);box-shadow:0 4px 20px rgba(0,0,0,.06);text-align:center}
        .logo{width:72px;height:72px;border-radius:18px;background:var(--primary);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.8rem;font-weight:800;margin:-56px auto 12px;box-shadow:0 4px 12px rgba(0,0,0,.1);overflow:hidden}
        .logo img{width:100%;height:100%;object-fit:cover}
        .info h1{font-size:1.4rem;font-weight:700;margin-bottom:4px}
        .info .desc{color:var(--muted);font-size:.85rem;line-height:1.6;margin-bottom:10px}
        .info .meta{display:flex;justify-content:center;gap:16px;flex-wrap:wrap}
        .info .meta span{display:flex;align-items:center;gap:4px;font-size:.78rem;color:var(--muted)}
        .cat-nav{position:sticky;top:0;z-index:100;background:var(--card);border-bottom:1px solid var(--border);padding:0 16px;overflow-x:auto;white-space:nowrap;-webkit-overflow-scrolling:touch;scrollbar-width:none}
        .cat-nav::-webkit-scrollbar{display:none}
        .cat-nav a{display:inline-block;padding:12px 16px;font-size:.85rem;font-weight:500;color:var(--muted);text-decoration:none;border-bottom:2px solid transparent;transition:all .2s}
        .cat-nav a.active,.cat-nav a:hover{color:var(--primary);border-bottom-color:var(--primary)}
        .search-bar{padding:12px 16px;background:var(--card);border-bottom:1px solid var(--border);position:relative}
        .search-bar input{width:100%;padding:10px 16px 10px 40px;border:1px solid var(--border);border-radius:12px;font-size:.88rem;background:#f9fafb;outline:none}
        .search-bar input:focus{border-color:var(--primary);background:#fff}
        .search-bar .si{position:absolute;left:28px;top:50%;transform:translateY(-50%);color:var(--muted)}
        .menu-content{padding:16px;max-width:640px;margin:0 auto;padding-bottom:80px}
        .cat-section{margin-bottom:24px}
        .cat-title{font-size:1.1rem;font-weight:700;margin-bottom:12px;padding-bottom:8px;border-bottom:2px solid var(--primary);display:inline-block}
        .item-card{background:var(--card);border-radius:var(--radius);overflow:hidden;box-shadow:0 1px 8px rgba(0,0,0,.04);margin-bottom:12px;cursor:pointer;transition:transform .15s}
        .item-card:active{transform:scale(0.98)}
        .item-card .inner{display:flex;padding:12px;gap:12px}
        .item-card .info-col{flex:1;min-width:0}
        .item-card .img-col{width:90px;height:90px;border-radius:12px;flex-shrink:0;background:#f3f4f6;overflow:hidden}
        .item-card .img-col img{width:100%;height:100%;object-fit:cover}
        .item-card .iname{font-size:.95rem;font-weight:600;margin-bottom:2px}
        .item-card .idesc{font-size:.78rem;color:var(--muted);line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:6px}

        /* ═══ قیمت - طراحی واضح ═══ */
        .price-box{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .price-final{font-size:.95rem;font-weight:700;color:var(--primary)}
        .price-original{font-size:.75rem;color:var(--muted);text-decoration:line-through}
        .price-badge{font-size:.6rem;padding:2px 6px;border-radius:20px;font-weight:600;background:#fef2f2;color:var(--danger)}
        .price-from{font-size:.75rem;color:var(--muted);font-weight:400}

        .badge-row{display:flex;gap:4px;flex-wrap:wrap;margin-bottom:4px}
        .badge-item{font-size:.65rem;padding:2px 8px;border-radius:50px;font-weight:500;background:var(--primary-light);color:var(--primary)}
        .badge-item.spicy{background:#fef2f2;color:#dc2626}
        .badge-item.vegetarian{background:#f0fdf4;color:#16a34a}

        /* ═══ مودال ═══ */
        .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;display:none;align-items:flex-end;justify-content:center}
        .modal-overlay.show{display:flex}
        .modal-sheet{background:var(--card);border-radius:24px 24px 0 0;width:100%;max-width:640px;max-height:90vh;overflow-y:auto;animation:slideUp .3s ease}
        @keyframes slideUp{from{transform:translateY(100%)}to{transform:translateY(0)}}
        .modal-handle{width:40px;height:4px;background:#ddd;border-radius:4px;margin:12px auto}
        .modal-img{width:100%;height:220px;background:#f3f4f6;overflow:hidden;position:relative}
        .modal-img img{width:100%;height:100%;object-fit:cover}
        .close-modal{position:absolute;top:12px;left:12px;width:36px;height:36px;border-radius:50%;background:rgba(0,0,0,.4);color:#fff;border:none;display:flex;align-items:center;justify-content:center;font-size:1.1rem;cursor:pointer;z-index:10}
        .mbody{padding:16px 20px 32px}
        .mbody h2{font-size:1.3rem;font-weight:700;margin-bottom:4px}
        .mbody .desc{color:var(--muted);font-size:.85rem;line-height:1.7;margin-bottom:16px}
        .meta-row{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px}
        .meta-tag{display:flex;align-items:center;gap:4px;font-size:.78rem;color:var(--muted);background:#f9fafb;padding:4px 10px;border-radius:20px}
        .dsec{margin-bottom:16px}
        .dsec h3{font-size:.88rem;font-weight:600;margin-bottom:8px;color:var(--muted)}
        .chip{display:inline-block;font-size:.78rem;padding:4px 12px;background:#f3f4f6;border-radius:20px;margin:0 0 6px 6px}
        .chip.allergen{background:#fef2f2;color:#dc2626}

        /* ═══ قیمت مودال - واضح‌تر ═══ */
        .modal-price-box{background:#f9fafb;border-radius:12px;padding:12px 16px;margin-bottom:8px}
        .modal-price-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border)}
        .modal-price-row:last-child{border-bottom:none}
        .modal-price-label{font-size:.88rem}
        .modal-price-value{font-weight:700;color:var(--primary);font-size:1rem}
        .modal-price-old{text-decoration:line-through;color:var(--muted);font-size:.8rem;margin-left:8px}
        .modal-price-discount{background:#fef2f2;color:var(--danger);font-size:.7rem;padding:2px 8px;border-radius:20px;font-weight:600;margin-right:8px}

        .extra-row{display:flex;justify-content:space-between;padding:6px 0;font-size:.85rem}
        .menu-footer{text-align:center;padding:24px 16px;font-size:.75rem;color:var(--muted)}
        .menu-footer a{color:var(--primary);text-decoration:none}
    </style>
</head>
<body>

<div class="menu-header">
    <div class="cover" <?php if ($restaurant->cover): ?>style="background-image:url('<?= e($restaurant->cover->file_url) ?>')"<?php endif; ?>></div>
    <div class="info">
        <div class="logo"><?php if ($restaurant->logo): ?><img src="<?= e($restaurant->logo->file_url) ?>" alt=""><?php else: ?><?= mb_substr($restaurant->name, 0, 1) ?><?php endif; ?></div>
        <h1><?= e($restaurant->name) ?></h1>
        <?php if ($restaurant->description): ?><p class="desc"><?= e($restaurant->description) ?></p><?php endif; ?>
        <div class="meta">
            <?php if ($restaurant->phone): ?><span><i class="bi bi-telephone"></i> <?= e($restaurant->phone) ?></span><?php endif; ?>
            <?php if ($restaurant->city): ?><span><i class="bi bi-geo-alt"></i> <?= e($restaurant->city) ?></span><?php endif; ?>
        </div>
    </div>
</div>

<div class="search-bar"><i class="bi bi-search si"></i><input type="text" id="searchInput" placeholder="جستجو در منو..."></div>

<?php if (!empty($categories)): ?>
<nav class="cat-nav" id="catNav">
    <?php foreach ($categories as $i => $cat): ?>
        <?php if (!empty($itemsByCategory[(int)$cat->id])): ?>
            <a href="#cat-<?= $cat->id ?>" class="<?= $i===0?'active':'' ?>" data-cat="<?= $cat->id ?>"><?= e($cat->name) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
<?php endif; ?>

<div class="menu-content">
    <?php foreach ($categories as $cat): ?>
        <?php $items = $itemsByCategory[(int)$cat->id] ?? []; if (empty($items)) continue; ?>
        <div class="cat-section" id="cat-<?= $cat->id ?>">
            <div class="cat-title"><?= e($cat->name) ?></div>
            <?php foreach ($items as $item):
                $hasDiscount = (int)($item->discount_value ?? 0) > 0;
                $finalPrice = $item->product_type === 'simple' ? calcFinal((int)$item->price, $item->discount_type ?? 'percent', (int)($item->discount_value ?? 0)) : 0;
            ?>
            <div class="item-card" onclick="showItem(<?= $item->id ?>)" data-search="<?= e(mb_strtolower($item->name . ' ' . ($item->description ?? ''))) ?>">
                <div class="inner">
                    <div class="info-col">
                        <?php if (!empty($item->badges)): ?>
                        <div class="badge-row">
                            <?php $bl=['new'=>'جدید','popular'=>'پرطرفدار','spicy'=>'تند','vegetarian'=>'گیاهی','chef'=>'پیشنهاد سرآشپز'];
                            foreach ($item->badges as $b): $cls=in_array($b,['spicy','vegetarian'])?$b:''; ?>
                                <span class="badge-item <?= $cls ?>"><?= $bl[$b]??$b ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <div class="iname"><?= e($item->name) ?></div>
                        <?php if ($item->description): ?><div class="idesc"><?= e($item->description) ?></div><?php endif; ?>

                        <!-- ═══ قیمت واضح ═══ -->
                        <div class="price-box">
                            <?php if ($item->product_type === 'variable'): ?>
                                <span class="price-from">از</span>
                                <span class="price-final"><?= number_format($item->min_price ?? 0) ?> <small><?= $currency ?></small></span>
                            <?php elseif ($hasDiscount): ?>
                                <span class="price-final"><?= number_format($finalPrice) ?> <small><?= $currency ?></small></span>
                                <span class="price-original"><?= number_format($item->price) ?></span>
                                <span class="price-badge">
                                    <?= ($item->discount_type ?? 'percent') === 'percent'
                                        ? (int)$item->discount_value . '% تخفیف'
                                        : number_format((int)$item->discount_value) . ' ' . $currency . ' تخفیف' ?>
                                </span>
                            <?php else: ?>
                                <span class="price-final"><?= number_format($item->price) ?> <small><?= $currency ?></small></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($item->image_url): ?>
                    <div class="img-col"><img src="<?= e($item->image_url) ?>" alt="" loading="lazy"></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>

    <?php if (empty($itemsByCategory)): ?>
    <div style="text-align:center;padding:60px 20px;color:var(--muted)">
        <i class="bi bi-cup-hot" style="font-size:3rem;opacity:.3"></i><p style="margin-top:12px">منو در حال آماده‌سازی است</p>
    </div>
    <?php endif; ?>
</div>

<div class="menu-footer"><p>ساخته شده با <a href="#">QMenu</a></p></div>

<!-- مودال -->
<div class="modal-overlay" id="itemModal" onclick="closeModal(event)">
    <div class="modal-sheet" onclick="event.stopPropagation()">
        <div class="modal-handle"></div>
        <div class="modal-img" id="modalImg" style="position:relative"></div>
        <div class="mbody" id="modalBody"></div>
    </div>
</div>

<script>
const ITEMS={};
const CURRENCY='<?= $currency ?>';

<?php
$GLOBALS['_menuItemsSeen'] = [];
foreach ($itemsByCategory as $catId => $catItems) {
    foreach ($catItems as $item) {
        if (isset($GLOBALS['_menuItemsSeen'][(int)$item->id])) continue;
        $GLOBALS['_menuItemsSeen'][(int)$item->id] = true;
        $d = [
            'id'=>(int)$item->id, 'name'=>$item->name, 'description'=>$item->description,
            'image_url'=>$item->image_url, 'cover_url'=>$item->cover_url ?? $item->image_url, 'product_type'=>$item->product_type,
            'price'=>(int)$item->price, 'discount_type'=>$item->discount_type??'percent',
            'discount_value'=>(int)($item->discount_value??0),
            'calories'=>$item->calories, 'prep_time'=>$item->prep_time, 'badges'=>$item->badges,
            'variations'=>$item->product_type==='variable'
                ? array_map(fn($v)=>['label'=>$v->label,'price'=>(int)$v->price,'discount_type'=>$v->discount_type??'percent','discount_value'=>(int)($v->discount_value??0),'final_price'=>$v->final_price,'image_url'=>$v->image_url],$item->variations)
                : [],
            'final_price'=>$item->product_type==='simple' ? calcFinal((int)$item->price,$item->discount_type??'percent',(int)($item->discount_value??0)) : 0,
            'extras'=>array_map(fn($e)=>['name'=>$e->name,'price'=>(int)$e->price],$item->extras),
            'ingredients'=>array_map(fn($i)=>['name'=>$i->name,'icon'=>$i->icon],$item->ingredients),
            'allergens'=>array_map(fn($a)=>['name'=>$a->name,'icon'=>$a->icon],$item->allergens),
        ];
        echo "ITEMS[{$item->id}]=".json_encode($d,JSON_UNESCAPED_UNICODE).";\n";
    }
}
?>

function calcF(price,type,val){
    if(val<=0) return price;
    return type==='percent'?Math.round(price*(100-Math.min(val,100))/100):Math.max(0,price-val);
}

function showItem(id){
    const item=ITEMS[id]; if(!item) return;
    const modal=document.getElementById('itemModal');
    const img=document.getElementById('modalImg');
    const body=document.getElementById('modalBody');

    img.innerHTML=item.cover_url
        ? `<button class="close-modal" onclick="closeModal()"><i class="bi bi-x-lg"></i></button><img src="${item.cover_url}">`
        : `<button class="close-modal" onclick="closeModal()"><i class="bi bi-x-lg"></i></button><div style="height:100%;display:flex;align-items:center;justify-content:center;color:#ccc"><i class="bi bi-cup-hot" style="font-size:3rem"></i></div>`;

    let h=`<h2>${esc(item.name)}</h2>`;
    if(item.description) h+=`<p class="desc">${esc(item.description)}</p>`;

    const meta=[];
    if(item.calories) meta.push(`<span class="meta-tag"><i class="bi bi-fire"></i>${item.calories} کالری</span>`);
    if(item.prep_time) meta.push(`<span class="meta-tag"><i class="bi bi-clock"></i>${item.prep_time} دقیقه</span>`);
    if(meta.length) h+=`<div class="meta-row">${meta.join('')}</div>`;

    // ═══ قیمت محصول ساده ═══
    if(item.product_type==='simple'){
        h+=`<div class="dsec"><h3>قیمت</h3><div class="modal-price-box">`;
        if(item.discount_value>0){
            const discLabel = item.discount_type==='percent' ? item.discount_value+'%' : item.discount_value.toLocaleString()+' '+CURRENCY;
            h+=`<div style="display:flex;align-items:center;justify-content:space-between">
                <div>
                    <span class="modal-price-discount">${discLabel} تخفیف</span>
                    <span class="modal-price-old">${item.price.toLocaleString()} ${CURRENCY}</span>
                </div>
                <div class="modal-price-value" style="font-size:1.3rem">${item.final_price.toLocaleString()} ${CURRENCY}</div>
            </div>`;
        } else {
            h+=`<div style="text-align:center"><span class="modal-price-value" style="font-size:1.3rem">${item.price.toLocaleString()} ${CURRENCY}</span></div>`;
        }
        h+=`</div></div>`;
    }

    // ═══ تنوع‌ها ═══
    if(item.variations.length){
        h+=`<div class="dsec"><h3>تنوع‌ها</h3><div class="modal-price-box">`;
        item.variations.forEach(v=>{
            const hasDis=v.discount_value>0;
            const discLabel=v.discount_type==='percent'?v.discount_value+'%':v.discount_value.toLocaleString()+' '+CURRENCY;
            h+=`<div class="modal-price-row">
                <span class="modal-price-label">${esc(v.label)}</span>
                <span style="display:flex;align-items:center;gap:6px">
                    ${hasDis?`<span class="modal-price-discount">${discLabel}</span><span class="modal-price-old">${v.price.toLocaleString()}</span>`:''}
                    <span class="modal-price-value">${v.final_price.toLocaleString()} ${CURRENCY}</span>
                </span>
            </div>`;
        });
        h+=`</div></div>`;
    }

    if(item.extras.length){
        h+=`<div class="dsec"><h3>افزودنی‌ها</h3>`;
        item.extras.forEach(e=>{h+=`<div class="extra-row"><span>${esc(e.name)}</span><span style="color:var(--primary);font-weight:500">+${e.price.toLocaleString()} ${CURRENCY}</span></div>`;});
        h+=`</div>`;
    }

    if(item.ingredients.length){
        h+=`<div class="dsec"><h3><i class="bi bi-egg me-1"></i>مواد تشکیل‌دهنده</h3>`;
        item.ingredients.forEach(i=>{h+=`<span class="chip">${esc(i.name)}</span>`;});
        h+=`</div>`;
    }

    if(item.allergens.length){
        h+=`<div class="dsec"><h3><i class="bi bi-exclamation-triangle me-1"></i>حساسیت‌زاها</h3>`;
        item.allergens.forEach(a=>{h+=`<span class="chip allergen">${esc(a.name)}</span>`;});
        h+=`</div>`;
    }

    body.innerHTML=h;
    modal.classList.add('show');
    document.body.style.overflow='hidden';
}

function closeModal(e){
    if(e&&e.target!==document.getElementById('itemModal')&&!e.target.closest('.close-modal')) return;
    document.getElementById('itemModal').classList.remove('show');
    document.body.style.overflow='';
}
function esc(s){const d=document.createElement('div');d.textContent=s||'';return d.innerHTML;}

// اسکرول دسته‌بندی
document.querySelectorAll('#catNav a').forEach(a=>{
    a.addEventListener('click',e=>{e.preventDefault();
        const t=document.querySelector(a.getAttribute('href'));
        if(t){const h=document.getElementById('catNav')?.offsetHeight||48;window.scrollTo({top:t.offsetTop-h-8,behavior:'smooth'});}
        document.querySelectorAll('#catNav a').forEach(x=>x.classList.remove('active'));a.classList.add('active');
    });
});
const obs=new IntersectionObserver(entries=>{entries.forEach(en=>{if(en.isIntersecting){const id=en.target.id;document.querySelectorAll('#catNav a').forEach(a=>a.classList.toggle('active',a.getAttribute('href')==='#'+id));const al=document.querySelector(`#catNav a[href="#${id}"]`);if(al)al.scrollIntoView({behavior:'smooth',block:'nearest',inline:'center'});}});},{rootMargin:'-100px 0px -60% 0px',threshold:0});
document.querySelectorAll('.cat-section').forEach(s=>obs.observe(s));

// جستجو
document.getElementById('searchInput')?.addEventListener('input',function(){
    const q=this.value.trim().toLowerCase();
    document.querySelectorAll('.item-card').forEach(c=>{c.style.display=!q||c.dataset.search.includes(q)?'':'none';});
    document.querySelectorAll('.cat-section').forEach(s=>{s.style.display=s.querySelectorAll('.item-card:not([style*="display: none"])').length?'':'none';});
});
</script>
</body>
</html>
