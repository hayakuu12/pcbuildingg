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
        $code   = strtoupper(trim($_POST['code']  ?? ''));
        $type   = $_POST['type'] ?? 'percent';
        $value  = floatval($_POST['value'] ?? 0);
        $min    = floatval($_POST['min_order'] ?? 0);
        $limit  = intval($_POST['usage_limit'] ?? 100);
        $exp    = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
        if ($code) {
            try {
                $db->prepare("INSERT INTO coupons (code,type,value,min_order,usage_limit,expires_at) VALUES (?,?,?,?,?,?)")
                   ->execute([$code,$type,$value,$min,$limit,$exp]);
                $msg = '<div class="msg-ok">Coupon ajouté.</div>';
            } catch (Exception $e) { $msg = '<div class="msg-err">Code déjà existant.</div>'; }
        }
    }

    if ($action === 'toggle') {
        $id = intval($_POST['id']);
        $db->prepare("UPDATE coupons SET is_active=1-is_active WHERE id=?")->execute([$id]);
    }

    if ($action === 'delete') {
        $id = intval($_POST['id']);
        $db->prepare("DELETE FROM coupons WHERE id=?")->execute([$id]);
    }
}

$coupons = $db->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
include "../layout/header.php";
?>

<section class="admin-products">
    <div style="display:flex;align-items:center;gap:16px;margin-bottom:28px;">
        <a href="dashboard.php" style="color:#38bdf8;font-size:13px;">← Dashboard</a>
        <h1 style="margin:0;">Gestion des Coupons</h1>
    </div>

    <?= $msg ?>

    <form method="POST" style="background:#0d1424;border:1px solid rgba(255,255,255,.07);border-radius:16px;padding:24px;margin-bottom:32px;">
        <input type="hidden" name="action" value="add">
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px;">
            <div>
                <label style="display:block;font-size:11px;color:#64748b;margin-bottom:6px;">CODE</label>
                <input type="text" name="code" placeholder="EX: PROMO20" required style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 12px;color:white;font-size:13px;">
            </div>
            <div>
                <label style="display:block;font-size:11px;color:#64748b;margin-bottom:6px;">TYPE</label>
                <select name="type" style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 12px;color:white;font-size:13px;">
                    <option value="percent">% Remise</option>
                    <option value="fixed">Montant fixe (DH)</option>
                    <option value="free_delivery">Livraison gratuite</option>
                </select>
            </div>
            <div>
                <label style="display:block;font-size:11px;color:#64748b;margin-bottom:6px;">VALEUR</label>
                <input type="number" name="value" value="10" min="0" style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 12px;color:white;font-size:13px;">
            </div>
            <div>
                <label style="display:block;font-size:11px;color:#64748b;margin-bottom:6px;">MINIMUM COMMANDE</label>
                <input type="number" name="min_order" value="0" min="0" style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 12px;color:white;font-size:13px;">
            </div>
            <div>
                <label style="display:block;font-size:11px;color:#64748b;margin-bottom:6px;">LIMITE D'USAGE</label>
                <input type="number" name="usage_limit" value="100" min="1" style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 12px;color:white;font-size:13px;">
            </div>
            <div>
                <label style="display:block;font-size:11px;color:#64748b;margin-bottom:6px;">EXPIRE LE</label>
                <input type="datetime-local" name="expires_at" style="width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:10px 12px;color:white;font-size:13px;">
            </div>
        </div>
        <button type="submit" class="btn" style="margin-top:16px;">+ Ajouter le coupon</button>
    </form>

    <table class="admin-table">
        <tr><th>Code</th><th>Type</th><th>Valeur</th><th>Min Cmde</th><th>Usage</th><th>Expire</th><th>Statut</th><th>Actions</th></tr>
        <?php foreach ($coupons as $c): ?>
        <tr>
            <td><strong style="color:#38bdf8;letter-spacing:1px;"><?= htmlspecialchars($c['code']) ?></strong></td>
            <td><?= $c['type'] === 'percent' ? $c['value'].'% remise' : ($c['type']==='fixed' ? $c['value'].' DH' : 'Livraison') ?></td>
            <td><?= $c['value'] ?></td>
            <td><?= $c['min_order'] ?> DH</td>
            <td><?= $c['used_count'] ?>/<?= $c['usage_limit'] ?></td>
            <td><?= $c['expires_at'] ? date('d/m/Y',strtotime($c['expires_at'])) : 'Jamais' ?></td>
            <td><span style="color:<?= $c['is_active']?'#34d399':'#fca5a5' ?>;"><?= $c['is_active']?'Actif':'Désactivé' ?></span></td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button class="btn" style="padding:6px 12px;font-size:11px;"><?= $c['is_active']?'Désactiver':'Activer' ?></button>
                </form>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer ce coupon ?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button class="btn-danger" style="padding:6px 12px;font-size:11px;">Supprimer</button>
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
