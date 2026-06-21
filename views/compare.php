<?php
session_start();
require_once "../config/database.php";
$db = Database::getConnection();

$ids = array_filter(array_map('intval', explode(',', $_GET['ids'] ?? '')));
$ids = array_slice(array_unique($ids), 0, 4);

$products = [];
if ($ids) {
    $ph   = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT p.*, c.nom AS categorie FROM produits p LEFT JOIN categories c ON c.id=p.categorie_id WHERE p.id IN ($ph)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<?php include "layout/header.php"; ?>

<style>
.compare-table { width:100%;border-collapse:collapse;margin-top:24px; }
.compare-table th, .compare-table td {
    padding:14px 16px;
    border-bottom:1px solid rgba(255,255,255,.06);
    text-align:left;
    vertical-align:top;
}
.compare-table th { width:140px;background:#080c18;color:#475569;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1px; }
.compare-table td { background:#0d1424;color:#e2e8f0; }
.compare-table tr:hover td, .compare-table tr:hover th { background:rgba(56,189,248,.04); }
.cmp-img { width:120px;height:90px;object-fit:contain;display:block;margin-bottom:8px; }
.cmp-name { font-weight:700;font-size:15px;color:white; }
.cmp-price { font-size:20px;font-weight:900;color:#38bdf8;margin-top:6px; }
.cmp-winner { color:#34d399 !important; font-weight:800; }
.cmp-loser  { color:#475569 !important; }
.compare-bar-wrap { height:6px;background:rgba(255,255,255,.05);border-radius:3px;overflow:hidden;margin-top:6px; }
.compare-bar { height:100%;border-radius:3px;background:linear-gradient(90deg,#38bdf8,#a855f7);transition:.5s; }
</style>

<section class="products">
    <div class="products-header reveal">
        <h1>Comparer les produits</h1>
        <a href="products.php" style="color:#38bdf8;font-size:13px;">← Retour aux produits</a>
    </div>

    <?php if (count($products) < 2): ?>
    <div style="text-align:center;padding:60px;color:#475569;">
        <p>Sélectionnez au moins 2 produits à comparer depuis la page produits.</p>
        <a href="products.php" class="btn" style="margin-top:20px;display:inline-block;">Parcourir les produits</a>
    </div>
    <?php else: ?>

    <div style="overflow-x:auto;">
    <table class="compare-table">

        <thead>
        <tr>
            <th></th>
            <?php foreach ($products as $p): ?>
            <td>
                <img src="/pcbuilding/public/images/produits/<?= htmlspecialchars($p['image']) ?>"
                     class="cmp-img"
                     onerror="this.style.background='#1e293b';this.onerror=null">
                <div class="cmp-name"><?= htmlspecialchars($p['nom']) ?></div>
                <div class="cmp-price"><?= number_format((float)$p['prix'],0,',',' ') ?> DH</div>
            </td>
            <?php endforeach; ?>
        </tr>
        </thead>

        <tbody>
        <?php
        $maxPrice = max(array_column($products,'prix'));
        $maxStock = max(array_column($products,'stock'));
        $rows = [
            ['label'=>'Catégorie',    'key'=>'categorie', 'type'=>'text'],
            ['label'=>'Prix',         'key'=>'prix',      'type'=>'price'],
            ['label'=>'Stock',        'key'=>'stock',     'type'=>'stock'],
            ['label'=>'Socket',       'key'=>'socket_type','type'=>'text'],
            ['label'=>'Type',         'key'=>'type_composant','type'=>'text'],
        ];
        foreach ($rows as $row):
        ?>
        <tr>
            <th><?= $row['label'] ?></th>
            <?php foreach ($products as $p): ?>
            <td>
            <?php
            $val = $p[$row['key']] ?? '—';
            if ($row['type'] === 'price') {
                $isMin = (float)$p['prix'] === (float)min(array_column($products,'prix'));
                $pct   = $maxPrice > 0 ? ($p['prix']/$maxPrice)*100 : 0;
                echo '<span class="'.($isMin?'cmp-winner':'').'">'.number_format((float)$val,0,',',' ').' DH</span>';
                echo '<div class="compare-bar-wrap"><div class="compare-bar" style="width:'.round($pct).'%"></div></div>';
            } elseif ($row['type'] === 'stock') {
                $isMax = (int)$p['stock'] === (int)$maxStock;
                $pct   = $maxStock > 0 ? ($p['stock']/$maxStock)*100 : 0;
                echo '<span class="'.($isMax?'cmp-winner':'').'">'.$val.' unités</span>';
                echo '<div class="compare-bar-wrap"><div class="compare-bar" style="width:'.round($pct).'%;background:linear-gradient(90deg,#10b981,#34d399)"></div></div>';
            } else {
                echo htmlspecialchars($val ?: '—');
            }
            ?>
            </td>
            <?php endforeach; ?>
        </tr>
        <?php endforeach; ?>

        <tr>
            <th>Action</th>
            <?php foreach ($products as $p): ?>
            <td>
                <a href="cart.php?action=add&id=<?= $p['id'] ?>" class="btn" style="padding:9px 16px;font-size:12px;">Ajouter au panier</a>
            </td>
            <?php endforeach; ?>
        </tr>
        </tbody>

    </table>
    </div>

    <?php endif; ?>
</section>

<?php include "layout/footer.php"; ?>
