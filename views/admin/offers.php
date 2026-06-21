<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php"); exit;
}
require_once "../../config/database.php";
$db = Database::getConnection();

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title   = htmlspecialchars(trim($_POST['title'] ?? ''), ENT_QUOTES);
        $desc    = htmlspecialchars(trim($_POST['description'] ?? ''), ENT_QUOTES);
        $type    = $_POST['type'] ?? 'flash_sale';
        $disc    = intval($_POST['discount_percent'] ?? 0);
        $prod    = intval($_POST['product_id'] ?? 0) ?: null;
        $badge   = htmlspecialchars(trim($_POST['badge_label'] ?? ''), ENT_QUOTES);
        $starts  = !empty($_POST['starts_at']) ? $_POST['starts_at'] : null;
        $ends    = !empty($_POST['ends_at'])   ? $_POST['ends_at']   : null;

        $db->prepare("INSERT INTO offers (title,description,type,discount_percent,product_id,badge_label,starts_at,ends_at) VALUES (?,?,?,?,?,?,?,?)")
           ->execute([$title,$desc,$type,$disc,$prod,$badge,$starts,$ends]);
        $msg = '<div class="msg-ok">Offre créée.</div>';
    }

    if ($action === 'toggle') {
        $db->prepare("UPDATE offers SET is_active=1-is_active WHERE id=?")->execute([intval($_POST['id'])]);
    }

    if ($action === 'delete') {
        $db->prepare("DELETE FROM offers WHERE id=?")->execute([intval($_POST['id'])]);
    }
}

$offers   = $db->query("SELECT o.*, p.nom AS product_name FROM offers o LEFT JOIN produits p ON p.id=o.product_id ORDER BY o.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$produits = $db->query("SELECT id, nom FROM produits ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
include "../layout/header.php";
?>

<section class="admin-products">
    <div style="display:flex;align-items:center;gap:16px;margin-bottom:28px;">
        <a href="dashboard.php" style="color:#38bdf8;font-size:13px;">← Dashboard</a>
        <h1 style="margin:0;">Gestion des Offres</h1>
    </div>

    <?= $msg ?>

    <form method="POST" style="background:#0d1424;border:1px solid rgba(255,255,255,.07);border-radius:16px;padding:24px;margin-bottom:32px;">
        <input type="hidden" name="action" value="add">
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;">
            <div style="grid-column:span 2">
                <label style="display:block;font-size:11px;color:#64748b;margin-bottom:6px;">TITRE</label>
                <input type="text" name="title" placeholder="Flash Sale Weekend!" required style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 12px;color:white;font-size:13px;">
            </div>
            <div>
                <label style="display:block;font-size:11px;color:#64748b;margin-bottom:6px;">TYPE</label>
                <select name="type" style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 12px;color:white;font-size:13px;">
                    <option value="flash_sale">Flash Sale</option>
                    <option value="free_shipping">Livraison gratuite</option>
                    <option value="weekend">Offre weekend</option>
                    <option value="limited_stock">Stock limité</option>
                    <option value="hot_deal">Hot Deal</option>
                </select>
            </div>
            <div>
                <label style="display:block;font-size:11px;color:#64748b;margin-bottom:6px;">REMISE %</label>
                <input type="number" name="discount_percent" value="0" min="0" max="90" style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 12px;color:white;font-size:13px;">
            </div>
            <div>
                <label style="display:block;font-size:11px;color:#64748b;margin-bottom:6px;">PRODUIT (optionnel)</label>
                <select name="product_id" style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 12px;color:white;font-size:13px;">
                    <option value="">Tous les produits</option>
                    <?php foreach ($produits as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="display:block;font-size:11px;color:#64748b;margin-bottom:6px;">BADGE</label>
                <input type="text" name="badge_label" placeholder="🔥 -20%" style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 12px;color:white;font-size:13px;">
            </div>
            <div>
                <label style="display:block;font-size:11px;color:#64748b;margin-bottom:6px;">DÉBUT</label>
                <input type="datetime-local" name="starts_at" style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 12px;color:white;font-size:13px;">
            </div>
            <div>
                <label style="display:block;font-size:11px;color:#64748b;margin-bottom:6px;">FIN</label>
                <input type="datetime-local" name="ends_at" style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 12px;color:white;font-size:13px;">
            </div>
        </div>
        <button type="submit" class="btn" style="margin-top:16px;">+ Créer l'offre</button>
    </form>

    <table class="admin-table">
        <tr><th>Titre</th><th>Type</th><th>Remise</th><th>Produit</th><th>Badge</th><th>Période</th><th>Statut</th><th>Actions</th></tr>
        <?php foreach ($offers as $o): ?>
        <tr>
            <td><?= htmlspecialchars($o['title']) ?></td>
            <td><span style="font-size:11px;padding:3px 8px;border-radius:20px;background:rgba(56,189,248,.1);color:#38bdf8;"><?= $o['type'] ?></span></td>
            <td><?= $o['discount_percent'] ? $o['discount_percent'].'%' : '—' ?></td>
            <td><?= $o['product_name'] ? htmlspecialchars(mb_strimwidth($o['product_name'],0,30,'…')) : 'Tous' ?></td>
            <td><?= htmlspecialchars($o['badge_label'] ?? '—') ?></td>
            <td style="font-size:11px;color:#64748b;">
                <?= $o['starts_at'] ? date('d/m H:i',strtotime($o['starts_at'])) : '∞' ?>
                → <?= $o['ends_at'] ? date('d/m H:i',strtotime($o['ends_at'])) : '∞' ?>
            </td>
            <td><span style="color:<?= $o['is_active']?'#34d399':'#fca5a5' ?>;"><?= $o['is_active']?'Active':'Inactive' ?></span></td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= $o['id'] ?>">
                    <button class="btn" style="padding:6px 12px;font-size:11px;"><?= $o['is_active']?'Désactiver':'Activer' ?></button>
                </form>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer ?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $o['id'] ?>">
                    <button class="btn-danger" style="padding:6px 12px;font-size:11px;">✕</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</section>

<style>
.msg-ok  { background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.3);color:#34d399;padding:10px 16px;border-radius:10px;margin-bottom:16px; }
.msg-err { background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#fca5a5;padding:10px 16px;border-radius:10px;margin-bottom:16px; }
</style>

<?php include "../layout/footer.php"; ?>
