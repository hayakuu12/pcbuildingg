<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once "../config/database.php";
$db     = Database::getConnection();
$userId = (int)$_SESSION['user_id'];

$stmt = $db->prepare("SELECT p.* FROM wishlist w JOIN produits p ON p.id=w.product_id WHERE w.user_id=? ORDER BY w.created_at DESC");
$stmt->execute([$userId]);
$wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include "layout/header.php"; ?>

<section class="products">

    <div class="products-header reveal">
        <h1>Ma Liste de Souhaits</h1>
        <span class="result-count"><span id="wishCount"><?= count($wishlistItems) ?></span> article(s)</span>
    </div>

    <?php if (empty($wishlistItems)): ?>
    <div style="text-align:center;padding:80px 20px;color:#475569;">
        <div style="font-size:56px;margin-bottom:20px;">♡</div>
        <h3 style="color:#64748b;margin-bottom:10px;">Votre liste est vide</h3>
        <p style="margin-bottom:24px;">Ajoutez des produits depuis le catalogue.</p>
        <a href="products.php" class="btn">Voir les produits</a>
    </div>
    <?php else: ?>

    <div class="product-grid">
        <?php foreach ($wishlistItems as $p): ?>
        <div class="product-card reveal" id="wl-card-<?= $p['id'] ?>">
            <img src="/pcbuilding/public/images/produits/<?= htmlspecialchars($p['image']) ?>"
                 alt="<?= htmlspecialchars($p['nom']) ?>"
                 loading="lazy"
                 onerror="this.style.background='#1e293b';this.style.padding='40px';this.onerror=null">
            <h3><?= htmlspecialchars($p['nom']) ?></h3>
            <p><?= htmlspecialchars(mb_strimwidth($p['description'] ?? '', 0, 80, '…')) ?></p>
            <?php if ($p['stock'] > 0): ?>
                <span class="category" style="background:rgba(16,185,129,.12);color:#34d399;border-color:rgba(16,185,129,.3);">En stock (<?= $p['stock'] ?>)</span>
            <?php else: ?>
                <span class="category" style="background:rgba(239,68,68,.12);color:#fca5a5;border-color:rgba(239,68,68,.3);">Rupture de stock</span>
            <?php endif; ?>
            <h4><?= number_format((float)$p['prix'], 0, ',', ' ') ?> DH</h4>
            <div style="display:flex;gap:8px;margin-top:auto;">
                <a href="product_details.php?id=<?= $p['id'] ?>" class="btn" style="flex:1;text-align:center;">Voir</a>
                <?php if ($p['stock'] > 0): ?>
                <a href="cart.php?action=add&id=<?= $p['id'] ?>" class="btn" style="flex:1;text-align:center;background:rgba(16,185,129,.15);border-color:#10b981;color:#34d399;">+ Panier</a>
                <?php endif; ?>
                <button onclick="removeWishlist(<?= $p['id'] ?>)" style="padding:10px 14px;background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#fca5a5;border-radius:10px;cursor:pointer;font-size:16px;">♥</button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>
</section>

<script>
function removeWishlist(productId) {
    const fd = new FormData();
    fd.append('product_id', productId);
    fetch('/pcbuilding/api/wishlist.php', {method:'POST',body:fd})
        .then(r=>r.json())
        .then(d=>{
            if (d.ok) {
                const card = document.getElementById('wl-card-'+productId);
                if (card) { card.style.opacity='0'; card.style.transform='scale(.9)'; setTimeout(()=>card.remove(),300); }
                const cnt = document.getElementById('wishCount');
                if (cnt) cnt.textContent = Math.max(0, parseInt(cnt.textContent)-1);
            }
        });
}
</script>

<?php include "layout/footer.php"; ?>
