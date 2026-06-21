<?php
session_start();
require_once "../config/database.php";
$db = Database::getConnection();

$categories = $db->query("SELECT * FROM categories ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

$sql      = "SELECT produits.*, categories.nom AS categorie, categories.id AS cat_id
             FROM produits
             LEFT JOIN categories ON produits.categorie_id = categories.id
             ORDER BY produits.categorie_id, produits.prix";
$produits = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$maxPrice = $produits ? (int)ceil(max(array_column($produits, 'prix')) / 500) * 500 : 25000;
$minPrice = $produits ? (int)floor(min(array_column($produits, 'prix')) / 500) * 500 : 0;

// Trending / bestsellers / hot deals
$trending    = $db->query("SELECT p.* FROM featured_products fp JOIN produits p ON p.id=fp.product_id WHERE fp.type='trending'    LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
$bestsellers = $db->query("SELECT p.* FROM featured_products fp JOIN produits p ON p.id=fp.product_id WHERE fp.type='bestseller'  LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
$hotDeals    = $db->query("SELECT p.* FROM featured_products fp JOIN produits p ON p.id=fp.product_id WHERE fp.type='hot_deal'    LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);

// Fallback: use top-priced for trending, lowest priced for hot deals
if (empty($trending))    $trending    = $db->query("SELECT * FROM produits WHERE stock>0 ORDER BY prix DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
if (empty($bestsellers)) $bestsellers = $db->query("SELECT * FROM produits WHERE stock>0 ORDER BY RAND() LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
if (empty($hotDeals))    $hotDeals    = $db->query("SELECT * FROM produits WHERE stock>0 ORDER BY prix ASC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);

// Recently viewed
$userId = $_SESSION['user_id'] ?? null;
$sessId = session_id();
$recentlyViewed = [];
try {
    if ($userId) {
        $rvs = $db->prepare("SELECT p.* FROM recently_viewed rv JOIN produits p ON p.id=rv.product_id WHERE rv.user_id=? ORDER BY rv.viewed_at DESC LIMIT 5");
        $rvs->execute([$userId]);
    } else {
        $rvs = $db->prepare("SELECT p.* FROM recently_viewed rv JOIN produits p ON p.id=rv.product_id WHERE rv.session_id=? ORDER BY rv.viewed_at DESC LIMIT 5");
        $rvs->execute([$sessId]);
    }
    $recentlyViewed = $rvs->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Wishlist ids for current user
$wishlistIds = [];
if ($userId) {
    $ws = $db->prepare("SELECT product_id FROM wishlist WHERE user_id=?");
    $ws->execute([$userId]);
    $wishlistIds = array_column($ws->fetchAll(PDO::FETCH_ASSOC), 'product_id');
}

// Active flash sale
$flashOffer = $db->query("SELECT * FROM offers WHERE is_active=1 AND type='flash_sale' AND (ends_at IS NULL OR ends_at>NOW()) ORDER BY discount_percent DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

// Avg ratings per product (map id → avg)
$ratingsMap = [];
try {
    $ratingRows = $db->query("SELECT product_id, ROUND(AVG(rating),1) AS avg_r, COUNT(*) AS cnt FROM product_reviews GROUP BY product_id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($ratingRows as $r) $ratingsMap[$r['product_id']] = $r;
} catch (Exception $e) {}
?>

<?php include "layout/header.php"; ?>

<style>
/* Wishlist btn on card */
.wl-btn {
    position: absolute; top: 10px; right: 10px;
    width: 32px; height: 32px; border-radius: 50%;
    background: rgba(11,15,26,.8); backdrop-filter: blur(6px);
    border: 1px solid rgba(255,255,255,.12);
    color: #64748b; font-size: 16px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; transition: .2s; z-index: 5;
}
.wl-btn:hover, .wl-btn.active { color: #e040fb; border-color: rgba(224,64,251,.45); background: rgba(224,64,251,.08); }
.product-card { position: relative; }

/* Compare checkbox on card */
.cmp-card-cb { position:absolute;top:10px;left:10px;z-index:5; }
.cmp-card-cb input { width:16px;height:16px;accent-color:#38bdf8;cursor:pointer; }

/* Stars on card */
.card-stars  { display:flex;gap:2px;margin:4px 0; }
.card-star   { font-size:12px;color:#334155; }
.card-star.f { color:#f59e0b; }
.card-cnt    { font-size:11px;color:#475569; }

/* Feature sections */
.feat-section       { padding: 40px 7vw 0; }
.feat-section h2    { font-size: 20px; font-weight: 800; color: white; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.feat-section-grid  { display: grid; grid-template-columns: repeat(auto-fill,minmax(200px,1fr)); gap: 16px; margin-bottom: 8px; }
.feat-card          {
    background: linear-gradient(180deg,#111827,#0d1424);
    border: 1px solid rgba(255,255,255,.07);
    border-radius: 16px; overflow: hidden; position: relative;
    transition: .25s;
}
.feat-card:hover    { border-color: rgba(56,189,248,.3); transform: translateY(-3px); box-shadow: 0 12px 30px rgba(0,0,0,.35); }
.feat-card img      { width:100%;height:130px;object-fit:contain;padding:16px;background:#0d1424; }
.feat-card-body     { padding: 12px 14px; }
.feat-card-body h3  { font-size: 13px; font-weight: 700; color: white; margin-bottom: 4px; line-height: 1.3; }
.feat-card-body .price { font-size: 16px; font-weight: 800; color: #38bdf8; }
.feat-type-badge    { position:absolute;top:8px;left:8px;font-size:9px;font-weight:700;padding:2px 8px;border-radius:20px;text-transform:uppercase;letter-spacing:.5px; }
.badge-trending     { background:rgba(239,68,68,.2);color:#fca5a5;border:1px solid rgba(239,68,68,.3); }
.badge-bestseller   { background:rgba(245,158,11,.15);color:#fbbf24;border:1px solid rgba(245,158,11,.3); }
.badge-hot          { background:rgba(224,64,251,.15);color:#f0abfc;border:1px solid rgba(224,64,251,.3); }

/* Flash sale bar */
.flash-bar {
    background: linear-gradient(135deg, rgba(239,68,68,.15), rgba(245,158,11,.1));
    border: 1px solid rgba(245,158,11,.3);
    border-radius: 14px; padding: 14px 20px;
    display: flex; align-items: center; justify-content: space-between;
    margin: 0 7vw 32px; flex-wrap: wrap; gap: 12px;
}
.flash-title  { font-size: 15px; font-weight: 800; color: white; }
.flash-timer  { font-family: 'Orbitron', sans-serif; font-size: 20px; font-weight: 900; color: #f59e0b; letter-spacing: 2px; }
.flash-cta    { font-size: 12px; font-weight: 700; color: #38bdf8; background: rgba(56,189,248,.08); border: 1px solid rgba(56,189,248,.25); padding: 7px 16px; border-radius: 20px; text-decoration: none; white-space: nowrap; }

/* Compare float bar */
#compareFloatBar {
    display: none; position: fixed; bottom: 24px; left: 50%;
    transform: translateX(-50%);
    background: rgba(13,17,32,.95); backdrop-filter: blur(14px);
    border: 1px solid rgba(56,189,248,.3);
    border-radius: 50px; padding: 10px 20px;
    z-index: 600; white-space: nowrap;
    box-shadow: 0 8px 30px rgba(0,0,0,.5);
    display: flex; gap: 12px; align-items: center;
    font-size: 13px; color: #94a3b8;
}

/* Recently viewed */
.rv-section { padding: 0 7vw 40px; }
.rv-section h2 { font-size: 20px; font-weight: 800; color: white; margin-bottom: 16px; }
.rv-scroll {
    display: flex; gap: 14px; overflow-x: auto; padding-bottom: 8px;
}
.rv-scroll::-webkit-scrollbar { height: 4px; }
.rv-scroll::-webkit-scrollbar-thumb { background: rgba(168,85,247,.4); border-radius: 2px; }
.rv-item {
    min-width: 140px; background: #0d1424;
    border: 1px solid rgba(255,255,255,.07); border-radius: 14px;
    overflow: hidden; flex-shrink: 0; text-decoration: none; transition: .25s;
}
.rv-item:hover { border-color: rgba(56,189,248,.3); transform: translateY(-2px); }
.rv-item img   { width:100%;height:100px;object-fit:contain;padding:12px;background:#080c18; }
.rv-item-body  { padding: 8px 10px; }
.rv-item-name  { font-size: 12px; color: white; font-weight: 600; line-height: 1.3; margin-bottom: 4px; }
.rv-item-price { font-size: 13px; font-weight: 800; color: #38bdf8; }
</style>

<!-- ── FLASH SALE BAR ── -->
<?php if ($flashOffer): ?>
<?php
$endsAt = $flashOffer['ends_at'] ? strtotime($flashOffer['ends_at']) - time() : 0;
?>
<div class="flash-bar">
    <div>
        <div class="flash-title">⚡ <?= htmlspecialchars($flashOffer['title']) ?></div>
        <?php if ($flashOffer['description']): ?>
        <div style="font-size:12px;color:#64748b;margin-top:2px;"><?= htmlspecialchars($flashOffer['description']) ?></div>
        <?php endif; ?>
    </div>
    <?php if ($flashOffer['ends_at']): ?>
    <div>
        <div style="font-size:10px;color:#64748b;text-transform:uppercase;letter-spacing:1px;margin-bottom:3px;">Expire dans</div>
        <div class="flash-timer" id="flashTimer">--:--:--</div>
    </div>
    <script>
    (function(){
        let total = <?= $endsAt ?>;
        const el  = document.getElementById('flashTimer');
        function tick(){
            if(total<=0){el.textContent='Expiré';return;}
            const h=Math.floor(total/3600), m=Math.floor((total%3600)/60), s=total%60;
            el.textContent = String(h).padStart(2,'0')+':'+String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');
            total--;
        }
        tick(); setInterval(tick,1000);
    })();
    </script>
    <?php endif; ?>
    <a href="#productGrid" class="flash-cta">Voir les produits →</a>
</div>
<?php endif; ?>

<!-- ── TRENDING ── -->
<?php if ($trending): ?>
<div class="feat-section">
    <h2>🔥 Tendances du moment</h2>
    <div class="feat-section-grid">
        <?php foreach ($trending as $tp): ?>
        <a href="product_details.php?id=<?= $tp['id'] ?>" style="text-decoration:none;" class="feat-card reveal">
            <span class="feat-type-badge badge-trending">🔥 Tendance</span>
            <img src="/pcbuilding/public/images/produits/<?= htmlspecialchars($tp['image']) ?>"
                 alt="<?= htmlspecialchars($tp['nom']) ?>"
                 onerror="this.style.padding='20px';this.onerror=null">
            <div class="feat-card-body">
                <h3><?= htmlspecialchars(mb_strimwidth($tp['nom'],0,40,'…')) ?></h3>
                <span class="price"><?= number_format((float)$tp['prix'],0,',',' ') ?> DH</span>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- ── BEST SELLERS ── -->
<?php if ($bestsellers): ?>
<div class="feat-section">
    <h2>🏆 Best Sellers</h2>
    <div class="feat-section-grid">
        <?php foreach ($bestsellers as $bp): ?>
        <a href="product_details.php?id=<?= $bp['id'] ?>" style="text-decoration:none;" class="feat-card reveal">
            <span class="feat-type-badge badge-bestseller">🏆 Best Seller</span>
            <img src="/pcbuilding/public/images/produits/<?= htmlspecialchars($bp['image']) ?>"
                 alt="<?= htmlspecialchars($bp['nom']) ?>"
                 onerror="this.style.padding='20px';this.onerror=null">
            <div class="feat-card-body">
                <h3><?= htmlspecialchars(mb_strimwidth($bp['nom'],0,40,'…')) ?></h3>
                <span class="price"><?= number_format((float)$bp['prix'],0,',',' ') ?> DH</span>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- ── HOT DEALS ── -->
<?php if ($hotDeals): ?>
<div class="feat-section">
    <h2>💥 Hot Deals</h2>
    <div class="feat-section-grid">
        <?php foreach ($hotDeals as $hd): ?>
        <a href="product_details.php?id=<?= $hd['id'] ?>" style="text-decoration:none;" class="feat-card reveal">
            <span class="feat-type-badge badge-hot">💥 Hot Deal</span>
            <img src="/pcbuilding/public/images/produits/<?= htmlspecialchars($hd['image']) ?>"
                 alt="<?= htmlspecialchars($hd['nom']) ?>"
                 onerror="this.style.padding='20px';this.onerror=null">
            <div class="feat-card-body">
                <h3><?= htmlspecialchars(mb_strimwidth($hd['nom'],0,40,'…')) ?></h3>
                <span class="price"><?= number_format((float)$hd['prix'],0,',',' ') ?> DH</span>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<section class="products">

    <div class="products-header reveal">
        <h1>Nos Produits</h1>
        <span class="result-count"><span id="resultCount"><?= count($produits) ?></span> produit(s)</span>
    </div>

    <!-- ── CATEGORY PILLS ── -->
    <div class="cat-pills reveal">
        <button class="cat-pill active" data-cat="all">
            <span class="pill-dot"></span> Tout
        </button>
        <?php foreach ($categories as $cat): ?>
        <button class="cat-pill" data-cat="<?= $cat['id'] ?>">
            <span class="pill-dot"></span>
            <?= htmlspecialchars($cat['nom']) ?>
        </button>
        <?php endforeach; ?>
    </div>

    <!-- ── FILTERS ROW ── -->
    <div class="filter-row reveal">

        <div class="filter-search-wrap">
            <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
            </svg>
            <input type="text" id="liveSearch" placeholder="Rechercher un produit..." class="filter-search-input">
        </div>

        <div class="price-filter">
            <div class="price-filter-header">
                <span class="price-filter-label">Prix</span>
                <span class="price-filter-range">
                    <strong id="lblMin"><?= $minPrice ?></strong> — <strong id="lblMax"><?= $maxPrice ?></strong> DH
                </span>
            </div>
            <div class="slider-wrap">
                <div class="slider-track">
                    <div class="slider-fill" id="sliderFill"></div>
                </div>
                <input type="range" id="sliderMin" class="thumb"
                       min="<?= $minPrice ?>" max="<?= $maxPrice ?>"
                       value="<?= $minPrice ?>" step="100">
                <input type="range" id="sliderMax" class="thumb"
                       min="<?= $minPrice ?>" max="<?= $maxPrice ?>"
                       value="<?= $maxPrice ?>" step="100">
            </div>
        </div>

        <div class="sort-wrap">
            <select id="sortSelect" class="sort-select">
                <option value="default">Trier par défaut</option>
                <option value="price-asc">Prix croissant</option>
                <option value="price-desc">Prix décroissant</option>
                <option value="name-asc">Nom A→Z</option>
                <option value="rating">Mieux notés</option>
            </select>
        </div>

    </div>

    <!-- ── NO RESULTS ── -->
    <p class="no-results" id="noResults" style="display:none">Aucun produit trouvé pour ces critères.</p>

    <!-- ── GRID ── -->
    <div class="product-grid" id="productGrid">

        <?php foreach ($produits as $p):
            $avgR = $ratingsMap[$p['id']]['avg_r'] ?? 0;
            $cntR = $ratingsMap[$p['id']]['cnt']  ?? 0;
            $inWl = in_array($p['id'], $wishlistIds);
        ?>
        <div class="product-card reveal"
             data-cat="<?= $p['cat_id'] ?>"
             data-price="<?= $p['prix'] ?>"
             data-name="<?= htmlspecialchars(mb_strtolower($p['nom'])) ?>"
             data-rating="<?= $avgR ?>">

            <!-- Compare checkbox -->
            <label class="cmp-card-cb" title="Comparer">
                <input type="checkbox" class="cmp-cb" data-id="<?= $p['id'] ?>" onchange="updateCompare()">
            </label>

            <!-- Wishlist button -->
            <?php if ($userId): ?>
            <button class="wl-btn <?= $inWl ? 'active' : '' ?>"
                    data-id="<?= $p['id'] ?>"
                    onclick="event.preventDefault();toggleWL(<?= $p['id'] ?>, this)"
                    title="Liste de souhaits">
                <?= $inWl ? '♥' : '♡' ?>
            </button>
            <?php endif; ?>

            <img src="/pcbuilding/public/images/produits/<?= htmlspecialchars($p['image']) ?>"
                 alt="<?= htmlspecialchars($p['nom']) ?>"
                 loading="lazy"
                 onerror="this.style.background='#1e293b';this.style.padding='40px';this.onerror=null">

            <h3><?= htmlspecialchars($p['nom']) ?></h3>

            <?php if ($avgR > 0): ?>
            <div style="display:flex;align-items:center;gap:5px;margin:2px 0 6px;">
                <div class="card-stars">
                    <?php for ($s=1;$s<=5;$s++): ?>
                    <span class="card-star <?= $s<=$avgR?'f':'' ?>">★</span>
                    <?php endfor; ?>
                </div>
                <span class="card-cnt">(<?= $cntR ?>)</span>
            </div>
            <?php endif; ?>

            <p><?= htmlspecialchars($p['description']) ?></p>

            <span class="category"><?= htmlspecialchars($p['categorie']) ?></span>

            <h4><?= number_format((float)$p['prix'], 0, ',', ' ') ?> DH</h4>

            <a href="product_details.php?id=<?= $p['id'] ?>" class="btn">Voir détails</a>

        </div>
        <?php endforeach; ?>

    </div>

</section>

<!-- ── RECENTLY VIEWED ── -->
<?php if ($recentlyViewed): ?>
<div class="rv-section">
    <h2>👁️ Vus récemment</h2>
    <div class="rv-scroll">
        <?php foreach ($recentlyViewed as $rv): ?>
        <a href="product_details.php?id=<?= $rv['id'] ?>" class="rv-item">
            <img src="/pcbuilding/public/images/produits/<?= htmlspecialchars($rv['image']) ?>"
                 alt="<?= htmlspecialchars($rv['nom']) ?>"
                 onerror="this.style.padding='12px';this.onerror=null">
            <div class="rv-item-body">
                <div class="rv-item-name"><?= htmlspecialchars(mb_strimwidth($rv['nom'],0,35,'…')) ?></div>
                <div class="rv-item-price"><?= number_format((float)$rv['prix'],0,',',' ') ?> DH</div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- ── COMPARE FLOAT BAR ── -->
<div id="compareFloatBar" style="display:none;position:fixed;bottom:24px;left:50%;transform:translateX(-50%);background:rgba(13,17,32,.95);backdrop-filter:blur(14px);border:1px solid rgba(56,189,248,.3);border-radius:50px;padding:10px 20px;z-index:600;box-shadow:0 8px 30px rgba(0,0,0,.5);display:flex;gap:12px;align-items:center;font-size:13px;color:#94a3b8;white-space:nowrap;">
    <span id="compareCnt">0</span> produit(s) sélectionné(s)
    <a id="compareBtn" href="#" class="btn" style="padding:8px 18px;font-size:12px;">Comparer →</a>
    <button onclick="clearCompare()" style="background:none;border:none;color:#64748b;cursor:pointer;font-size:16px;">✕</button>
</div>

<script>
const PRICE_MIN = <?= $minPrice ?>;
const PRICE_MAX = <?= $maxPrice ?>;

const cards      = [...document.querySelectorAll('.product-card')];
const grid       = document.getElementById('productGrid');
const noResults  = document.getElementById('noResults');
const countEl    = document.getElementById('resultCount');
const searchEl   = document.getElementById('liveSearch');
const sliderMin  = document.getElementById('sliderMin');
const sliderMax  = document.getElementById('sliderMax');
const fill       = document.getElementById('sliderFill');
const lblMin     = document.getElementById('lblMin');
const lblMax     = document.getElementById('lblMax');
const sortSel    = document.getElementById('sortSelect');

let activeCat    = 'all';
let compareIds   = JSON.parse(localStorage.getItem('compareIds') || '[]');

// ── CATEGORY PILLS ──
document.querySelectorAll('.cat-pill').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.cat-pill').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        activeCat = btn.dataset.cat;
        filterAndSort();
    });
});

// ── PRICE SLIDER ──
function updateFill() {
    const min  = parseInt(sliderMin.value);
    const max  = parseInt(sliderMax.value);
    const pMin = ((min - PRICE_MIN) / (PRICE_MAX - PRICE_MIN)) * 100;
    const pMax = ((max - PRICE_MIN) / (PRICE_MAX - PRICE_MIN)) * 100;
    fill.style.left  = pMin + '%';
    fill.style.width = (pMax - pMin) + '%';
    lblMin.textContent = min.toLocaleString('fr-FR');
    lblMax.textContent = max.toLocaleString('fr-FR');
}

sliderMin.addEventListener('input', () => {
    if (parseInt(sliderMin.value) > parseInt(sliderMax.value) - 100)
        sliderMin.value = parseInt(sliderMax.value) - 100;
    updateFill(); filterAndSort();
});

sliderMax.addEventListener('input', () => {
    if (parseInt(sliderMax.value) < parseInt(sliderMin.value) + 100)
        sliderMax.value = parseInt(sliderMin.value) + 100;
    updateFill(); filterAndSort();
});

searchEl.addEventListener('input', () => filterAndSort());
sortSel.addEventListener('change', () => filterAndSort());

function filterAndSort() {
    const search   = searchEl.value.toLowerCase().trim();
    const minP     = parseInt(sliderMin.value);
    const maxP     = parseInt(sliderMax.value);
    const sortMode = sortSel.value;

    const visible = cards.filter(card => {
        const matchCat    = activeCat === 'all' || card.dataset.cat === activeCat;
        const matchPrice  = parseFloat(card.dataset.price) >= minP && parseFloat(card.dataset.price) <= maxP;
        const matchSearch = card.dataset.name.includes(search);
        const show = matchCat && matchPrice && matchSearch;
        card.classList.toggle('card-hidden', !show);
        return show;
    });

    const sortFns = {
        'price-asc':  (a,b) => parseFloat(a.dataset.price)-parseFloat(b.dataset.price),
        'price-desc': (a,b) => parseFloat(b.dataset.price)-parseFloat(a.dataset.price),
        'name-asc':   (a,b) => a.dataset.name.localeCompare(b.dataset.name),
        'rating':     (a,b) => parseFloat(b.dataset.rating||0)-parseFloat(a.dataset.rating||0),
        'default':    ()    => 0,
    };
    visible.sort(sortFns[sortMode]||sortFns.default).forEach(c=>grid.appendChild(c));

    countEl.textContent = visible.length;
    noResults.style.display = visible.length===0 ? 'block' : 'none';
}

updateFill();

// ── WISHLIST ──
function toggleWL(productId, btn) {
    const fd = new FormData();
    fd.append('product_id', productId);
    fetch('/pcbuilding/api/wishlist.php', {method:'POST',body:fd})
        .then(r=>r.json())
        .then(d=>{
            if (!d.ok) { if(d.error==='not_logged_in') window.location='/pcbuilding/views/login.php'; return; }
            if (d.action==='added')   { btn.innerHTML='♥'; btn.classList.add('active'); }
            else                      { btn.innerHTML='♡'; btn.classList.remove('active'); }
        });
}

// ── COMPARE ──
function updateCompare() {
    compareIds = [...document.querySelectorAll('.cmp-cb:checked')].map(cb=>parseInt(cb.dataset.id));
    compareIds = [...new Set(compareIds)].slice(0,4);
    localStorage.setItem('compareIds', JSON.stringify(compareIds));
    const bar = document.getElementById('compareFloatBar');
    document.getElementById('compareCnt').textContent = compareIds.length;
    document.getElementById('compareBtn').href = '/pcbuilding/views/compare.php?ids='+compareIds.join(',');
    bar.style.display = compareIds.length>=2 ? 'flex' : 'none';
}

function clearCompare() {
    compareIds = [];
    localStorage.removeItem('compareIds');
    document.querySelectorAll('.cmp-cb').forEach(cb=>cb.checked=false);
    document.getElementById('compareFloatBar').style.display='none';
}

// Restore compare state from localStorage
compareIds.forEach(id=>{
    const cb = document.querySelector(`.cmp-cb[data-id="${id}"]`);
    if(cb) cb.checked=true;
});
updateCompare();
</script>

<?php include "layout/footer.php"; ?>
