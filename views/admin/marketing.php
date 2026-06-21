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

    // Banners
    if ($action === 'add_banner') {
        $title    = htmlspecialchars(trim($_POST['title'] ?? ''), ENT_QUOTES);
        $subtitle = htmlspecialchars(trim($_POST['subtitle'] ?? ''), ENT_QUOTES);
        $cta_text = htmlspecialchars(trim($_POST['cta_text'] ?? 'Voir maintenant'), ENT_QUOTES);
        $cta_url  = htmlspecialchars(trim($_POST['cta_url'] ?? ''), ENT_QUOTES);
        $db->prepare("INSERT INTO marketing_banners (title,subtitle,cta_text,cta_url) VALUES (?,?,?,?)")
           ->execute([$title,$subtitle,$cta_text,$cta_url]);
        $msg = '<div class="msg-ok">Bannière ajoutée.</div>';
    }

    if ($action === 'delete_banner') {
        $db->prepare("DELETE FROM marketing_banners WHERE id=?")->execute([intval($_POST['id'])]);
    }

    if ($action === 'toggle_banner') {
        $db->prepare("UPDATE marketing_banners SET is_active=1-is_active WHERE id=?")->execute([intval($_POST['id'])]);
    }

    // Featured products
    if ($action === 'add_featured') {
        $pid  = intval($_POST['product_id']);
        $type = $_POST['feat_type'] ?? 'featured';
        try {
            $db->prepare("INSERT INTO featured_products (product_id,type) VALUES (?,?)")->execute([$pid,$type]);
            $msg = '<div class="msg-ok">Produit mis en avant.</div>';
        } catch (Exception $e) { $msg = '<div class="msg-err">Déjà dans cette catégorie.</div>'; }
    }

    if ($action === 'delete_featured') {
        $db->prepare("DELETE FROM featured_products WHERE id=?")->execute([intval($_POST['id'])]);
    }

    // Notifications
    if ($action === 'add_notif') {
        $type    = $_POST['notif_type'] ?? 'purchase';
        $msg_txt = htmlspecialchars(trim($_POST['message'] ?? ''), ENT_QUOTES);
        $pid     = intval($_POST['notif_product_id'] ?? 0) ?: null;
        $db->prepare("INSERT INTO notifications (type,message,product_id) VALUES (?,?,?)")->execute([$type,$msg_txt,$pid]);
        $msg = '<div class="msg-ok">Notification ajoutée.</div>';
    }

    if ($action === 'delete_notif') {
        $db->prepare("DELETE FROM notifications WHERE id=?")->execute([intval($_POST['id'])]);
    }
}

$banners    = $db->query("SELECT * FROM marketing_banners ORDER BY display_order, created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$featured   = $db->query("SELECT fp.*, p.nom FROM featured_products fp JOIN produits p ON p.id=fp.product_id ORDER BY fp.type, fp.display_order")->fetchAll(PDO::FETCH_ASSOC);
$notifs     = $db->query("SELECT n.*, p.nom AS product_name FROM notifications n LEFT JOIN produits p ON p.id=n.product_id ORDER BY n.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$produits   = $db->query("SELECT id, nom FROM produits ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

include "../layout/header.php";
?>

<style>
.mgmt-section { background:#0d1424;border:1px solid rgba(255,255,255,.07);border-radius:16px;padding:24px;margin-bottom:32px; }
.mgmt-section h2 { font-size:16px;font-weight:800;color:white;margin-bottom:18px;padding-bottom:12px;border-bottom:1px solid rgba(255,255,255,.06); }
.mini-form { display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;margin-bottom:14px; }
.mini-form input, .mini-form select { width:100%;background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:9px 12px;color:white;font-size:13px; }
.mini-lbl { display:block;font-size:10px;color:#64748b;margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px; }
.msg-ok  { background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.3);color:#34d399;padding:10px 16px;border-radius:10px;margin-bottom:16px; }
.msg-err { background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#fca5a5;padding:10px 16px;border-radius:10px;margin-bottom:16px; }
</style>

<section class="admin-products">
    <div style="display:flex;align-items:center;gap:16px;margin-bottom:28px;">
        <a href="dashboard.php" style="color:#38bdf8;font-size:13px;">← Dashboard</a>
        <h1 style="margin:0;">Marketing & Mise en Avant</h1>
    </div>

    <?= $msg ?>

    <!-- ── BANNERS ── -->
    <div class="mgmt-section">
        <h2>📢 Bannières marketing</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add_banner">
            <div class="mini-form">
                <div style="grid-column:span 2"><label class="mini-lbl">Titre</label><input type="text" name="title" placeholder="🔥 Flash Sale — 20% OFF" required></div>
                <div style="grid-column:span 2"><label class="mini-lbl">Sous-titre</label><input type="text" name="subtitle" placeholder="Offre valable jusqu'à minuit"></div>
                <div><label class="mini-lbl">Texte CTA</label><input type="text" name="cta_text" value="Voir maintenant"></div>
                <div><label class="mini-lbl">URL CTA</label><input type="text" name="cta_url" placeholder="/pcbuilding/views/products.php"></div>
            </div>
            <button type="submit" class="btn">+ Ajouter bannière</button>
        </form>

        <table class="admin-table" style="margin-top:16px;">
            <tr><th>Titre</th><th>Sous-titre</th><th>CTA</th><th>Statut</th><th>Actions</th></tr>
            <?php foreach ($banners as $b): ?>
            <tr>
                <td><?= htmlspecialchars($b['title']) ?></td>
                <td style="font-size:12px;color:#64748b;"><?= htmlspecialchars(mb_strimwidth($b['subtitle']??'',0,50,'…')) ?></td>
                <td><?= htmlspecialchars($b['cta_text']) ?></td>
                <td><span style="color:<?= $b['is_active']?'#34d399':'#fca5a5' ?>;"><?= $b['is_active']?'Active':'Inactive' ?></span></td>
                <td>
                    <form method="POST" style="display:inline;"><input type="hidden" name="action" value="toggle_banner"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="btn" style="padding:5px 10px;font-size:11px;"><?= $b['is_active']?'Off':'On' ?></button></form>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer ?')"><input type="hidden" name="action" value="delete_banner"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="btn-danger" style="padding:5px 10px;font-size:11px;">✕</button></form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <!-- ── FEATURED PRODUCTS ── -->
    <div class="mgmt-section">
        <h2>⭐ Produits mis en avant</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add_featured">
            <div class="mini-form">
                <div>
                    <label class="mini-lbl">Produit</label>
                    <select name="product_id" required>
                        <option value="">Choisir...</option>
                        <?php foreach ($produits as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="mini-lbl">Type</label>
                    <select name="feat_type">
                        <option value="trending">Tendance 🔥</option>
                        <option value="featured">Mis en avant ⭐</option>
                        <option value="bestseller">Best Seller 🏆</option>
                        <option value="hot_deal">Hot Deal 💥</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn">+ Ajouter</button>
        </form>

        <table class="admin-table" style="margin-top:16px;">
            <tr><th>Produit</th><th>Type</th><th>Action</th></tr>
            <?php foreach ($featured as $f): ?>
            <tr>
                <td><?= htmlspecialchars($f['nom']) ?></td>
                <td><span style="font-size:11px;padding:3px 8px;border-radius:20px;background:rgba(245,158,11,.1);color:#fbbf24;"><?= $f['type'] ?></span></td>
                <td>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Retirer ?')">
                        <input type="hidden" name="action" value="delete_featured">
                        <input type="hidden" name="id" value="<?= $f['id'] ?>">
                        <button class="btn-danger" style="padding:5px 10px;font-size:11px;">✕ Retirer</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <!-- ── NOTIFICATIONS ── -->
    <div class="mgmt-section">
        <h2>🔔 Notifications dynamiques</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add_notif">
            <div class="mini-form">
                <div>
                    <label class="mini-lbl">Type</label>
                    <select name="notif_type">
                        <option value="purchase">Achat récent</option>
                        <option value="low_stock">Stock faible</option>
                        <option value="viewing">En cours de consultation</option>
                        <option value="promo">Promo</option>
                    </select>
                </div>
                <div style="grid-column:span 2">
                    <label class="mini-lbl">Message</label>
                    <input type="text" name="message" placeholder="Karim vient d'acheter ce produit">
                </div>
                <div>
                    <label class="mini-lbl">Produit lié (opt.)</label>
                    <select name="notif_product_id">
                        <option value="">Aucun</option>
                        <?php foreach ($produits as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn">+ Ajouter notification</button>
        </form>

        <table class="admin-table" style="margin-top:16px;">
            <tr><th>Type</th><th>Message</th><th>Produit</th><th>Statut</th><th>Action</th></tr>
            <?php foreach ($notifs as $n): ?>
            <tr>
                <td><?= $n['type'] ?></td>
                <td style="font-size:12px;"><?= htmlspecialchars(mb_strimwidth($n['message']??'',0,60,'…')) ?></td>
                <td style="font-size:12px;color:#64748b;"><?= htmlspecialchars($n['product_name']??'—') ?></td>
                <td><span style="color:<?= $n['is_active']?'#34d399':'#fca5a5' ?>;"><?= $n['is_active']?'Active':'Inactive' ?></span></td>
                <td>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer ?')">
                        <input type="hidden" name="action" value="delete_notif">
                        <input type="hidden" name="id" value="<?= $n['id'] ?>">
                        <button class="btn-danger" style="padding:5px 10px;font-size:11px;">✕</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

</section>

<?php include "../layout/footer.php"; ?>
