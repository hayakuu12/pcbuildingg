<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";
$db     = Database::getConnection();
$userId = (int)$_SESSION["user_id"];

$success   = '';
$error     = '';
$activeTab = $_GET['tab'] ?? 'info';

// ── POST handlers ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_info') {
        $nom    = trim($_POST['nom']    ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $phone  = trim($_POST['phone']  ?? '');
        if ($nom && $prenom) {
            $db->prepare("UPDATE utilisateurs SET nom=?, prenom=?, phone=? WHERE id=?")
               ->execute([$nom, $prenom, $phone, $userId]);
            $_SESSION['user_nom'] = $prenom;
            $success = 'Informations mises à jour avec succès.';
        } else {
            $error = 'Nom et prénom sont requis.';
        }
        $activeTab = 'info';
    }

    elseif ($action === 'change_password') {
        $cur  = $_POST['current_password'] ?? '';
        $new  = $_POST['new_password']     ?? '';
        $conf = $_POST['confirm_password'] ?? '';
        $stmt = $db->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id=?");
        $stmt->execute([$userId]);
        $hash = $stmt->fetchColumn();
        if (!password_verify($cur, $hash))    $error = 'Mot de passe actuel incorrect.';
        elseif (strlen($new) < 6)             $error = 'Minimum 6 caractères requis.';
        elseif ($new !== $conf)               $error = 'Les mots de passe ne correspondent pas.';
        else {
            $db->prepare("UPDATE utilisateurs SET mot_de_passe=? WHERE id=?")
               ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
            $success = 'Mot de passe modifié avec succès.';
        }
        $activeTab = 'security';
    }

    elseif ($action === 'upload_avatar') {
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $file    = $_FILES['avatar'];
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!array_key_exists($file['type'], $allowed)) {
                $error = 'Format non supporté. Utilisez JPG, PNG ou WEBP.';
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $error = 'Image trop grande (max 5 Mo).';
            } else {
                $uploadDir = __DIR__ . '/../public/uploads/avatars/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $oldStmt = $db->prepare("SELECT profile_picture FROM utilisateurs WHERE id=?");
                $oldStmt->execute([$userId]);
                $oldPic = $oldStmt->fetchColumn();
                if ($oldPic && file_exists(__DIR__ . '/../' . $oldPic)) @unlink(__DIR__ . '/../' . $oldPic);
                $ext  = $allowed[$file['type']];
                $name = 'av_' . $userId . '_' . time() . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $name)) {
                    $db->prepare("UPDATE utilisateurs SET profile_picture=? WHERE id=?")
                       ->execute(['public/uploads/avatars/' . $name, $userId]);
                    $success = 'Photo de profil mise à jour.';
                } else {
                    $error = 'Échec de l\'upload.';
                }
            }
        } else {
            $error = 'Aucun fichier reçu.';
        }
        $activeTab = 'security';
    }

    elseif ($action === 'delete_avatar') {
        $oldStmt = $db->prepare("SELECT profile_picture FROM utilisateurs WHERE id=?");
        $oldStmt->execute([$userId]);
        $oldPic = $oldStmt->fetchColumn();
        if ($oldPic && file_exists(__DIR__ . '/../' . $oldPic)) @unlink(__DIR__ . '/../' . $oldPic);
        $db->prepare("UPDATE utilisateurs SET profile_picture=NULL WHERE id=?")->execute([$userId]);
        $success   = 'Photo de profil supprimée.';
        $activeTab = 'security';
    }
}

// ── Load user + membership ────────────────────────────────────
$stmt = $db->prepare("
    SELECT u.*,
           COALESCE(m.name, 'Free')        AS membership_name,
           COALESCE(m.slug, 'free')        AS membership_slug,
           m.badge_label, m.badge_color,
           COALESCE(m.color, '#8892a4')    AS membership_color,
           COALESCE(m.discount_pct, 0)     AS discount_pct,
           COALESCE(m.free_delivery, 0)    AS free_delivery,
           COALESCE(m.max_builds, 3)       AS max_builds,
           COALESCE(m.priority_support, 0) AS priority_support,
           COALESCE(m.early_access, 0)     AS early_access,
           um.status     AS membership_status,
           um.expires_at AS membership_expires,
           um.started_at AS membership_started
    FROM utilisateurs u
    LEFT JOIN user_memberships um ON um.user_id = u.id
    LEFT JOIN memberships      m  ON m.id = um.membership_id
    WHERE u.id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Stats
$tmp = $db->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total),0) AS spent FROM commandes WHERE user_id=?");
$tmp->execute([$userId]);
$oStats = $tmp->fetch(PDO::FETCH_ASSOC);

$tmp = $db->prepare("SELECT COUNT(*) FROM saved_builds WHERE user_id=?");
$tmp->execute([$userId]);
$buildsCount = (int)$tmp->fetchColumn();

$tmp = $db->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id=?");
$tmp->execute([$userId]);
$wishlistCount = (int)$tmp->fetchColumn();

$tmp = $db->prepare("SELECT points FROM loyalty_points WHERE user_id=?");
$tmp->execute([$userId]);
$loyaltyPoints = (int)($tmp->fetchColumn() ?: 0);

// Orders tab
$tmp = $db->prepare("SELECT * FROM commandes WHERE user_id=? ORDER BY date_commande DESC");
$tmp->execute([$userId]);
$commandes = $tmp->fetchAll(PDO::FETCH_ASSOC);

// Builds tab (latest 6)
$tmp = $db->prepare("
    SELECT sb.*, cpu.nom AS cpu_name, gpu.nom AS gpu_name, ram.nom AS ram_name
    FROM saved_builds sb
    LEFT JOIN produits cpu ON cpu.id = sb.cpu_id
    LEFT JOIN produits gpu ON gpu.id = sb.gpu_id
    LEFT JOIN produits ram ON ram.id = sb.ram_id
    WHERE sb.user_id = ?
    ORDER BY sb.is_favorite DESC, sb.created_at DESC LIMIT 6
");
$tmp->execute([$userId]);
$builds = $tmp->fetchAll(PDO::FETCH_ASSOC);

// Wishlist tab (latest 6)
$tmp = $db->prepare("SELECT p.* FROM wishlist w JOIN produits p ON p.id=w.product_id WHERE w.user_id=? ORDER BY w.created_at DESC LIMIT 6");
$tmp->execute([$userId]);
$wishlistItems = $tmp->fetchAll(PDO::FETCH_ASSOC);

// Membership history
try {
    $tmp = $db->prepare("
        SELECT mh.*, m.name AS plan_name, m.color AS plan_color
        FROM membership_history mh
        JOIN memberships m ON m.id = mh.membership_id
        WHERE mh.user_id = ?
        ORDER BY mh.created_at DESC LIMIT 5
    ");
    $tmp->execute([$userId]);
    $membershipHistory = $tmp->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $membershipHistory = []; }

// Helpers
$initials  = strtoupper(mb_substr($user['prenom'] ?? 'U', 0, 1) . mb_substr($user['nom'] ?? '', 0, 1));
$avatarUrl = ($user['profile_picture'] ?? '') ? '/pcbuilding/' . $user['profile_picture'] : null;
$mSlug     = $user['membership_slug']  ?? 'free';
$mName     = $user['membership_name']  ?? 'Free';
$mColor    = $user['membership_color'] ?? '#8892a4';

function orderStatusBadge(string $s): string {
    $map = [
        'en_attente' => ['#fbbf24', 'En attente'],
        'confirmée'  => ['#34d399', 'Confirmée'],
        'expédiée'   => ['#38bdf8', 'Expédiée'],
        'livrée'     => ['#22c55e', 'Livrée'],
        'annulée'    => ['#f87171', 'Annulée'],
    ];
    [$color, $label] = $map[$s] ?? ['#8892a4', ucfirst($s)];
    return "<span class=\"order-status-badge\" style=\"color:{$color};border-color:{$color}44;background:{$color}18;\">{$label}</span>";
}
?>
<?php include "layout/header.php"; ?>

<style>
/* ── PROFILE DASHBOARD ──────────────────────────────────────── */
.profile-dashboard {
    padding: 40px 60px 80px;
    max-width: 1200px;
    margin: 0 auto;
    position: relative;
    z-index: 1;
}

/* Header card */
.profile-hero {
    background: linear-gradient(135deg, rgba(13,17,32,.9), rgba(11,15,26,.95));
    border: 1px solid rgba(168,85,247,.18);
    border-radius: 28px;
    padding: 36px 40px;
    display: flex;
    align-items: center;
    gap: 36px;
    margin-bottom: 28px;
    position: relative;
    overflow: hidden;
}
.profile-hero::before {
    content: '';
    position: absolute;
    width: 350px; height: 350px;
    background: radial-gradient(circle, rgba(168,85,247,.14) 0%, transparent 70%);
    top: -100px; right: -80px;
    pointer-events: none;
}

/* Avatar */
.profile-avatar-wrap { position: relative; flex-shrink: 0; }
.profile-avatar {
    width: 110px; height: 110px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--pink), var(--blue2));
    display: flex; align-items: center; justify-content: center;
    font-family: 'Orbitron', sans-serif;
    font-size: 36px; font-weight: 900;
    color: white;
    position: relative;
    overflow: hidden;
    box-shadow: 0 0 30px rgba(168,85,247,.4);
    border: 3px solid rgba(168,85,247,.35);
}
.profile-avatar img {
    width: 100%; height: 100%;
    object-fit: cover;
    position: absolute; inset: 0;
}
.avatar-edit-btn {
    position: absolute;
    bottom: 2px; right: 2px;
    width: 30px; height: 30px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--pink), var(--blue2));
    border: 2px solid var(--bg);
    color: white; font-size: 13px;
    cursor: pointer; display: flex; align-items: center; justify-content: center;
    transition: .2s;
}
.avatar-edit-btn:hover { transform: scale(1.15); }

/* Info */
.profile-hero-info { flex: 1; }
.profile-hero-name {
    font-family: 'Orbitron', sans-serif;
    font-size: 28px; font-weight: 900;
    color: white; margin-bottom: 8px;
    display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
}
.membership-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 4px 14px;
    border-radius: 50px;
    font-size: 11px; font-weight: 800;
    letter-spacing: 1px;
    font-family: 'Orbitron', sans-serif;
    border: 1px solid currentColor;
}
.profile-hero-email { color: var(--muted); font-size: 15px; margin-bottom: 6px; }
.profile-hero-since { color: #475569; font-size: 13px; }

/* Stats row */
.profile-stats {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 16px;
    margin-bottom: 28px;
}
.profile-stat-card {
    background: linear-gradient(180deg, var(--card), var(--bg));
    border: 1px solid rgba(168,85,247,.1);
    border-radius: 20px;
    padding: 20px 16px;
    text-align: center;
    transition: .25s;
}
.profile-stat-card:hover {
    border-color: rgba(168,85,247,.3);
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(0,0,0,.3);
}
.stat-icon { font-size: 22px; margin-bottom: 8px; }
.stat-value {
    font-family: 'Orbitron', sans-serif;
    font-size: 22px; font-weight: 900;
    background: linear-gradient(135deg, var(--blue), var(--pink));
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 4px;
}
.stat-label { font-size: 11px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: .5px; }

/* Tabs */
.profile-tabs-nav {
    display: flex; gap: 4px;
    background: rgba(13,17,32,.8);
    border: 1px solid rgba(168,85,247,.1);
    border-radius: 16px;
    padding: 6px;
    margin-bottom: 24px;
    flex-wrap: wrap;
}
.profile-tab-btn {
    flex: 1; min-width: 100px;
    padding: 10px 16px;
    border-radius: 12px;
    border: none;
    background: transparent;
    color: var(--muted);
    font-family: 'Rajdhani', sans-serif;
    font-size: 14px; font-weight: 700;
    cursor: pointer; transition: .2s;
    white-space: nowrap;
    text-align: center;
}
.profile-tab-btn:hover { color: white; background: rgba(168,85,247,.08); }
.profile-tab-btn.active {
    background: linear-gradient(135deg, var(--pink), var(--blue2));
    color: white;
    box-shadow: 0 4px 16px rgba(224,64,251,.3);
}

/* Tab panels */
.profile-tab-panel { display: none; animation: fadeUp .3s ease; }
.profile-tab-panel.active { display: block; }

/* Panel card */
.panel-card {
    background: linear-gradient(180deg, var(--card), var(--bg));
    border: 1px solid rgba(168,85,247,.1);
    border-radius: 24px;
    padding: 32px 36px;
    margin-bottom: 20px;
}
.panel-card h3 {
    font-family: 'Orbitron', sans-serif;
    font-size: 18px; color: white;
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 1px solid rgba(168,85,247,.1);
}

/* Info form */
.info-form { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.info-form .full { grid-column: 1 / -1; }
.form-group { display: flex; flex-direction: column; gap: 8px; }
.form-group label { color: white; font-size: 13px; font-weight: 700; letter-spacing: .5px; }
.form-group input {
    padding: 12px 16px;
    background: rgba(11,15,26,.9);
    border: 1px solid rgba(168,85,247,.18);
    border-radius: 12px;
    color: white;
    font-family: 'Rajdhani', sans-serif;
    font-size: 15px;
    outline: none;
    transition: .3s;
}
.form-group input:focus {
    border-color: var(--pink);
    box-shadow: 0 0 0 3px rgba(224,64,251,.1);
}
.form-group input[readonly] {
    opacity: .5; cursor: not-allowed;
}

/* Orders status badge */
.order-status-badge {
    display: inline-block;
    padding: 3px 12px;
    border-radius: 50px;
    font-size: 11px; font-weight: 700;
    border: 1px solid;
}

/* Mini builds grid */
.mini-builds-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 16px;
}
.mini-build-card {
    background: rgba(11,15,26,.8);
    border: 1px solid rgba(168,85,247,.1);
    border-radius: 16px;
    padding: 18px;
    transition: .25s;
}
.mini-build-card:hover { border-color: rgba(168,85,247,.3); transform: translateY(-2px); }
.mini-build-name { font-size: 15px; font-weight: 800; color: white; margin-bottom: 6px; }
.mini-build-comps { font-size: 12px; color: var(--muted); line-height: 1.7; }
.mini-build-price { font-family: 'Orbitron', sans-serif; font-size: 18px; color: var(--cyan); margin: 10px 0; }
.mini-build-actions { display: flex; gap: 8px; }
.mini-btn {
    flex: 1; text-align: center;
    padding: 8px 10px;
    border-radius: 10px;
    font-size: 12px; font-weight: 700;
    text-decoration: none;
    transition: .2s;
    border: 1px solid rgba(168,85,247,.3);
    color: var(--blue);
    background: rgba(168,85,247,.06);
}
.mini-btn:hover { background: rgba(168,85,247,.15); color: white; }

/* Mini wishlist grid */
.mini-wl-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 14px;
}
.mini-wl-card {
    background: rgba(11,15,26,.8);
    border: 1px solid rgba(168,85,247,.1);
    border-radius: 14px;
    padding: 14px;
    text-align: center;
    transition: .25s;
    text-decoration: none;
}
.mini-wl-card:hover { border-color: rgba(168,85,247,.3); transform: translateY(-2px); }
.mini-wl-card img { width: 100%; height: 90px; object-fit: contain; margin-bottom: 8px; filter: drop-shadow(0 0 6px rgba(168,85,247,.25)); }
.mini-wl-name { font-size: 11px; color: white; font-weight: 700; margin-bottom: 4px; line-height: 1.3; }
.mini-wl-price { font-family: 'Orbitron', sans-serif; font-size: 13px; color: var(--blue); }

/* Membership plan display */
.current-plan-card {
    background: linear-gradient(135deg, rgba(13,17,32,.9), rgba(11,15,26,.95));
    border-radius: 20px;
    padding: 28px;
    border: 2px solid;
    position: relative;
    overflow: hidden;
    margin-bottom: 20px;
}
.current-plan-card::before {
    content: '';
    position: absolute;
    width: 200px; height: 200px;
    border-radius: 50%;
    filter: blur(40px);
    top: -60px; right: -60px;
    opacity: .3;
    pointer-events: none;
    background: currentColor;
}
.plan-name-big {
    font-family: 'Orbitron', sans-serif;
    font-size: 26px; font-weight: 900;
    margin-bottom: 6px;
}
.plan-status-info { color: var(--muted); font-size: 14px; margin-bottom: 20px; }
.plan-features-list { list-style: none; display: flex; flex-direction: column; gap: 8px; }
.plan-features-list li {
    display: flex; align-items: center; gap: 10px;
    color: var(--muted); font-size: 14px;
}
.plan-features-list li::before { content: '✓'; font-weight: 900; flex-shrink: 0; }

/* Membership history */
.mh-row {
    display: flex; align-items: center; gap: 14px;
    padding: 12px 0;
    border-bottom: 1px solid rgba(255,255,255,.04);
}
.mh-row:last-child { border-bottom: none; }
.mh-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.mh-action { font-size: 13px; font-weight: 700; color: white; }
.mh-plan  { font-size: 12px; color: var(--muted); }
.mh-date  { font-size: 11px; color: #475569; margin-left: auto; }

/* Avatar upload zone */
.avatar-upload-zone {
    border: 2px dashed rgba(168,85,247,.3);
    border-radius: 16px;
    padding: 30px;
    text-align: center;
    cursor: pointer;
    transition: .25s;
    position: relative;
}
.avatar-upload-zone:hover { border-color: rgba(168,85,247,.6); background: rgba(168,85,247,.04); }
.avatar-upload-zone input[type="file"] {
    position: absolute; inset: 0; opacity: 0; cursor: pointer;
}
.avatar-preview-wrap { display: flex; align-items: center; gap: 24px; margin-bottom: 20px; }
.avatar-preview-current {
    width: 80px; height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--pink), var(--blue2));
    display: flex; align-items: center; justify-content: center;
    font-family: 'Orbitron', sans-serif;
    font-size: 24px; font-weight: 900; color: white;
    overflow: hidden; flex-shrink: 0;
    border: 2px solid rgba(168,85,247,.3);
}
.avatar-preview-current img { width: 100%; height: 100%; object-fit: cover; }

/* Alert */
.profile-alert {
    padding: 14px 20px;
    border-radius: 14px;
    margin-bottom: 20px;
    font-size: 14px; font-weight: 600;
}
.profile-alert.success {
    background: rgba(34,197,94,.1);
    border: 1px solid rgba(34,197,94,.35);
    color: #86efac;
}
.profile-alert.error {
    background: rgba(239,68,68,.1);
    border: 1px solid rgba(239,68,68,.35);
    color: #fca5a5;
}

/* Loyalty display */
.loyalty-display {
    display: flex; align-items: center; gap: 20px;
    background: linear-gradient(135deg, rgba(245,158,11,.08), rgba(251,191,36,.04));
    border: 1px solid rgba(245,158,11,.25);
    border-radius: 16px;
    padding: 20px 24px;
    margin-bottom: 20px;
}
.loyalty-pts { font-family: 'Orbitron', sans-serif; font-size: 36px; font-weight: 900; color: #fbbf24; }
.loyalty-label { font-size: 13px; color: var(--muted); }

@media(max-width: 900px) {
    .profile-dashboard { padding: 20px 16px 60px; }
    .profile-hero { flex-direction: column; text-align: center; padding: 28px 20px; }
    .profile-stats { grid-template-columns: repeat(3,1fr); }
    .profile-tabs-nav { gap: 2px; }
    .profile-tab-btn { font-size: 12px; padding: 9px 10px; }
    .info-form { grid-template-columns: 1fr; }
    .panel-card { padding: 22px 18px; }
    .mini-builds-grid { grid-template-columns: 1fr; }
}
@media(max-width: 600px) {
    .profile-stats { grid-template-columns: repeat(2,1fr); }
    .profile-hero-name { font-size: 20px; }
}
</style>

<?php include "layout/header.php"; ?>

<div class="profile-dashboard">

    <?php if ($success): ?>
    <div class="profile-alert success">✓ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="profile-alert error">✕ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- ── Profile Hero ─────────────────────────────────────── -->
    <div class="profile-hero">
        <div class="profile-avatar-wrap">
            <div class="profile-avatar">
                <?php if ($avatarUrl): ?>
                    <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="Avatar">
                <?php else: ?>
                    <?= htmlspecialchars($initials) ?>
                <?php endif; ?>
            </div>
            <button class="avatar-edit-btn" onclick="switchTab('security')" title="Modifier la photo">✎</button>
        </div>
        <div class="profile-hero-info">
            <div class="profile-hero-name">
                <?= htmlspecialchars(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')) ?>
                <?php if ($mSlug !== 'free' && ($user['badge_label'] ?? '')): ?>
                <span class="membership-badge" style="color:<?= htmlspecialchars($mColor) ?>;border-color:<?= htmlspecialchars($mColor) ?>44;background:<?= htmlspecialchars($mColor) ?>18;">
                    <?= $mSlug === 'pro_gamer' ? '⚡' : '★' ?> <?= htmlspecialchars($user['badge_label']) ?>
                </span>
                <?php endif; ?>
            </div>
            <div class="profile-hero-email">📧 <?= htmlspecialchars($user['email'] ?? '') ?></div>
            <?php if (!empty($user['phone'])): ?>
            <div class="profile-hero-since">📱 <?= htmlspecialchars($user['phone']) ?></div>
            <?php endif; ?>
            <div class="profile-hero-since">🗓 Membre depuis <?= date('M Y', strtotime($user['date_creation'] ?? 'now')) ?></div>
        </div>
        <div style="text-align:right;flex-shrink:0;">
            <?php if ($mSlug === 'free'): ?>
            <a href="membership.php" class="btn" style="padding:12px 22px;font-size:12px;">Passer Premium</a>
            <?php else: ?>
            <a href="membership.php" class="btn btn-secondary" style="padding:10px 18px;font-size:12px;">Mon Plan</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- ── Stats Row ─────────────────────────────────────────── -->
    <div class="profile-stats">
        <div class="profile-stat-card">
            <div class="stat-icon">🛒</div>
            <div class="stat-value"><?= (int)($oStats['cnt'] ?? 0) ?></div>
            <div class="stat-label">Commandes</div>
        </div>
        <div class="profile-stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-value"><?= number_format((float)($oStats['spent'] ?? 0), 0, ',', ' ') ?></div>
            <div class="stat-label">DH Dépensés</div>
        </div>
        <div class="profile-stat-card">
            <div class="stat-icon">🖥</div>
            <div class="stat-value"><?= $buildsCount ?></div>
            <div class="stat-label">Builds Sauvegardés</div>
        </div>
        <div class="profile-stat-card">
            <div class="stat-icon">♡</div>
            <div class="stat-value"><?= $wishlistCount ?></div>
            <div class="stat-label">Wishlist</div>
        </div>
        <div class="profile-stat-card">
            <div class="stat-icon">⭐</div>
            <div class="stat-value"><?= $loyaltyPoints ?></div>
            <div class="stat-label">Points Fidélité</div>
        </div>
    </div>

    <!-- ── Tab Navigation ────────────────────────────────────── -->
    <div class="profile-tabs-nav" id="profileTabsNav">
        <button class="profile-tab-btn <?= $activeTab==='info'       ? 'active' : '' ?>" onclick="switchTab('info')">👤 Infos</button>
        <button class="profile-tab-btn <?= $activeTab==='orders'     ? 'active' : '' ?>" onclick="switchTab('orders')">📦 Commandes</button>
        <button class="profile-tab-btn <?= $activeTab==='builds'     ? 'active' : '' ?>" onclick="switchTab('builds')">🖥 Builds</button>
        <button class="profile-tab-btn <?= $activeTab==='wishlist'   ? 'active' : '' ?>" onclick="switchTab('wishlist')">♡ Wishlist</button>
        <button class="profile-tab-btn <?= $activeTab==='membership' ? 'active' : '' ?>" onclick="switchTab('membership')">👑 Membership</button>
        <button class="profile-tab-btn <?= $activeTab==='security'   ? 'active' : '' ?>" onclick="switchTab('security')">🔒 Sécurité</button>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         TAB 1 — PERSONAL INFO
    ══════════════════════════════════════════════════════════ -->
    <div class="profile-tab-panel <?= $activeTab==='info' ? 'active' : '' ?>" id="tab-info">
        <div class="panel-card">
            <h3>Informations Personnelles</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_info">
                <div class="info-form">
                    <div class="form-group">
                        <label>Prénom</label>
                        <input type="text" name="prenom" value="<?= htmlspecialchars($user['prenom'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Nom</label>
                        <input type="text" name="nom" value="<?= htmlspecialchars($user['nom'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="tel" name="phone" placeholder="+212 6XX XXX XXX" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                    </div>
                    <div class="form-group full">
                        <label>Rôle</label>
                        <input type="text" value="<?= htmlspecialchars(ucfirst($user['role'] ?? 'user')) ?>" readonly>
                    </div>
                </div>
                <div style="margin-top:24px;">
                    <button type="submit" class="btn" style="padding:12px 32px;">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         TAB 2 — ORDERS
    ══════════════════════════════════════════════════════════ -->
    <div class="profile-tab-panel <?= $activeTab==='orders' ? 'active' : '' ?>" id="tab-orders">
        <div class="panel-card">
            <h3>Historique des Commandes <span style="font-size:13px;color:var(--muted);font-family:Rajdhani;">(<?= count($commandes) ?>)</span></h3>

            <?php if (empty($commandes)): ?>
            <div style="text-align:center;padding:50px;color:var(--muted);">
                <div style="font-size:48px;margin-bottom:16px;">📦</div>
                <p>Aucune commande pour le moment.</p>
                <a href="products.php" class="btn" style="margin-top:16px;display:inline-block;">Voir les produits</a>
            </div>
            <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Référence</th>
                            <th>Total</th>
                            <th>Paiement</th>
                            <th>Statut</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($commandes as $cmd): ?>
                        <tr>
                            <td style="color:var(--blue);font-weight:700;"><?= htmlspecialchars($cmd['reference']) ?></td>
                            <td style="color:white;font-weight:700;"><?= number_format((float)$cmd['total'], 0, ',', ' ') ?> DH</td>
                            <td><?= htmlspecialchars($cmd['mode_paiement']) ?></td>
                            <td><?= orderStatusBadge($cmd['statut'] ?? '') ?></td>
                            <td><?= date('d/m/Y', strtotime($cmd['date_commande'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         TAB 3 — SAVED BUILDS
    ══════════════════════════════════════════════════════════ -->
    <div class="profile-tab-panel <?= $activeTab==='builds' ? 'active' : '' ?>" id="tab-builds">
        <div class="panel-card">
            <h3>
                Builds PC Sauvegardés
                <span style="font-size:13px;color:var(--muted);font-family:Rajdhani;">(<?= $buildsCount ?>)</span>
                <?php if ($mSlug === 'free'): ?>
                <span style="font-size:11px;color:#fbbf24;background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.3);border-radius:50px;padding:2px 10px;margin-left:6px;">Max 3 — Free</span>
                <?php endif; ?>
            </h3>
            <?php if (empty($builds)): ?>
            <div style="text-align:center;padding:50px;color:var(--muted);">
                <div style="font-size:48px;margin-bottom:16px;">🖥</div>
                <p>Aucun build sauvegardé.</p>
                <a href="pc_builder.php" class="btn" style="margin-top:16px;display:inline-block;">Créer un Build</a>
            </div>
            <?php else: ?>
            <div class="mini-builds-grid">
                <?php foreach ($builds as $b): ?>
                <div class="mini-build-card <?= $b['is_favorite'] ? 'fav' : '' ?>" style="<?= $b['is_favorite'] ? 'border-color:rgba(245,158,11,.35)' : '' ?>">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                        <?php if ($b['is_favorite']): ?><span style="color:#fbbf24;">★</span><?php endif; ?>
                        <div class="mini-build-name"><?= htmlspecialchars($b['name'] ?? 'Build sans nom') ?></div>
                    </div>
                    <div class="mini-build-comps">
                        <?php if ($b['cpu_name']): ?><div>CPU: <?= htmlspecialchars($b['cpu_name']) ?></div><?php endif; ?>
                        <?php if ($b['gpu_name']): ?><div>GPU: <?= htmlspecialchars($b['gpu_name']) ?></div><?php endif; ?>
                        <?php if ($b['ram_name']): ?><div>RAM: <?= htmlspecialchars($b['ram_name']) ?></div><?php endif; ?>
                    </div>
                    <div class="mini-build-price"><?= number_format((float)($b['total_price'] ?? 0), 0, ',', ' ') ?> DH</div>
                    <?php if ($b['gaming_score']): ?>
                    <div style="font-size:11px;color:var(--muted);margin-bottom:10px;">
                        🎮 <?= (int)$b['gaming_score'] ?>  🎬 <?= (int)($b['streaming_score'] ?? 0) ?>  💼 <?= (int)($b['productivity_score'] ?? 0) ?>
                    </div>
                    <?php endif; ?>
                    <div class="mini-build-actions">
                        <a href="add_saved_build_to_cart.php?id=<?= (int)$b['id'] ?>" class="mini-btn">🛒 Acheter</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if ($buildsCount > 6): ?>
            <div style="text-align:center;margin-top:20px;">
                <a href="saved_builds.php" class="btn btn-secondary">Voir tous les builds (<?= $buildsCount ?>)</a>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         TAB 4 — WISHLIST
    ══════════════════════════════════════════════════════════ -->
    <div class="profile-tab-panel <?= $activeTab==='wishlist' ? 'active' : '' ?>" id="tab-wishlist">
        <div class="panel-card">
            <h3>Ma Wishlist <span style="font-size:13px;color:var(--muted);font-family:Rajdhani;">(<?= $wishlistCount ?>)</span></h3>
            <?php if (empty($wishlistItems)): ?>
            <div style="text-align:center;padding:50px;color:var(--muted);">
                <div style="font-size:48px;margin-bottom:16px;">♡</div>
                <p>Votre wishlist est vide.</p>
                <a href="products.php" class="btn" style="margin-top:16px;display:inline-block;">Découvrir les produits</a>
            </div>
            <?php else: ?>
            <div class="mini-wl-grid">
                <?php foreach ($wishlistItems as $p): ?>
                <a href="product_details.php?id=<?= (int)$p['id'] ?>" class="mini-wl-card">
                    <img src="/pcbuilding/public/images/produits/<?= htmlspecialchars($p['image'] ?? '') ?>"
                         alt="<?= htmlspecialchars($p['nom']) ?>"
                         onerror="this.style.display='none'">
                    <div class="mini-wl-name"><?= htmlspecialchars(mb_strimwidth($p['nom'], 0, 40, '…')) ?></div>
                    <div class="mini-wl-price"><?= number_format((float)$p['prix'], 0, ',', ' ') ?> DH</div>
                </a>
                <?php endforeach; ?>
            </div>
            <?php if ($wishlistCount > 6): ?>
            <div style="text-align:center;margin-top:20px;">
                <a href="wishlist.php" class="btn btn-secondary">Voir toute la wishlist (<?= $wishlistCount ?>)</a>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         TAB 5 — MEMBERSHIP
    ══════════════════════════════════════════════════════════ -->
    <div class="profile-tab-panel <?= $activeTab==='membership' ? 'active' : '' ?>" id="tab-membership">

        <!-- Loyalty points -->
        <div class="loyalty-display">
            <div>
                <div class="loyalty-pts"><?= number_format($loyaltyPoints) ?> pts</div>
                <div class="loyalty-label">Points Fidélité</div>
            </div>
            <div style="flex:1;color:var(--muted);font-size:13px;line-height:1.8;">
                Gagnez des points à chaque achat, chaque spin de la roue et via votre membership.<br>
                Utilisez vos points pour obtenir des réductions lors du checkout.
            </div>
        </div>

        <!-- Current plan card -->
        <div class="current-plan-card" style="border-color:<?= htmlspecialchars($mColor) ?>44;color:<?= htmlspecialchars($mColor) ?>;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
                <div>
                    <div class="plan-name-big" style="color:<?= htmlspecialchars($mColor) ?>;"><?= htmlspecialchars($mName) ?></div>
                    <div class="plan-status-info">
                        <?php if ($user['membership_expires']): ?>
                            Expire le <?= date('d/m/Y', strtotime($user['membership_expires'])) ?>
                        <?php elseif ($mSlug === 'free'): ?>
                            Plan gratuit — sans expiration
                        <?php else: ?>
                            Abonnement actif
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($mSlug !== 'pro_gamer'): ?>
                <a href="membership.php" class="btn" style="padding:10px 22px;font-size:12px;">
                    <?= $mSlug === 'free' ? 'Passer Premium' : 'Passer Pro Gamer' ?>
                </a>
                <?php endif; ?>
            </div>

            <ul class="plan-features-list">
                <?php if ($mSlug === 'free'): ?>
                <li style="color:var(--muted);">Acheter des produits</li>
                <li style="color:var(--muted);">Sauvegarder jusqu'à 3 configs</li>
                <li style="color:var(--muted);">Support standard</li>
                <?php elseif ($mSlug === 'premium'): ?>
                <li style="color:<?= htmlspecialchars($mColor) ?>;">Builds illimités</li>
                <li style="color:<?= htmlspecialchars($mColor) ?>;">5% de réduction sur les produits</li>
                <li style="color:<?= htmlspecialchars($mColor) ?>;">Accès aux promotions exclusives</li>
                <li style="color:<?= htmlspecialchars($mColor) ?>;">Support prioritaire</li>
                <?php elseif ($mSlug === 'pro_gamer'): ?>
                <li style="color:<?= htmlspecialchars($mColor) ?>;">Tous les avantages Premium</li>
                <li style="color:<?= htmlspecialchars($mColor) ?>;">10% de réduction permanente</li>
                <li style="color:<?= htmlspecialchars($mColor) ?>;">Livraison gratuite</li>
                <li style="color:<?= htmlspecialchars($mColor) ?>;">Accès anticipé aux offres</li>
                <li style="color:<?= htmlspecialchars($mColor) ?>;">Analyse performances PC avancée</li>
                <?php endif; ?>
            </ul>
        </div>

        <?php if (!empty($membershipHistory)): ?>
        <div class="panel-card">
            <h3>Historique Membership</h3>
            <?php foreach ($membershipHistory as $mh): ?>
            <div class="mh-row">
                <div class="mh-dot" style="background:<?= htmlspecialchars($mh['plan_color'] ?? '#8892a4') ?>;"></div>
                <div>
                    <div class="mh-action"><?= ucfirst($mh['action']) ?></div>
                    <div class="mh-plan"><?= htmlspecialchars($mh['plan_name'] ?? '') ?></div>
                </div>
                <div class="mh-date"><?= date('d/m/Y', strtotime($mh['created_at'])) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div style="text-align:center;padding:10px;">
            <a href="membership.php" class="btn" style="padding:14px 40px;">Voir tous les plans</a>
        </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         TAB 6 — SECURITY
    ══════════════════════════════════════════════════════════ -->
    <div class="profile-tab-panel <?= $activeTab==='security' ? 'active' : '' ?>" id="tab-security">

        <!-- Profile picture -->
        <div class="panel-card">
            <h3>Photo de Profil</h3>
            <div class="avatar-preview-wrap">
                <div class="avatar-preview-current">
                    <?php if ($avatarUrl): ?>
                        <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="Avatar" id="previewImg">
                    <?php else: ?>
                        <span id="previewInitials"><?= htmlspecialchars($initials) ?></span>
                        <img id="previewImg" style="display:none;">
                    <?php endif; ?>
                </div>
                <div>
                    <div style="color:white;font-weight:700;margin-bottom:6px;">Photo de profil</div>
                    <div style="color:var(--muted);font-size:13px;line-height:1.6;">
                        JPG, PNG ou WEBP — max 5 Mo<br>
                        Recommandé : 400×400 px
                    </div>
                </div>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_avatar">
                <div class="avatar-upload-zone" id="dropZone">
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" id="avatarInput" onchange="previewAvatar(this)">
                    <div id="dropZoneContent">
                        <div style="font-size:32px;margin-bottom:8px;">📷</div>
                        <div style="color:white;font-weight:700;margin-bottom:4px;">Glisser une image ou cliquer</div>
                        <div style="font-size:12px;color:var(--muted);">JPG, PNG, WEBP — 5 Mo max</div>
                    </div>
                </div>
                <div style="display:flex;gap:12px;margin-top:16px;">
                    <button type="submit" class="btn" style="padding:11px 28px;font-size:13px;">Télécharger</button>
                </div>
            </form>
            <?php if ($user['profile_picture']): ?>
            <form method="POST" style="margin-top:10px;">
                <input type="hidden" name="action" value="delete_avatar">
                <button type="submit" class="btn btn-secondary" style="padding:10px 22px;font-size:13px;color:#f87171;border-color:rgba(248,113,113,.4);">Supprimer la photo</button>
            </form>
            <?php endif; ?>
        </div>

        <!-- Change password -->
        <div class="panel-card">
            <h3>Changer le Mot de Passe</h3>
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                <div class="info-form">
                    <div class="form-group full">
                        <label>Mot de passe actuel</label>
                        <input type="password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label>Nouveau mot de passe</label>
                        <input type="password" name="new_password" minlength="6" required>
                    </div>
                    <div class="form-group">
                        <label>Confirmer le nouveau</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                </div>
                <div style="margin-top:20px;">
                    <button type="submit" class="btn" style="padding:12px 32px;">Changer le mot de passe</button>
                </div>
            </form>
        </div>
    </div>

</div><!-- .profile-dashboard -->

<script>
function switchTab(name) {
    document.querySelectorAll('.profile-tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.profile-tab-btn').forEach(b => b.classList.remove('active'));
    const panel = document.getElementById('tab-' + name);
    if (panel) panel.classList.add('active');
    const btn = document.querySelector('[onclick="switchTab(\'' + name + '\')"]');
    if (btn) btn.classList.add('active');
    history.replaceState(null, '', '?tab=' + name);
}

function previewAvatar(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    const reader = new FileReader();
    reader.onload = e => {
        const img = document.getElementById('previewImg');
        const ini = document.getElementById('previewInitials');
        if (img) { img.src = e.target.result; img.style.display = 'block'; }
        if (ini) ini.style.display = 'none';
        const zoneContent = document.getElementById('dropZoneContent');
        if (zoneContent) zoneContent.innerHTML = '<div style="font-size:13px;color:#34d399;font-weight:700;">✓ ' + file.name + '</div>';
    };
    reader.readAsDataURL(file);
}

// Drag & drop
const dropZone = document.getElementById('dropZone');
if (dropZone) {
    dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.style.borderColor = 'var(--pink)'; });
    dropZone.addEventListener('dragleave', () => { dropZone.style.borderColor = ''; });
    dropZone.addEventListener('drop', e => {
        e.preventDefault();
        dropZone.style.borderColor = '';
        const dt = e.dataTransfer;
        if (dt.files.length) {
            const input = document.getElementById('avatarInput');
            input.files = dt.files;
            previewAvatar(input);
        }
    });
}
</script>

<?php include "layout/footer.php"; ?>
