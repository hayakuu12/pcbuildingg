<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/database.php";
$db = Database::getConnection();

$success = '';
$error   = '';

// ── Admin actions ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $uid    = (int)($_POST['user_id'] ?? 0);
    $planId = (int)($_POST['plan_id'] ?? 1);
    $adminId = (int)$_SESSION['user_id'];

    if ($action === 'set_plan' && $uid && in_array($planId, [1,2,3], true)) {
        $expires = $planId > 1 ? date('Y-m-d H:i:s', strtotime('+1 year')) : null;
        $db->prepare("
            INSERT INTO user_memberships (user_id, membership_id, status, started_at, expires_at)
            VALUES (?,?,'active',NOW(),?)
            ON DUPLICATE KEY UPDATE membership_id=VALUES(membership_id), status='active', started_at=NOW(), expires_at=VALUES(expires_at)
        ")->execute([$uid, $planId, $expires]);
        $db->prepare("INSERT INTO membership_history (user_id, membership_id, action, performed_by) VALUES (?,?,'upgrade',?)")
           ->execute([$uid, $planId, $adminId]);
        $success = 'Plan mis à jour.';
    }

    if ($action === 'suspend' && $uid) {
        $db->prepare("UPDATE user_memberships SET status='suspended' WHERE user_id=?")->execute([$uid]);
        $db->prepare("INSERT INTO membership_history (user_id, membership_id, action, notes, performed_by) SELECT user_id, membership_id, 'suspend', 'Suspendu par admin', ? FROM user_memberships WHERE user_id=?")
           ->execute([$adminId, $uid]);
        $success = 'Membership suspendu.';
    }

    if ($action === 'reactivate' && $uid) {
        $db->prepare("UPDATE user_memberships SET status='active' WHERE user_id=?")->execute([$uid]);
        $success = 'Membership réactivé.';
    }

    if ($action === 'add_loyalty' && $uid) {
        $pts = (int)($_POST['points'] ?? 0);
        if ($pts > 0 && $pts <= 10000) {
            $db->prepare("INSERT INTO loyalty_points (user_id, points) VALUES (?,?) ON DUPLICATE KEY UPDATE points=points+?")
               ->execute([$uid, $pts, $pts]);
            try {
                $db->prepare("INSERT INTO loyalty_transactions (user_id, points, type, description) VALUES (?,?,'bonus','Admin: ajout de points')")
                   ->execute([$uid, $pts]);
            } catch(Exception $e) {}
            $success = "$pts points ajoutés.";
        }
    }
}

// ── Stats ─────────────────────────────────────────────────────
$stats = [];
try {
    $rows = $db->query("
        SELECT m.name, m.color, COUNT(um.user_id) AS cnt
        FROM memberships m
        LEFT JOIN user_memberships um ON um.membership_id = m.id AND um.status='active'
        WHERE m.is_active=1
        GROUP BY m.id
        ORDER BY m.id
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) $stats[] = $r;
} catch(Exception $e) {}

// ── Members list ──────────────────────────────────────────────
$members = $db->query("
    SELECT u.id, u.nom, u.prenom, u.email, u.profile_picture,
           COALESCE(m.name,'Free') AS plan_name,
           COALESCE(m.slug,'free') AS plan_slug,
           COALESCE(m.color,'#8892a4') AS plan_color,
           COALESCE(m.id,1) AS plan_id,
           COALESCE(um.status,'active') AS membership_status,
           um.started_at, um.expires_at,
           COALESCE(lp.points,0) AS loyalty_points
    FROM utilisateurs u
    LEFT JOIN user_memberships um ON um.user_id = u.id
    LEFT JOIN memberships m ON m.id = um.membership_id
    LEFT JOIN loyalty_points lp ON lp.user_id = u.id
    WHERE u.role != 'admin'
    ORDER BY m.id DESC, u.nom ASC
")->fetchAll(PDO::FETCH_ASSOC);

$plans = $db->query("SELECT * FROM memberships WHERE is_active=1 ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

include "../layout/header.php";
?>

<style>
.admin-memberships { padding: 60px 60px 80px; position: relative; z-index: 1; }

.stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 40px; }
.stat-box {
    background: linear-gradient(180deg,var(--card),var(--bg));
    border: 1px solid rgba(168,85,247,.1);
    border-radius: 20px; padding: 24px 20px; text-align: center;
    transition: .25s;
}
.stat-box:hover { transform:translateY(-3px); border-color:rgba(168,85,247,.3); }
.stat-box-val { font-family:'Orbitron',sans-serif; font-size:30px; font-weight:900; margin-bottom:6px; }
.stat-box-lbl { font-size:12px; color:var(--muted); font-weight:600; text-transform:uppercase; letter-spacing:.5px; }

.plan-select {
    padding: 7px 12px;
    background: rgba(11,15,26,.9);
    border: 1px solid rgba(168,85,247,.25);
    border-radius: 10px;
    color: white;
    font-size: 13px;
    outline: none;
    cursor: pointer;
}
.action-btn {
    padding: 6px 14px;
    border-radius: 8px;
    border: 1px solid;
    font-size: 12px; font-weight: 700;
    cursor: pointer; transition: .2s;
    background: transparent;
}
.action-btn:hover { opacity: .75; }

.member-avatar {
    width: 36px; height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--pink), var(--blue2));
    display: inline-flex; align-items: center; justify-content: center;
    font-size: 13px; font-weight: 900; color: white;
    overflow: hidden; flex-shrink: 0; vertical-align: middle;
    margin-right: 8px;
}
.member-avatar img { width:100%; height:100%; object-fit:cover; }

.m-badge {
    display:inline-block; padding:2px 10px; border-radius:50px;
    font-size:10px; font-weight:800; font-family:'Orbitron',sans-serif;
    letter-spacing:.5px; border:1px solid;
}
.admin-alert { padding:14px 20px; border-radius:14px; margin-bottom:24px; font-size:14px; font-weight:600; }
.admin-alert.success { background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.35);color:#86efac; }
.admin-alert.error   { background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.35);color:#fca5a5; }

.pts-input {
    width: 80px; padding: 6px 10px;
    background: rgba(11,15,26,.9);
    border: 1px solid rgba(168,85,247,.25);
    border-radius: 8px; color: white; font-size: 12px;
    outline: none;
}
@media(max-width:900px) {
    .admin-memberships { padding: 30px 16px; }
    .stats-row { grid-template-columns: repeat(2,1fr); }
}
</style>

<section class="admin-memberships">

    <div class="top-bar">
        <h1>Gestion Memberships</h1>
        <a href="dashboard.php" class="btn btn-secondary" style="padding:10px 22px;font-size:13px;">← Dashboard</a>
    </div>

    <?php if ($success): ?>
    <div class="admin-alert success">✓ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="admin-alert error">✕ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- ── Stats ─────────────────────────────────────────────── -->
    <div class="stats-row">
        <?php foreach ($stats as $s): ?>
        <div class="stat-box" style="border-top:3px solid <?= htmlspecialchars($s['color']) ?>;">
            <div class="stat-box-val" style="color:<?= htmlspecialchars($s['color']) ?>;"><?= (int)$s['cnt'] ?></div>
            <div class="stat-box-lbl"><?= htmlspecialchars($s['name']) ?></div>
        </div>
        <?php endforeach; ?>
        <div class="stat-box">
            <div class="stat-box-val" style="color:var(--blue);"><?= count($members) ?></div>
            <div class="stat-box-lbl">Total membres</div>
        </div>
    </div>

    <!-- ── Members table ─────────────────────────────────────── -->
    <div style="overflow-x:auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Membre</th>
                    <th>Email</th>
                    <th>Plan</th>
                    <th>Statut</th>
                    <th>Expiration</th>
                    <th>Points</th>
                    <th>Changer Plan</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($members as $m):
                    $initials = strtoupper(mb_substr($m['prenom'], 0, 1) . mb_substr($m['nom'], 0, 1));
                    $avatarUrl = $m['profile_picture'] ? '/pcbuilding/' . $m['profile_picture'] : null;
                ?>
                <tr>
                    <td>
                        <div class="member-avatar">
                            <?php if ($avatarUrl): ?>
                                <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="">
                            <?php else: ?>
                                <?= htmlspecialchars($initials) ?>
                            <?php endif; ?>
                        </div>
                        <?= htmlspecialchars($m['prenom'] . ' ' . $m['nom']) ?>
                    </td>
                    <td style="font-size:13px;"><?= htmlspecialchars($m['email']) ?></td>
                    <td>
                        <span class="m-badge" style="color:<?= htmlspecialchars($m['plan_color']) ?>;border-color:<?= htmlspecialchars($m['plan_color']) ?>44;background:<?= htmlspecialchars($m['plan_color']) ?>18;">
                            <?= htmlspecialchars($m['plan_name']) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($m['membership_status'] === 'suspended'): ?>
                            <span style="color:#f87171;font-size:12px;font-weight:700;">Suspendu</span>
                        <?php elseif ($m['membership_status'] === 'active'): ?>
                            <span style="color:#22c55e;font-size:12px;font-weight:700;">Actif</span>
                        <?php else: ?>
                            <span style="color:var(--muted);font-size:12px;"><?= htmlspecialchars($m['membership_status']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:12px;color:var(--muted);">
                        <?= $m['expires_at'] ? date('d/m/Y', strtotime($m['expires_at'])) : '—' ?>
                    </td>
                    <td style="color:#fbbf24;font-weight:700;"><?= number_format((int)$m['loyalty_points']) ?></td>
                    <td>
                        <form method="POST" style="display:flex;gap:6px;align-items:center;">
                            <input type="hidden" name="action" value="set_plan">
                            <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                            <select name="plan_id" class="plan-select">
                                <?php foreach ($plans as $p): ?>
                                <option value="<?= (int)$p['id'] ?>" <?= ($p['id'] == $m['plan_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="action-btn" style="color:var(--blue);border-color:rgba(168,85,247,.35);">✓</button>
                        </form>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <?php if ($m['membership_status'] === 'active'): ?>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="action" value="suspend">
                                <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                                <button type="submit" class="action-btn" style="color:#fbbf24;border-color:rgba(251,191,36,.35);" title="Suspendre">⏸</button>
                            </form>
                            <?php else: ?>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="action" value="reactivate">
                                <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                                <button type="submit" class="action-btn" style="color:#22c55e;border-color:rgba(34,197,94,.35);" title="Réactiver">▶</button>
                            </form>
                            <?php endif; ?>
                            <form method="POST" style="margin:0;display:flex;gap:4px;align-items:center;">
                                <input type="hidden" name="action" value="add_loyalty">
                                <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                                <input type="number" name="points" class="pts-input" placeholder="pts" min="1" max="10000">
                                <button type="submit" class="action-btn" style="color:#f59e0b;border-color:rgba(245,158,11,.35);" title="Ajouter points">⭐</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</section>

<?php include "../layout/footer.php"; ?>
