<?php
/**
 * ═══════════════════════════════════════
 *  QMenu — قالب استارتر  v2.1
 *  طراحی تیره و مدرن
 *  + گالری/ویدئو 16:9 ریسپانسیو
 *  + مودال بازطراحی‌شده (compact)
 *  + تنظیمات نمایش
 * ═══════════════════════════════════════
 * @var object $restaurant
 * @var array  $categories
 * @var array  $itemsByCategory
 * @var array  $display
 */

$currency = $restaurant->currency ?? 'تومان';
$settings = json_decode($restaurant->settings ?? '{}', true) ?: [];
$primaryColor = $settings['primary_color'] ?? '#818cf8';
$socialLinks = json_decode($restaurant->social_links ?? '{}', true) ?: [];

$display = $display ?? [];
$ds = [
    'cover_image' => $display['cover_image'] ?? true,
    'gallery'     => $display['gallery']     ?? true,
    'video'       => $display['video']       ?? true,
    'category'    => $display['category']    ?? true,
    'calories'    => $display['calories']    ?? true,
    'prep_time'   => $display['prep_time']   ?? true,
    'description' => $display['description'] ?? true,
    'price'       => $display['price']       ?? true,
    'allergens'   => $display['allergens']   ?? true,
    'ingredients' => $display['ingredients'] ?? true,
];

function calcFinal(int $price, string $type, int $value): int {
    if ($value <= 0) return $price;
    return $type === 'percent'
        ? (int)round($price * (100 - min($value, 100)) / 100)
        : max(0, $price - $value);
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<title><?= htmlspecialchars($restaurant->name) ?> — منوی دیجیتال</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800;900&display=swap');

/* ═══ Variables ═══ */
:root{
    --primary:<?= $primaryColor ?>;
    --primary-glow:<?= $primaryColor ?>40;
    --bg-deep:#0f172a;--bg-card:#1e293b;--bg-card-hover:#253348;--bg-surface:#334155;
    --text:#f8fafc;--text-muted:#94a3b8;--text-dim:#64748b;--border:#334155;
    --danger:#f87171;--success:#4ade80;--warning:#fbbf24;
    --radius:16px;--radius-sm:10px;
}

*{margin:0;padding:0;box-sizing:border-box;font-family:'Vazirmatn',system-ui,sans-serif;-webkit-tap-highlight-color:transparent}
html{scroll-behavior:smooth}
body{background:var(--bg-deep);color:var(--text);min-height:100vh;-webkit-font-smoothing:antialiased;overflow-x:hidden}

/* ═══ Hero ═══ */
.menu-hero{position:relative;overflow:hidden;padding-bottom:32px}
.hero-bg{height:240px;background:linear-gradient(135deg,var(--bg-deep) 0%,#1e1b4b 50%,var(--bg-deep) 100%);background-size:cover;background-position:center;position:relative}
.hero-bg::after{content:'';position:absolute;inset:0;background:linear-gradient(180deg,transparent 30%,var(--bg-deep) 100%)}
.hero-orbs{position:absolute;inset:0;overflow:hidden;pointer-events:none}
.hero-orbs .orb{position:absolute;border-radius:50%;filter:blur(60px);opacity:.15;animation:orbFloat 8s ease-in-out infinite}
.hero-orbs .orb:nth-child(1){width:200px;height:200px;background:var(--primary);top:-50px;right:-30px}
.hero-orbs .orb:nth-child(2){width:150px;height:150px;background:#f472b6;bottom:20px;left:-20px;animation-delay:3s}
.hero-orbs .orb:nth-child(3){width:100px;height:100px;background:#38bdf8;top:50%;left:40%;animation-delay:5s}
@keyframes orbFloat{0%,100%{transform:translateY(0) scale(1)}50%{transform:translateY(-20px) scale(1.1)}}

.hero-content{position:relative;z-index:2;margin-top:-100px;padding:0 20px;text-align:center}
.rest-logo{width:84px;height:84px;border-radius:22px;background:var(--bg-card);border:3px solid var(--border);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:2rem;font-weight:900;color:var(--primary);overflow:hidden;box-shadow:0 8px 32px rgba(0,0,0,.3)}
.rest-logo img{width:100%;height:100%;object-fit:cover}
.rest-name{font-size:1.6rem;font-weight:800;letter-spacing:-.02em;margin-bottom:6px}
.rest-desc{color:var(--text-muted);font-size:.88rem;line-height:1.7;max-width:400px;margin:0 auto 14px}
.rest-meta{display:flex;justify-content:center;gap:16px;flex-wrap:wrap}
.rest-meta span{display:flex;align-items:center;gap:5px;font-size:.78rem;color:var(--text-dim);background:var(--bg-card);padding:5px 12px;border-radius:20px}
.rest-meta span i{color:var(--primary);font-size:.85rem}

/* ═══ Search ═══ */
.search-wrap{padding:0 20px;margin-top:20px;margin-bottom:4px}
.search-box{position:relative;background:var(--bg-card);border-radius:var(--radius);border:1px solid var(--border);transition:border-color .2s,box-shadow .2s}
.search-box:focus-within{border-color:var(--primary);box-shadow:0 0 0 3px var(--primary-glow)}
.search-box input{width:100%;padding:12px 16px 12px 44px;background:none;border:none;outline:none;color:var(--text);font-size:.9rem}
.search-box input::placeholder{color:var(--text-dim)}
.search-box .si{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--text-dim);font-size:1rem}

/* ═══ Category Nav ═══ */
.cat-nav{position:sticky;top:0;z-index:100;background:var(--bg-deep);border-bottom:1px solid var(--border);padding:12px 20px 0;overflow-x:auto;white-space:nowrap;-webkit-overflow-scrolling:touch;scrollbar-width:none;backdrop-filter:blur(12px)}
.cat-nav::-webkit-scrollbar{display:none}
.cat-nav a{display:inline-block;padding:8px 18px 12px;font-size:.82rem;font-weight:500;color:var(--text-dim);text-decoration:none;border-bottom:2px solid transparent;transition:all .2s}
.cat-nav a.active,.cat-nav a:hover{color:var(--primary);border-bottom-color:var(--primary)}

/* ═══ Content ═══ */
.menu-content{padding:20px 20px 100px;max-width:640px;margin:0 auto}
.cat-section{margin-bottom:28px;animation:fadeUp .5s ease both}
.cat-title{font-size:.95rem;font-weight:700;color:var(--text-muted);margin-bottom:14px;display:flex;align-items:center;gap:10px}
.cat-title::after{content:'';flex:1;height:1px;background:linear-gradient(90deg,var(--border),transparent)}

/* ═══ Item Card (Archive) ═══ */
.item-card{background:var(--bg-card);border-radius:var(--radius);overflow:hidden;margin-bottom:12px;cursor:pointer;transition:transform .15s,background .2s;border:1px solid transparent;animation:fadeUp .4s ease both}
.item-card:hover{background:var(--bg-card-hover);border-color:var(--border)}
.item-card:active{transform:scale(.98)}
.item-inner{display:flex;padding:14px;gap:14px}
.item-info{flex:1;min-width:0}

/* Thumbnail 16:9 */
.item-img{width:120px;border-radius:var(--radius-sm);flex-shrink:0;background:var(--bg-surface);overflow:hidden;position:relative}
.item-img::before{content:'';display:block;padding-bottom:56.25%}
.item-img img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform .3s}
.item-card:hover .item-img img{transform:scale(1.05)}

.badge-row{display:flex;gap:4px;flex-wrap:wrap;margin-bottom:4px}
.badge-chip{font-size:.6rem;padding:2px 8px;border-radius:20px;font-weight:600;background:rgba(129,140,248,.1);color:var(--primary)}
.badge-chip.spicy{background:rgba(248,113,113,.1);color:var(--danger)}
.badge-chip.vegetarian{background:rgba(74,222,128,.1);color:var(--success)}
.badge-chip.popular{background:rgba(251,191,36,.1);color:var(--warning)}

.item-name{font-size:.95rem;font-weight:600;margin-bottom:3px;line-height:1.4}
.item-desc{font-size:.76rem;color:var(--text-dim);line-height:1.6;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:8px}

.price-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.price-now{font-size:.95rem;font-weight:700;color:var(--primary)}
.price-was{font-size:.72rem;color:var(--text-dim);text-decoration:line-through}
.price-off{font-size:.58rem;padding:2px 7px;border-radius:20px;background:rgba(248,113,113,.12);color:var(--danger);font-weight:600}
.price-from{font-size:.72rem;color:var(--text-dim)}

@media(min-width:480px){.item-img{width:150px}}
@media(min-width:768px){.item-img{width:180px}}

@keyframes fadeUp{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:translateY(0)}}
.cat-section:nth-child(2){animation-delay:.05s}
.cat-section:nth-child(3){animation-delay:.1s}

/* ═══════════════════════════════════════
   MODAL — Bottom Sheet (بازطراحی‌شده)
   فریم رسانه ۱۶:۹ — compact — ریسپانسیو
═══════════════════════════════════════ */
.modal-bg{position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:1000;display:none;align-items:flex-end;justify-content:center;backdrop-filter:blur(4px)}
.modal-bg.show{display:flex}
.modal-sheet{background:var(--bg-deep);border-radius:24px 24px 0 0;width:100%;max-width:640px;max-height:92vh;overflow-y:auto;animation:sheetUp .35s cubic-bezier(.16,1,.3,1);overscroll-behavior:contain}
@keyframes sheetUp{from{transform:translateY(100%);opacity:0}to{transform:translateY(0);opacity:1}}
.modal-handle{width:40px;height:4px;background:var(--bg-surface);border-radius:4px;margin:12px auto}

/* ═══ Media Frame — container ثابت 16:9 ═══
   ✦ یک div ثابت با padding-bottom:56.25% کل قاب رو می‌سازه
   ✦ slider با position:absolute داخلش قرار می‌گیره
   ✦ slide ها min-width:100% + height:100% هستن (نه padding-bottom) */
.media-section{position:relative;background:#000}
.media-frame{position:relative;width:100%;height:0;padding-bottom:56.25%;overflow:hidden}
.media-slider{position:absolute;inset:0;display:flex;transition:transform .35s ease;will-change:transform}
.media-slide{min-width:100%;height:100%;position:relative;flex-shrink:0}
.media-slide img{width:100%;height:100%;object-fit:cover;display:block}
.media-slide video{width:100%;height:100%;object-fit:cover;display:block;background:#000}
.media-slide .placeholder-icon{display:flex;align-items:center;justify-content:center;width:100%;height:100%;color:var(--text-dim);font-size:3rem}

.media-slide .video-overlay{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.3);cursor:pointer;transition:background .2s;z-index:2}
.media-slide .video-overlay:hover{background:rgba(0,0,0,.15)}
.media-slide .video-overlay i{font-size:3.2rem;color:#fff;filter:drop-shadow(0 2px 8px rgba(0,0,0,.4))}

.media-close{position:absolute;top:12px;left:12px;width:36px;height:36px;border-radius:50%;background:rgba(0,0,0,.55);backdrop-filter:blur(8px);color:#fff;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:1rem;z-index:10;transition:background .2s}
.media-close:hover{background:rgba(0,0,0,.8)}
.media-counter{position:absolute;top:12px;right:12px;background:rgba(0,0,0,.55);backdrop-filter:blur(8px);color:#fff;font-size:.7rem;padding:4px 10px;border-radius:20px;z-index:10}

.media-arrows{position:absolute;top:50%;left:0;right:0;transform:translateY(-50%);display:flex;justify-content:space-between;padding:0 8px;z-index:5;pointer-events:none}
.media-arrow{width:32px;height:32px;border-radius:50%;background:rgba(0,0,0,.45);backdrop-filter:blur(4px);color:#fff;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:.85rem;pointer-events:auto;opacity:0;transition:opacity .2s}
.media-section:hover .media-arrow{opacity:1}
@media(hover:none){.media-arrow{opacity:.6}}

.media-dots{display:flex;justify-content:center;gap:6px;padding:10px 0;background:var(--bg-deep)}
.media-dot{width:7px;height:7px;border-radius:50%;background:var(--bg-surface);border:none;cursor:pointer;transition:all .2s;padding:0}
.media-dot.active{background:var(--primary);width:20px;border-radius:4px}

/* ═══ Variation Selector ═══ */
.var-selector{padding:12px 20px 0}
.var-selector h4{font-size:.78rem;font-weight:600;color:var(--text-dim);margin-bottom:6px}
.var-pills{display:flex;gap:6px;flex-wrap:wrap}
.var-pill{padding:7px 14px;border-radius:var(--radius-sm);background:var(--bg-card);border:2px solid var(--border);color:var(--text-muted);font-size:.78rem;font-weight:500;cursor:pointer;transition:all .2s;display:flex;align-items:center;gap:6px}
.var-pill:hover{border-color:var(--primary);color:var(--text)}
.var-pill.active{border-color:var(--primary);background:rgba(129,140,248,.1);color:var(--primary)}
.var-pill .vp-price{font-size:.68rem;color:var(--text-dim)}
.var-pill.active .vp-price{color:var(--primary)}
.var-pill .vp-thumb{width:22px;height:22px;border-radius:4px;overflow:hidden;flex-shrink:0}
.var-pill .vp-thumb img{width:100%;height:100%;object-fit:cover}

/* ═══ Modal Body — Compact ═══ */
.modal-body{padding:16px 20px 32px}
.modal-item-name{font-size:1.2rem;font-weight:800;margin-bottom:2px}
.modal-desc{color:var(--text-muted);font-size:.82rem;line-height:1.7;margin-bottom:12px}

.meta-pills{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
.meta-pill{display:flex;align-items:center;gap:4px;font-size:.74rem;color:var(--text-muted);background:var(--bg-card);padding:5px 12px;border-radius:20px;border:1px solid var(--border)}
.meta-pill i{color:var(--primary)}

.detail-block{margin-bottom:14px}
.detail-block h3{font-size:.8rem;font-weight:600;color:var(--text-dim);margin-bottom:8px;display:flex;align-items:center;gap:5px}

.price-card{background:var(--bg-card);border-radius:var(--radius-sm);padding:10px 14px;border:1px solid var(--border)}
.price-line{display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid var(--border)}
.price-line:last-child{border-bottom:none}
.price-line .lbl{font-size:.82rem}
.price-line .val{font-weight:700;color:var(--primary);font-size:.92rem}
.price-line .old{text-decoration:line-through;color:var(--text-dim);font-size:.72rem;margin-left:6px}
.price-line .off-badge{background:rgba(248,113,113,.12);color:var(--danger);font-size:.6rem;padding:2px 6px;border-radius:20px;font-weight:600;margin-right:6px}

.simple-price{text-align:center;padding:12px;background:var(--bg-card);border-radius:var(--radius-sm);border:1px solid var(--border)}
.simple-price .amount{font-size:1.4rem;font-weight:800;color:var(--primary)}
.simple-price .original{text-decoration:line-through;color:var(--text-dim);font-size:.82rem}

.extra-line{display:flex;justify-content:space-between;padding:4px 0;font-size:.82rem}
.extra-line .ep{color:var(--success);font-weight:500}

.chip-list{display:flex;flex-wrap:wrap;gap:5px}
.chip{font-size:.72rem;padding:4px 12px;background:var(--bg-card);border:1px solid var(--border);border-radius:20px;color:var(--text-muted)}
.chip.allergen{background:rgba(248,113,113,.08);border-color:rgba(248,113,113,.2);color:var(--danger)}

/* ═══ Footer ═══ */
.menu-footer{text-align:center;padding:24px 16px;font-size:.72rem;color:var(--text-dim)}
.menu-footer a{color:var(--primary);text-decoration:none}
.empty-state{text-align:center;padding:80px 20px;color:var(--text-dim)}
.empty-state i{font-size:3.5rem;opacity:.2;margin-bottom:12px;display:block}
</style>
</head>
<body>

<!-- ═══ Hero ═══ -->
<div class="menu-hero">
    <div class="hero-bg" <?php if ($restaurant->cover): ?>style="background-image:url('<?= htmlspecialchars($restaurant->cover->file_url) ?>')"<?php endif; ?>>
        <div class="hero-orbs"><div class="orb"></div><div class="orb"></div><div class="orb"></div></div>
    </div>
    <div class="hero-content">
        <div class="rest-logo">
            <?php if ($restaurant->logo): ?><img src="<?= htmlspecialchars($restaurant->logo->file_url) ?>" alt="">
            <?php else: ?><?= mb_substr($restaurant->name, 0, 1) ?><?php endif; ?>
        </div>
        <h1 class="rest-name"><?= htmlspecialchars($restaurant->name) ?></h1>
        <?php if ($restaurant->description): ?><p class="rest-desc"><?= htmlspecialchars($restaurant->description) ?></p><?php endif; ?>
        <div class="rest-meta">
            <?php if ($restaurant->phone): ?><span><i class="bi bi-telephone-fill"></i><?= htmlspecialchars($restaurant->phone) ?></span><?php endif; ?>
            <?php if ($restaurant->city): ?><span><i class="bi bi-geo-alt-fill"></i><?= htmlspecialchars($restaurant->city) ?></span><?php endif; ?>
        </div>
    </div>
</div>

<!-- ═══ Search ═══ -->
<div class="search-wrap">
    <div class="search-box"><i class="bi bi-search si"></i><input type="text" id="searchInput" placeholder="جستجو در منو..."></div>
</div>

<!-- ═══ Category Nav ═══ -->
<?php if ($ds['category'] && !empty($categories)): ?>
<nav class="cat-nav" id="catNav">
    <?php $first = true; foreach ($categories as $cat): ?>
        <?php if (!empty($itemsByCategory[(int)$cat->id])): ?>
            <a href="#cat-<?= $cat->id ?>" class="<?= $first ? 'active' : '' ?>" data-cat="<?= $cat->id ?>"><?= htmlspecialchars($cat->name) ?></a>
            <?php $first = false; ?>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
<?php endif; ?>

<!-- ═══ Menu Items ═══ -->
<div class="menu-content">
<?php $delay = 0; foreach ($categories as $cat): ?>
    <?php $items = $itemsByCategory[(int)$cat->id] ?? []; if (empty($items)) continue; ?>
    <div class="cat-section" id="cat-<?= $cat->id ?>" style="animation-delay:<?= $delay ?>ms">
        <?php if ($ds['category']): ?>
        <div class="cat-title"><?= htmlspecialchars($cat->name) ?></div>
        <?php endif; ?>

        <?php foreach ($items as $item):
            $hasDiscount = (int)($item->discount_value ?? 0) > 0;
            $finalPrice = $item->product_type === 'simple'
                ? calcFinal((int)$item->price, $item->discount_type ?? 'percent', (int)($item->discount_value ?? 0))
                : 0;
        ?>
        <div class="item-card" onclick="showItem(<?= $item->id ?>)"
             data-search="<?= htmlspecialchars(mb_strtolower($item->name . ' ' . ($item->description ?? ''))) ?>">
            <div class="item-inner">
                <div class="item-info">
                    <?php if (!empty($item->badges)): ?>
                    <div class="badge-row">
                        <?php $bl=['new'=>'جدید','popular'=>'پرطرفدار','spicy'=>'تند','vegetarian'=>'گیاهی','chef'=>'پیشنهاد سرآشپز'];
                        foreach ($item->badges as $b): ?>
                            <span class="badge-chip <?= htmlspecialchars($b) ?>"><?= $bl[$b] ?? $b ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <div class="item-name"><?= htmlspecialchars($item->name) ?></div>
                    <?php if ($ds['description'] && $item->description): ?>
                        <div class="item-desc"><?= htmlspecialchars($item->description) ?></div>
                    <?php endif; ?>
                    <?php if ($ds['price']): ?>
                    <div class="price-row">
                        <?php if ($item->product_type === 'variable'): ?>
                            <span class="price-from">از</span>
                            <span class="price-now"><?= number_format($item->min_price ?? 0) ?> <small><?= $currency ?></small></span>
                        <?php elseif ($hasDiscount): ?>
                            <span class="price-now"><?= number_format($finalPrice) ?> <small><?= $currency ?></small></span>
                            <span class="price-was"><?= number_format($item->price) ?></span>
                            <span class="price-off"><?= ($item->discount_type ?? 'percent') === 'percent' ? (int)$item->discount_value . '%' : number_format((int)$item->discount_value) . ' ' . $currency ?></span>
                        <?php else: ?>
                            <span class="price-now"><?= number_format($item->price) ?> <small><?= $currency ?></small></span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php if ($ds['cover_image'] && $item->image_url): ?>
                <div class="item-img"><img src="<?= htmlspecialchars($item->image_url) ?>" alt="" loading="lazy"></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php $delay += 50; endforeach; ?>

    <?php if (empty($itemsByCategory)): ?>
    <div class="empty-state"><i class="bi bi-cup-hot"></i><p>منو در حال آماده‌سازی است</p></div>
    <?php endif; ?>
</div>

<div class="menu-footer"><p>ساخته شده با <a href="#">QMenu</a> ✦</p></div>

<!-- ═══ Modal (Bottom Sheet) ═══ -->
<div class="modal-bg" id="itemModal" onclick="closeModal(event)">
    <div class="modal-sheet" onclick="event.stopPropagation()">
        <div class="modal-handle"></div>
        <!-- ✦ media-section: بخش رسانه 16:9 -->
        <div class="media-section" id="mediaSection" style="display:none"></div>
        <div class="media-dots" id="mediaDots" style="display:none"></div>
        <!-- ✦ تنوع‌ها -->
        <div class="var-selector" id="varSelector" style="display:none"></div>
        <!-- ✦ بدنه -->
        <div class="modal-body" id="modalBody"></div>
    </div>
</div>

<script>
/* ═══ Data ═══ */
var ITEMS = {};
var CURRENCY = '<?= $currency ?>';
var DS = <?= json_encode($ds) ?>;

<?php
$seen = [];
foreach ($itemsByCategory as $catId => $catItems) {
    foreach ($catItems as $item) {
        if (isset($seen[(int)$item->id])) continue;
        $seen[(int)$item->id] = true;

        $galleryArr = [];
        foreach ($item->gallery as $g) {
            $galleryArr[] = ['url' => $g->file_url, 'thumb' => $g->thumbnail_url ?: $g->file_url];
        }

        $variationsArr = [];
        if ($item->product_type === 'variable') {
            foreach ($item->variations as $v) {
                $vGallery = [];
                foreach ($v->gallery as $vg) {
                    $vGallery[] = ['url' => $vg->file_url, 'thumb' => $vg->thumbnail_url ?: $vg->file_url];
                }
                $variationsArr[] = [
                    'label'          => $v->label,
                    'price'          => (int)$v->price,
                    'discount_type'  => $v->discount_type ?? 'percent',
                    'discount_value' => (int)($v->discount_value ?? 0),
                    'final_price'    => $v->final_price,
                    'image_url'      => $v->image_url,
                    'gallery'        => $vGallery,
                    'video_url'      => $v->video_url ?? '',
                ];
            }
        }

        $d = [
            'id'             => (int)$item->id,
            'name'           => $item->name,
            'description'    => $item->description,
            'image_url'      => $item->image_url,
            'cover_url'      => $item->cover_url ?? $item->image_url,
            'product_type'   => $item->product_type,
            'price'          => (int)$item->price,
            'discount_type'  => $item->discount_type ?? 'percent',
            'discount_value' => (int)($item->discount_value ?? 0),
            'calories'       => $item->calories,
            'prep_time'      => $item->prep_time,
            'badges'         => $item->badges,
            'gallery'        => $galleryArr,
            'video_url'      => $item->video_url ?? '',
            'variations'     => $variationsArr,
            'final_price'    => $item->product_type === 'simple'
                ? calcFinal((int)$item->price, $item->discount_type ?? 'percent', (int)($item->discount_value ?? 0))
                : 0,
            'extras'      => array_map(fn($e) => ['name'=>$e->name, 'price'=>(int)$e->price], $item->extras),
            'ingredients' => array_map(fn($i) => ['name'=>$i->name, 'icon'=>$i->icon], $item->ingredients),
            'allergens'   => array_map(fn($a) => ['name'=>$a->name, 'icon'=>$a->icon], $item->allergens),
        ];
        echo "ITEMS[{$item->id}]=".json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).";\n";
    }
}
?>

/* ═══ Helpers ═══ */
function esc(s){var d=document.createElement('div');d.textContent=s||'';return d.innerHTML}
function toPersian(n){return String(n).replace(/[0-9]/g,function(d){return String.fromCharCode(d.charCodeAt(0)+1728)})}

/* ═══ Media Slider ═══ */
var mediaSlides=[], mediaIndex=0, touchStartX=0;

function buildMediaSlides(item, variation){
    var slides=[], coverUrl, gallery, videoUrl;
    if(variation){
        coverUrl = variation.image_url || item.cover_url || '';
        gallery  = (variation.gallery && variation.gallery.length) ? variation.gallery : item.gallery;
        videoUrl = variation.video_url || item.video_url || '';
    } else {
        coverUrl = item.cover_url || '';
        gallery  = item.gallery || [];
        videoUrl = item.video_url || '';
    }
    if(DS.cover_image && coverUrl) slides.push({type:'image', url:coverUrl});
    if(DS.gallery && gallery && gallery.length){
        gallery.forEach(function(g){ if(g.url !== coverUrl) slides.push({type:'image', url:g.url}); });
    }
    if(DS.video && videoUrl) slides.push({type:'video', url:videoUrl});
    return slides;
}

function renderMedia(slides){
    mediaSlides = slides;
    mediaIndex  = 0;

    var section = document.getElementById('mediaSection');
    var dotsEl  = document.getElementById('mediaDots');

    if(!slides.length){
        section.style.display = 'none';
        section.innerHTML = '';
        dotsEl.style.display = 'none';
        dotsEl.innerHTML = '';
        return;
    }

    section.style.display = '';

    /* ✦ ساختار: media-frame (16:9 ثابت) → media-slider (absolute) → slides */
    var h = '<div class="media-frame">';

    /* دکمه بستن */
    h += '<button class="media-close" onclick="closeModal()"><i class="bi bi-x-lg"></i></button>';

    /* شمارنده */
    if(slides.length > 1){
        h += '<span class="media-counter" id="mediaCounter">' + toPersian(1) + ' / ' + toPersian(slides.length) + '</span>';
        h += '<div class="media-arrows">'
           + '<button class="media-arrow" onclick="slideMedia(1)"><i class="bi bi-chevron-right"></i></button>'
           + '<button class="media-arrow" onclick="slideMedia(-1)"><i class="bi bi-chevron-left"></i></button>'
           + '</div>';
    }

    /* اسلایدر */
    h += '<div class="media-slider" id="mediaSlider">';
    slides.forEach(function(s, i){
        if(s.type === 'video'){
            h += '<div class="media-slide" data-index="'+i+'">'
               + '<video src="'+esc(s.url)+'" preload="metadata" playsinline></video>'
               + '<div class="video-overlay" onclick="playVideo(this,event)"><i class="bi bi-play-circle-fill"></i></div>'
               + '</div>';
        } else {
            h += '<div class="media-slide" data-index="'+i+'"><img src="'+esc(s.url)+'" alt=""></div>';
        }
    });
    h += '</div>'; /* /media-slider */
    h += '</div>'; /* /media-frame */

    section.innerHTML = h;

    /* Dots */
    if(slides.length > 1){
        var dh = '';
        slides.forEach(function(s, i){
            dh += '<button class="media-dot' + (i===0?' active':'') + '" onclick="goToSlide('+i+')"></button>';
        });
        dotsEl.innerHTML = dh;
        dotsEl.style.display = '';
    } else {
        dotsEl.innerHTML = '';
        dotsEl.style.display = 'none';
    }

    /* Touch swipe */
    var slider = document.getElementById('mediaSlider');
    if(slider){
        slider.addEventListener('touchstart', function(e){ touchStartX = e.touches[0].clientX; }, {passive:true});
        slider.addEventListener('touchend', function(e){
            var diff = touchStartX - e.changedTouches[0].clientX;
            if(Math.abs(diff) > 40) slideMedia(diff > 0 ? -1 : 1);
        }, {passive:true});
    }
}

function goToSlide(idx){
    if(idx < 0 || idx >= mediaSlides.length) return;
    mediaIndex = idx;
    var slider = document.getElementById('mediaSlider');
    if(slider) slider.style.transform = 'translateX(' + (idx * 100) + '%)';
    document.querySelectorAll('.media-dot').forEach(function(d,i){ d.classList.toggle('active', i===idx); });
    var c = document.getElementById('mediaCounter');
    if(c) c.textContent = toPersian(idx+1) + ' / ' + toPersian(mediaSlides.length);
    /* pause all videos */
    document.querySelectorAll('.media-slide video').forEach(function(v){ v.pause(); });
}

function slideMedia(dir){
    var next = mediaIndex - dir;
    if(next < 0) next = mediaSlides.length - 1;
    if(next >= mediaSlides.length) next = 0;
    goToSlide(next);
}

function playVideo(overlay, e){
    e.stopPropagation();
    var video = overlay.parentElement.querySelector('video');
    if(!video) return;
    overlay.style.display = 'none';
    video.controls = true;
    video.play();
}

/* ═══ Show Item ═══ */
var currentItem = null, selectedVarIdx = -1;

function showItem(id){
    currentItem = ITEMS[id];
    if(!currentItem) return;
    selectedVarIdx = -1;

    /* رسانه */
    var slides = buildMediaSlides(currentItem, null);
    renderMedia(slides);

    /* تنوع‌ها */
    var varSel = document.getElementById('varSelector');
    if(currentItem.variations && currentItem.variations.length > 0){
        var vh = '<h4><i class="bi bi-diagram-3"></i> انتخاب تنوع</h4><div class="var-pills">';
        currentItem.variations.forEach(function(v, i){
            var thumb = (DS.cover_image && v.image_url) ? '<span class="vp-thumb"><img src="'+esc(v.image_url)+'"></span>' : '';
            var pl = DS.price ? '<span class="vp-price">'+v.final_price.toLocaleString()+' '+CURRENCY+'</span>' : '';
            vh += '<button class="var-pill" onclick="selectVariation('+i+')">'+thumb+'<span>'+esc(v.label)+'</span>'+pl+'</button>';
        });
        vh += '</div>';
        varSel.innerHTML = vh;
        varSel.style.display = '';
    } else {
        varSel.style.display = 'none';
        varSel.innerHTML = '';
    }

    /* بدنه */
    document.getElementById('modalBody').innerHTML = buildModalBody(currentItem, null, slides.length === 0);

    /* نمایش */
    document.getElementById('itemModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function selectVariation(idx){
    if(!currentItem) return;
    selectedVarIdx = idx;
    var v = currentItem.variations[idx];
    var slides = buildMediaSlides(currentItem, v);
    renderMedia(slides);
    document.querySelectorAll('.var-pill').forEach(function(p,i){ p.classList.toggle('active', i===idx); });
    document.getElementById('modalBody').innerHTML = buildModalBody(currentItem, v, slides.length === 0);
}

function buildModalBody(item, activeVar, showCloseBtn){
    var h = '';

    /* دکمه بستن وقتی عکس نداریم */
    if(showCloseBtn){
        h += '<div style="text-align:left;margin-bottom:6px">'
           + '<button onclick="closeModal()" style="background:var(--bg-card);border:1px solid var(--border);color:var(--text-muted);width:34px;height:34px;border-radius:50%;cursor:pointer;font-size:.9rem;display:inline-flex;align-items:center;justify-content:center">'
           + '<i class="bi bi-x-lg"></i></button></div>';
    }

    /* نام */
    h += '<h2 class="modal-item-name">' + esc(item.name) + '</h2>';

    /* توضیحات */
    if(DS.description && item.description)
        h += '<p class="modal-desc">' + esc(item.description) + '</p>';

    /* متا: کالری و زمان */
    var meta = [];
    if(DS.calories && item.calories) meta.push('<span class="meta-pill"><i class="bi bi-fire"></i>' + item.calories + ' کالری</span>');
    if(DS.prep_time && item.prep_time) meta.push('<span class="meta-pill"><i class="bi bi-clock"></i>' + item.prep_time + ' دقیقه</span>');
    if(meta.length) h += '<div class="meta-pills">' + meta.join('') + '</div>';

    /* ═══ قیمت ساده ═══ */
    if(DS.price && item.product_type === 'simple'){
        h += '<div class="detail-block"><h3><i class="bi bi-tag"></i>قیمت</h3>';
        if(item.discount_value > 0){
            var dl = item.discount_type==='percent' ? item.discount_value+'%' : item.discount_value.toLocaleString()+' '+CURRENCY;
            h += '<div class="simple-price">'
               + '<div class="original">' + item.price.toLocaleString() + ' ' + CURRENCY + '</div>'
               + '<div class="amount">' + item.final_price.toLocaleString() + ' <small>' + CURRENCY + '</small></div>'
               + '<span class="price-off" style="font-size:.72rem">' + dl + ' تخفیف</span></div>';
        } else {
            h += '<div class="simple-price"><div class="amount">' + item.price.toLocaleString() + ' <small>' + CURRENCY + '</small></div></div>';
        }
        h += '</div>';
    }

    /* ═══ تنوع‌ها (جدول قیمت) ═══ */
    if(DS.price && item.variations && item.variations.length){
        h += '<div class="detail-block"><h3><i class="bi bi-diagram-3"></i>تنوع‌ها</h3><div class="price-card">';
        item.variations.forEach(function(v){
            var hasDis = v.discount_value > 0;
            var discLabel = v.discount_type==='percent' ? v.discount_value+'%' : v.discount_value.toLocaleString()+' '+CURRENCY;
            var isAct = activeVar && activeVar === v;
            var hl = isAct ? ' style="background:rgba(129,140,248,.08)"' : '';
            h += '<div class="price-line"'+hl+'><span class="lbl">'+esc(v.label)+'</span><span style="display:flex;align-items:center;gap:6px">';
            if(hasDis) h += '<span class="off-badge">'+discLabel+'</span><span class="old">'+v.price.toLocaleString()+'</span>';
            h += '<span class="val">'+v.final_price.toLocaleString()+' '+CURRENCY+'</span></span></div>';
        });
        h += '</div></div>';
    }

    /* ═══ افزودنی‌ها ═══ */
    if(DS.price && item.extras && item.extras.length){
        h += '<div class="detail-block"><h3><i class="bi bi-plus-circle"></i>افزودنی‌ها</h3>';
        item.extras.forEach(function(e){
            h += '<div class="extra-line"><span>'+esc(e.name)+'</span><span class="ep">+'+e.price.toLocaleString()+' '+CURRENCY+'</span></div>';
        });
        h += '</div>';
    }

    /* ═══ مواد تشکیل‌دهنده ═══ */
    if(DS.ingredients && item.ingredients && item.ingredients.length){
        h += '<div class="detail-block"><h3><i class="bi bi-egg"></i>مواد تشکیل‌دهنده</h3><div class="chip-list">';
        item.ingredients.forEach(function(ig){ h += '<span class="chip">'+esc(ig.name)+'</span>'; });
        h += '</div></div>';
    }

    /* ═══ حساسیت‌زاها ═══ */
    if(DS.allergens && item.allergens && item.allergens.length){
        h += '<div class="detail-block"><h3><i class="bi bi-exclamation-triangle"></i>حساسیت‌زاها</h3><div class="chip-list">';
        item.allergens.forEach(function(a){ h += '<span class="chip allergen">'+esc(a.name)+'</span>'; });
        h += '</div></div>';
    }

    return h;
}

/* ═══ Close Modal ═══ */
function closeModal(e){
    if(e && e.target !== document.getElementById('itemModal')
       && !e.target.closest('.media-close')
       && !e.target.closest('[onclick*="closeModal"]')) return;
    document.getElementById('itemModal').classList.remove('show');
    document.body.style.overflow = '';
    document.querySelectorAll('.media-slide video').forEach(function(v){ v.pause(); });
}

/* ═══ Category scroll & highlight ═══ */
document.querySelectorAll('#catNav a').forEach(function(a){
    a.addEventListener('click', function(e){
        e.preventDefault();
        var t = document.querySelector(a.getAttribute('href'));
        if(t){
            var hh = document.getElementById('catNav')?.offsetHeight || 48;
            window.scrollTo({top: t.offsetTop - hh - 8, behavior:'smooth'});
        }
        document.querySelectorAll('#catNav a').forEach(function(x){ x.classList.remove('active'); });
        a.classList.add('active');
    });
});

var catNav = document.getElementById('catNav');
if(catNav){
    var obs = new IntersectionObserver(function(entries){
        entries.forEach(function(en){
            if(en.isIntersecting){
                var id = en.target.id;
                document.querySelectorAll('#catNav a').forEach(function(a){
                    a.classList.toggle('active', a.getAttribute('href') === '#'+id);
                });
                var al = document.querySelector('#catNav a[href="#'+id+'"]');
                if(al) al.scrollIntoView({behavior:'smooth', block:'nearest', inline:'center'});
            }
        });
    }, {rootMargin:'-100px 0px -60% 0px', threshold:0});
    document.querySelectorAll('.cat-section').forEach(function(s){ obs.observe(s); });
}

/* ═══ Search ═══ */
document.getElementById('searchInput')?.addEventListener('input', function(){
    var q = this.value.trim().toLowerCase();
    document.querySelectorAll('.item-card').forEach(function(c){
        c.style.display = !q || c.dataset.search.includes(q) ? '' : 'none';
    });
    document.querySelectorAll('.cat-section').forEach(function(s){
        s.style.display = s.querySelectorAll('.item-card:not([style*="display: none"])').length ? '' : 'none';
    });
});
</script>
</body>
</html>
