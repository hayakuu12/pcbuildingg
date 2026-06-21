<?php
session_start();
require_once "../config/database.php";

$db = Database::getConnection();

if (!isset($_GET['id'])) {
    die("Produit introuvable");
}

$id = intval($_GET['id']);

$sql = "SELECT produits.*, categories.nom AS categorie
        FROM produits
        LEFT JOIN categories
        ON produits.categorie_id = categories.id
        WHERE produits.id = ?";

$stmt = $db->prepare($sql);
$stmt->execute([$id]);
$produit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produit) {
    die("Produit inexistant");
}

// Track recently viewed
$userId = $_SESSION['user_id'] ?? null;
$sessId = session_id();
try {
    if ($userId) {
        $db->prepare("DELETE FROM recently_viewed WHERE user_id=? AND product_id=?")->execute([$userId, $id]);
        $db->prepare("INSERT INTO recently_viewed (user_id, product_id) VALUES (?,?)")->execute([$userId, $id]);
    } else {
        $db->prepare("DELETE FROM recently_viewed WHERE session_id=? AND product_id=?")->execute([$sessId, $id]);
        $db->prepare("INSERT INTO recently_viewed (session_id, product_id) VALUES (?,?)")->execute([$sessId, $id]);
    }
} catch (Exception $e) {}

// Load reviews + avg rating
$reviewStmt = $db->prepare("SELECT r.*, u.nom, u.prenom FROM product_reviews r JOIN utilisateurs u ON u.id=r.user_id WHERE r.product_id=? ORDER BY r.created_at DESC");
$reviewStmt->execute([$id]);
$reviews = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);
$avgRating = count($reviews) ? round(array_sum(array_column($reviews,'rating'))/count($reviews),1) : 0;

// Check wishlist
$inWishlist = false;
if ($userId) {
    $ws = $db->prepare("SELECT id FROM wishlist WHERE user_id=? AND product_id=?");
    $ws->execute([$userId, $id]);
    $inWishlist = (bool)$ws->fetch();
}

// Related products (same category, different id)
$relStmt = $db->prepare("SELECT * FROM produits WHERE categorie_id=? AND id!=? ORDER BY RAND() LIMIT 4");
$relStmt->execute([$produit['categorie_id'], $id]);
$related = $relStmt->fetchAll(PDO::FETCH_ASSOC);

// Active offer for this product
$offerStmt = $db->prepare("SELECT * FROM offers WHERE is_active=1 AND (product_id=? OR product_id IS NULL) AND (ends_at IS NULL OR ends_at > NOW()) ORDER BY discount_percent DESC LIMIT 1");
$offerStmt->execute([$id]);
$offer = $offerStmt->fetch(PDO::FETCH_ASSOC);

$discountedPrice = $offer && $offer['discount_percent'] > 0
    ? $produit['prix'] * (1 - $offer['discount_percent'] / 100)
    : null;
?>

<?php include "layout/header.php"; ?>

<style>
.details-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 48px;
    padding: 60px 7vw 40px;
    max-width: 1200px;
    margin: 0 auto;
}
.details-image {
    background: linear-gradient(180deg, #111827, #0d1424);
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 20px;
    padding: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}
.details-image img { max-width: 100%; max-height: 320px; object-fit: contain; }
.details-info { display: flex; flex-direction: column; gap: 16px; padding: 8px 0; }
.details-info .categorie {
    font-size: 11px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase;
    color: #a855f7; background: rgba(168,85,247,.1); border: 1px solid rgba(168,85,247,.25);
    padding: 4px 12px; border-radius: 20px; display: inline-block;
}
.details-info h1 { font-size: 26px; font-weight: 800; color: white; line-height: 1.2; }
.details-info p  { color: #94a3b8; font-size: 15px; line-height: 1.7; }
.price-block { display: flex; align-items: baseline; gap: 12px; }
.price-main  { font-size: 32px; font-weight: 900; color: #38bdf8; }
.price-old   { font-size: 18px; color: #475569; text-decoration: line-through; }
.offer-badge { font-size: 11px; font-weight: 700; background: rgba(239,68,68,.15); color: #fca5a5; border: 1px solid rgba(239,68,68,.3); padding: 3px 10px; border-radius: 20px; }
.stock-badge { font-size: 13px; font-weight: 600; }
.stock-ok    { color: #34d399; }
.stock-out   { color: #fca5a5; }
.details-actions { display: flex; gap: 12px; flex-wrap: wrap; }
.details-actions .btn { padding: 13px 24px; }
.btn-wish { background: transparent; border: 1px solid rgba(255,255,255,.15); color: #94a3b8; padding: 13px 20px; border-radius: 12px; cursor: pointer; font-size: 20px; transition: .25s; }
.btn-wish:hover, .btn-wish.active { border-color: rgba(224,64,251,.5); color: #e040fb; background: rgba(224,64,251,.06); }
.btn-cmp  { background: rgba(56,189,248,.06); border: 1px solid rgba(56,189,248,.2); color: #38bdf8; padding: 13px 18px; border-radius: 12px; cursor: pointer; font-size: 13px; font-weight: 700; transition: .25s; text-decoration: none; white-space: nowrap; }
.btn-cmp:hover { background: rgba(56,189,248,.12); }

/* Stars */
.stars-row    { display: flex; align-items: center; gap: 8px; }
.stars        { display: flex; gap: 3px; }
.star         { font-size: 18px; cursor: pointer; color: #334155; transition: .2s; }
.star.filled  { color: #f59e0b; }
.star:hover, .star.hover { color: #fbbf24; }
.avg-label    { font-size: 13px; color: #64748b; }

/* Reviews section */
.reviews-section { padding: 40px 7vw; max-width: 1200px; margin: 0 auto; }
.reviews-section h2 { font-size: 20px; font-weight: 800; color: white; margin-bottom: 24px; }
.review-form { background: #0d1424; border: 1px solid rgba(255,255,255,.07); border-radius: 16px; padding: 24px; margin-bottom: 28px; }
.review-form textarea { width: 100%; background: #111827; border: 1px solid rgba(255,255,255,.1); border-radius: 10px; padding: 12px 14px; color: white; font-size: 14px; resize: vertical; min-height: 100px; font-family: inherit; }
.review-card { background: #0d1424; border: 1px solid rgba(255,255,255,.07); border-radius: 14px; padding: 18px 20px; margin-bottom: 12px; }
.rc-header   { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
.rc-author   { font-size: 13px; font-weight: 700; color: white; }
.rc-date     { font-size: 11px; color: #334155; }
.rc-text     { font-size: 14px; color: #94a3b8; line-height: 1.6; }

/* Related products */
.related-section { padding: 20px 7vw 60px; max-width: 1200px; margin: 0 auto; }
.related-section h2 { font-size: 20px; font-weight: 800; color: white; margin-bottom: 20px; }

/* Offer banner on detail */
.offer-strip {
    background: linear-gradient(135deg, rgba(239,68,68,.15), rgba(245,158,11,.1));
    border: 1px solid rgba(245,158,11,.3);
    border-radius: 10px;
    padding: 10px 16px;
    font-size: 13px; font-weight: 700;
    color: #fbbf24;
    display: flex; align-items: center; gap: 8px;
}

/* Compare checkbox */
.cmp-wrap { display: flex; align-items: center; gap: 8px; padding: 10px 14px; background: rgba(56,189,248,.04); border: 1px solid rgba(56,189,248,.12); border-radius: 10px; cursor: pointer; }
.cmp-wrap input { width: 16px; height: 16px; accent-color: #38bdf8; cursor: pointer; }
.cmp-wrap label { font-size: 13px; color: #64748b; cursor: pointer; }

@media(max-width:760px) {
    .details-container { grid-template-columns: 1fr; padding: 30px 5vw; }
}
</style>

<div class="details-container">

    <div class="details-image">
        <?php if ($offer && $offer['badge_label']): ?>
        <span style="position:absolute;top:14px;left:14px;background:rgba(239,68,68,.9);color:white;font-size:11px;font-weight:800;padding:4px 12px;border-radius:20px;"><?= htmlspecialchars($offer['badge_label']) ?></span>
        <?php endif; ?>
        <img src="../public/images/produits/<?= htmlspecialchars($produit['image']) ?>"
             alt="<?= htmlspecialchars($produit['nom']) ?>"
             onerror="this.style.background='#1e293b';this.style.padding='40px';this.onerror=null">
    </div>

    <div class="details-info">

        <span class="categorie"><?= htmlspecialchars($produit['categorie']) ?></span>

        <h1><?= htmlspecialchars($produit['nom']) ?></h1>

        <!-- Stars -->
        <div class="stars-row">
            <div class="stars" id="displayStars">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                <span class="star <?= $s <= round($avgRating) ? 'filled' : '' ?>">★</span>
                <?php endfor; ?>
            </div>
            <span class="avg-label"><?= $avgRating ? $avgRating . '/5' : 'Aucun avis' ?> (<?= count($reviews) ?>)</span>
        </div>

        <p><?= htmlspecialchars($produit['description']) ?></p>

        <?php if ($offer && $offer['discount_percent'] > 0): ?>
        <div class="offer-strip">
            🔥 <?= htmlspecialchars($offer['title']) ?> — <?= $offer['discount_percent'] ?>% de remise
            <?php if ($offer['ends_at']): ?>
            · Expire le <?= date('d/m/Y H:i', strtotime($offer['ends_at'])) ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="price-block">
            <?php if ($discountedPrice): ?>
            <span class="price-main"><?= number_format($discountedPrice, 0, ',', ' ') ?> DH</span>
            <span class="price-old"><?= number_format((float)$produit['prix'], 0, ',', ' ') ?> DH</span>
            <span class="offer-badge">-<?= $offer['discount_percent'] ?>%</span>
            <?php else: ?>
            <span class="price-main"><?= number_format((float)$produit['prix'], 0, ',', ' ') ?> DH</span>
            <?php endif; ?>
        </div>

        <p class="stock-badge <?= $produit['stock'] > 0 ? 'stock-ok' : 'stock-out' ?>">
            <?= $produit['stock'] > 0 ? '✓ En stock (' . $produit['stock'] . ' unités)' : '✗ Rupture de stock' ?>
        </p>

        <!-- Compare checkbox -->
        <div class="cmp-wrap" onclick="toggleCompare(<?= $produit['id'] ?>, this)">
            <input type="checkbox" id="cmpCheck" onclick="event.stopPropagation()">
            <label for="cmpCheck">Ajouter à la comparaison</label>
            <span id="cmpGoLink" style="display:none;margin-left:auto;"><a href="" id="cmpLink" class="btn-cmp" style="padding:6px 12px;font-size:11px;">Comparer →</a></span>
        </div>

        <div class="details-actions">
            <?php if ($produit['stock'] > 0): ?>
            <a href="cart.php?action=add&id=<?= $produit['id'] ?>" class="btn">Ajouter au panier</a>
            <?php endif; ?>

            <?php if ($userId): ?>
            <button id="wishBtn" class="btn-wish <?= $inWishlist ? 'active' : '' ?>"
                    onclick="toggleWishlist(<?= $produit['id'] ?>)"
                    title="<?= $inWishlist ? 'Retirer de la liste' : 'Ajouter à la liste' ?>">
                <?= $inWishlist ? '♥' : '♡' ?>
            </button>
            <?php endif; ?>
        </div>

        <?php if ($userId): ?>
        <!-- Rate this product -->
        <div style="padding:14px 16px;background:#0d1424;border:1px solid rgba(255,255,255,.07);border-radius:12px;">
            <div style="font-size:12px;color:#475569;margin-bottom:8px;text-transform:uppercase;letter-spacing:.5px;">Votre note</div>
            <div class="stars" id="rateStars">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                <span class="star" data-v="<?= $s ?>" onmouseover="hoverStar(<?= $s ?>)" onmouseout="unhoverStar()" onclick="submitRating(<?= $s ?>, <?= $produit['id'] ?>)">★</span>
                <?php endfor; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<!-- ── REVIEWS SECTION ── -->
<section class="reviews-section">
    <h2>Avis clients (<?= count($reviews) ?>)</h2>

    <?php if ($userId): ?>
    <div class="review-form">
        <div style="font-size:14px;font-weight:700;color:white;margin-bottom:14px;">Laisser un avis</div>
        <textarea id="reviewText" placeholder="Partagez votre expérience avec ce produit..."></textarea>
        <div style="display:flex;align-items:center;gap:12px;margin-top:12px;">
            <div class="stars" id="reviewRateStars">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                <span class="star" data-v="<?= $s ?>" onclick="setReviewRating(<?= $s ?>)">★</span>
                <?php endfor; ?>
            </div>
            <button class="btn" onclick="submitReview(<?= $produit['id'] ?>)" style="padding:10px 20px;font-size:13px;">Publier</button>
        </div>
    </div>
    <?php else: ?>
    <p style="color:#475569;margin-bottom:24px;"><a href="login.php" style="color:#38bdf8;">Connectez-vous</a> pour laisser un avis.</p>
    <?php endif; ?>

    <div id="reviewsList">
        <?php if (empty($reviews)): ?>
        <p style="color:#475569;font-size:14px;">Aucun avis pour l'instant.</p>
        <?php else: ?>
        <?php foreach ($reviews as $rev): ?>
        <div class="review-card">
            <div class="rc-header">
                <div>
                    <span class="rc-author"><?= htmlspecialchars($rev['prenom'].' '.$rev['nom']) ?></span>
                    <div class="stars" style="display:inline-flex;gap:2px;margin-left:8px;">
                        <?php for ($s=1;$s<=5;$s++): ?>
                        <span class="star <?= $s<=$rev['rating']?'filled':'' ?>" style="font-size:13px;cursor:default;">★</span>
                        <?php endfor; ?>
                    </div>
                </div>
                <span class="rc-date"><?= date('d/m/Y', strtotime($rev['created_at'])) ?></span>
            </div>
            <?php if ($rev['review']): ?>
            <p class="rc-text"><?= htmlspecialchars($rev['review']) ?></p>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- ── RELATED PRODUCTS ── -->
<?php if ($related): ?>
<section class="related-section">
    <h2>Produits similaires</h2>
    <div class="product-grid">
        <?php foreach ($related as $rp): ?>
        <div class="product-card reveal">
            <img src="/pcbuilding/public/images/produits/<?= htmlspecialchars($rp['image']) ?>"
                 alt="<?= htmlspecialchars($rp['nom']) ?>" loading="lazy"
                 onerror="this.style.background='#1e293b';this.style.padding='40px';this.onerror=null">
            <h3><?= htmlspecialchars($rp['nom']) ?></h3>
            <p><?= htmlspecialchars(mb_strimwidth($rp['description']??'',0,65,'…')) ?></p>
            <h4><?= number_format((float)$rp['prix'],0,',',' ') ?> DH</h4>
            <a href="product_details.php?id=<?= $rp['id'] ?>" class="btn">Voir détails</a>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<script>
let ratingVal    = 0;
let reviewRating = 5;
let compareIds   = JSON.parse(localStorage.getItem('compareIds') || '[]');

// ── WISHLIST ──
function toggleWishlist(productId) {
    const fd = new FormData();
    fd.append('product_id', productId);
    fetch('/pcbuilding/api/wishlist.php', {method:'POST',body:fd})
        .then(r=>r.json())
        .then(d=>{
            if (!d.ok) return;
            const btn = document.getElementById('wishBtn');
            if (d.action === 'added') {
                btn.textContent = '♥'; btn.classList.add('active');
                showToast('Ajouté à la liste ♥','🎯');
            } else {
                btn.textContent = '♡'; btn.classList.remove('active');
                showToast('Retiré de la liste','');
            }
        });
}

// ── RATING (quick) ──
function hoverStar(v) {
    document.querySelectorAll('#rateStars .star').forEach((s,i) => s.classList.toggle('hover', i<v));
}
function unhoverStar() {
    document.querySelectorAll('#rateStars .star').forEach(s => s.classList.remove('hover'));
}
function submitRating(v, productId) {
    ratingVal = v;
    document.querySelectorAll('#rateStars .star').forEach((s,i) => s.classList.toggle('filled', i<v));
    const fd = new FormData();
    fd.append('product_id', productId);
    fd.append('rating', v);
    fd.append('review', '');
    fetch('/pcbuilding/api/reviews.php', {method:'POST',body:fd})
        .then(r=>r.json())
        .then(()=>showToast('Note enregistrée !','⭐'));
}

// ── REVIEW FORM ──
function setReviewRating(v) {
    reviewRating = v;
    document.querySelectorAll('#reviewRateStars .star').forEach((s,i) => s.classList.toggle('filled',i<v));
}
setReviewRating(5);

function submitReview(productId) {
    const text = document.getElementById('reviewText').value.trim();
    if (!text) { showToast('Écrivez un avis svp','⚠️'); return; }
    const fd = new FormData();
    fd.append('product_id', productId);
    fd.append('rating', reviewRating);
    fd.append('review', text);
    fetch('/pcbuilding/api/reviews.php', {method:'POST',body:fd})
        .then(r=>r.json())
        .then(d=>{
            if (d.ok) {
                document.getElementById('reviewText').value = '';
                showToast('Avis publié ! +5 points','✅');
                setTimeout(()=>location.reload(), 1200);
            }
        });
}

// ── COMPARE ──
function toggleCompare(productId, wrap) {
    const cb = document.getElementById('cmpCheck');
    cb.checked = !cb.checked;
    if (cb.checked) {
        if (!compareIds.includes(productId)) compareIds.push(productId);
    } else {
        compareIds = compareIds.filter(i=>i!==productId);
    }
    compareIds = compareIds.slice(-4);
    localStorage.setItem('compareIds', JSON.stringify(compareIds));
    updateCompareLink();
}

function updateCompareLink() {
    const gl = document.getElementById('cmpGoLink');
    const lk = document.getElementById('cmpLink');
    if (compareIds.length >= 2) {
        gl.style.display = 'block';
        lk.href = '/pcbuilding/views/compare.php?ids=' + compareIds.join(',');
    } else {
        gl.style.display = 'none';
    }
}

// Check if current product is already in compare
const pid = <?= $produit['id'] ?>;
if (compareIds.includes(pid)) {
    document.getElementById('cmpCheck').checked = true;
}
updateCompareLink();

function showToast(msg, icon) {
    const wrap = document.getElementById('toastContainer') || document.getElementById('dynNotifContainer');
    if (!wrap) return;
    const t = document.createElement('div');
    t.className = 'dyn-toast';
    t.style.cssText = 'pointer-events:all;background:rgba(13,17,32,.95);backdrop-filter:blur(12px);border:1px solid rgba(255,255,255,.1);border-radius:12px;padding:10px 14px;display:flex;align-items:center;gap:10px;';
    t.innerHTML = `<span style="font-size:18px;">${icon}</span><div style="font-size:13px;font-weight:700;color:white;">${msg}</div>`;
    wrap.appendChild(t);
    setTimeout(()=>{t.style.transition='opacity .4s';t.style.opacity='0';setTimeout(()=>t.remove(),400);},3000);
}
</script>

<?php include "layout/footer.php"; ?>
