<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once "../config/database.php";
$db     = Database::getConnection();
$userId = (int)$_SESSION['user_id'];

$stmt = $db->prepare("
    SELECT sb.*,
        cpu.nom AS cpu_name, cpu.prix AS cpu_price,
        mb.nom  AS mb_name,  mb.prix  AS mb_price,
        gpu.nom AS gpu_name, gpu.prix AS gpu_price,
        ram.nom AS ram_name, ram.prix AS ram_price,
        nv.nom  AS nvme_name,nv.prix  AS nvme_price,
        psu.nom AS psu_name, psu.prix AS psu_price
    FROM saved_builds sb
    LEFT JOIN produits cpu ON cpu.id=sb.cpu_id
    LEFT JOIN produits mb  ON mb.id =sb.motherboard_id
    LEFT JOIN produits gpu ON gpu.id=sb.gpu_id
    LEFT JOIN produits ram ON ram.id=sb.ram_id
    LEFT JOIN produits nv  ON nv.id =sb.nvme_id
    LEFT JOIN produits psu ON psu.id=sb.psu_id
    WHERE sb.user_id=?
    ORDER BY sb.is_favorite DESC, sb.created_at DESC
");
$stmt->execute([$userId]);
$builds = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include "layout/header.php"; ?>

<style>
.builds-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(340px,1fr)); gap:24px; padding:0 0 40px; }
.build-card {
    background: linear-gradient(180deg,#111827,#0d1424);
    border: 1px solid rgba(255,255,255,.07);
    border-radius:20px; padding:24px; position:relative;
    transition:.25s;
}
.build-card:hover { border-color:rgba(56,189,248,.25); transform:translateY(-3px); box-shadow:0 16px 40px rgba(0,0,0,.35); }
.build-card.fav   { border-color:rgba(245,158,11,.35); box-shadow:0 0 0 1px rgba(245,158,11,.2); }
.build-title { font-size:18px;font-weight:800;color:white;margin-bottom:4px; }
.build-date  { font-size:11px;color:#475569;margin-bottom:16px; }
.build-components { display:flex;flex-direction:column;gap:5px;margin-bottom:16px; }
.bc-row { display:flex;justify-content:space-between;align-items:center;padding:5px 10px;background:rgba(255,255,255,.03);border-radius:8px; }
.bc-lbl { font-size:11px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.5px; }
.bc-val { font-size:12px;color:#94a3b8;max-width:180px;text-align:right;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
.build-scores { display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap; }
.bs-badge {
    flex:1;min-width:80px;padding:8px 10px;border-radius:10px;text-align:center;
    background:rgba(56,189,248,.07);border:1px solid rgba(56,189,248,.15);
}
.bs-val  { font-size:18px;font-weight:900;color:#38bdf8; }
.bs-lbl  { font-size:9px;color:#475569;text-transform:uppercase;letter-spacing:.5px; }
.build-total { font-size:22px;font-weight:900;color:#38bdf8;margin-bottom:16px; }
.build-actions { display:flex;gap:8px; }
.build-actions .btn { flex:1;text-align:center;padding:10px 14px;font-size:12px; }
.btn-fav { background:rgba(245,158,11,.1)!important;border-color:rgba(245,158,11,.4)!important;color:#fbbf24!important; }
.btn-del { background:rgba(239,68,68,.1)!important;border-color:rgba(239,68,68,.35)!important;color:#fca5a5!important; }
.fav-star { position:absolute;top:16px;right:16px;font-size:20px;cursor:pointer;transition:.2s; }
</style>

<section class="products">
    <div class="products-header reveal">
        <h1>Mes Builds Sauvegardés</h1>
        <span class="result-count"><?= count($builds) ?> build(s)</span>
    </div>

    <?php if (empty($builds)): ?>
    <div style="text-align:center;padding:80px 20px;color:#475569;">
        <div style="font-size:56px;margin-bottom:20px;">🖥️</div>
        <h3 style="color:#64748b;margin-bottom:10px;">Aucun build sauvegardé</h3>
        <p style="margin-bottom:24px;">Configurez et sauvegardez votre build depuis le PC Builder.</p>
        <a href="pc_builder.php" class="btn">PC Builder →</a>
    </div>
    <?php else: ?>

    <div class="builds-grid">
    <?php foreach ($builds as $b): ?>
    <div class="build-card <?= $b['is_favorite'] ? 'fav' : '' ?>" id="build-card-<?= $b['id'] ?>">
        <span class="fav-star" onclick="toggleFav(<?= $b['id'] ?>)" title="Favoris"><?= $b['is_favorite'] ? '★' : '☆' ?></span>

        <div class="build-title"><?= htmlspecialchars($b['name']) ?></div>
        <div class="build-date"><?= date('d/m/Y', strtotime($b['created_at'])) ?></div>

        <div class="build-components">
            <?php
            $parts = [
                'CPU' => $b['cpu_name'],
                'MB'  => $b['mb_name'],
                'GPU' => $b['gpu_name'],
                'RAM' => $b['ram_name'],
                'SSD' => $b['nvme_name'],
                'PSU' => $b['psu_name'],
            ];
            foreach ($parts as $lbl => $val):
                if (!$val) continue;
            ?>
            <div class="bc-row">
                <span class="bc-lbl"><?= $lbl ?></span>
                <span class="bc-val"><?= htmlspecialchars(mb_strimwidth($val, 0, 35, '…')) ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($b['gaming_score'] > 0): ?>
        <div class="build-scores">
            <div class="bs-badge"><div class="bs-val"><?= $b['gaming_score'] ?></div><div class="bs-lbl">Gaming</div></div>
            <div class="bs-badge" style="border-color:rgba(168,85,247,.2)"><div class="bs-val" style="color:#a855f7"><?= $b['streaming_score'] ?></div><div class="bs-lbl">Stream</div></div>
            <div class="bs-badge" style="border-color:rgba(16,185,129,.2)"><div class="bs-val" style="color:#34d399"><?= $b['productivity_score'] ?></div><div class="bs-lbl">Prod.</div></div>
            <?php if ($b['fps_1080']): ?>
            <div class="bs-badge" style="border-color:rgba(245,158,11,.2)"><div class="bs-val" style="color:#fbbf24"><?= $b['fps_1080'] ?></div><div class="bs-lbl">FPS</div></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="build-total"><?= number_format((float)$b['total_price'], 0, ',', ' ') ?> DH</div>

        <div class="build-actions">
            <a href="pc_builder.php" class="btn" style="text-align:center;font-size:12px;">Modifier</a>
            <button class="btn btn-fav" onclick="addBuildToCart(<?= $b['id'] ?>)">🛒 Panier</button>
            <button class="btn btn-del" onclick="deleteBuild(<?= $b['id'] ?>)">✕</button>
        </div>
    </div>
    <?php endforeach; ?>
    </div>

    <?php endif; ?>
</section>

<script>
function toggleFav(buildId) {
    const fd = new FormData();
    fd.append('action', 'toggle_favorite');
    fd.append('build_id', buildId);
    fetch('/pcbuilding/api/save_build.php', {method:'POST',body:fd})
        .then(r=>r.json())
        .then(()=>location.reload());
}

function deleteBuild(buildId) {
    if (!confirm('Supprimer ce build ?')) return;
    const fd = new FormData();
    fd.append('action','delete');
    fd.append('build_id', buildId);
    fetch('/pcbuilding/api/save_build.php', {method:'POST',body:fd})
        .then(r=>r.json())
        .then(d=>{
            if (d.ok) {
                const card = document.getElementById('build-card-'+buildId);
                if (card) { card.style.opacity='0'; setTimeout(()=>card.remove(),300); }
            }
        });
}

function addBuildToCart(buildId) {
    window.location.href = '/pcbuilding/views/add_saved_build_to_cart.php?build_id=' + buildId;
}
</script>

<?php include "layout/footer.php"; ?>
