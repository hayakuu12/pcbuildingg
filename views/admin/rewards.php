<?php
session_start();
if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php"); exit;
}
require_once "../../config/database.php";
$db = Database::getConnection();

// Ensure wheel_schedule table exists
$db->exec("CREATE TABLE IF NOT EXISTS wheel_schedule (
    id          INT         NOT NULL DEFAULT 1,
    mode        ENUM('seasonal','days_of_week','date_range','always','never') NOT NULL DEFAULT 'seasonal',
    active_days VARCHAR(20)          DEFAULT NULL,
    date_from   DATE                 DEFAULT NULL,
    date_to     DATE                 DEFAULT NULL,
    updated_at  TIMESTAMP            DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$db->exec("INSERT IGNORE INTO wheel_schedule (id, mode) VALUES (1, 'seasonal')");

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $id    = intval($_POST['id']);
        $label = htmlspecialchars(trim($_POST['label'] ?? ''), ENT_QUOTES);
        $prob  = floatval($_POST['probability'] ?? 10);
        $val   = floatval($_POST['value'] ?? 0);
        $emoji = htmlspecialchars(trim($_POST['emoji'] ?? '🎁'), ENT_QUOTES);
        $color = htmlspecialchars(trim($_POST['color'] ?? '#38bdf8'), ENT_QUOTES);
        $db->prepare("UPDATE spin_rewards SET label=?,probability=?,value=?,emoji=?,color=? WHERE id=?")->execute([$label,$prob,$val,$emoji,$color,$id]);
        $msg = '<div class="msg-ok">Récompense mise à jour.</div>';
    }

    if ($action === 'toggle') {
        $db->prepare("UPDATE spin_rewards SET is_active=1-is_active WHERE id=?")->execute([intval($_POST['id'])]);
    }

    if ($action === 'save_schedule') {
        $mode = in_array($_POST['sched_mode'] ?? '', ['seasonal','days_of_week','date_range','always','never'])
            ? $_POST['sched_mode'] : 'seasonal';
        $days      = null;
        $dateFrom  = null;
        $dateTo    = null;

        if ($mode === 'days_of_week') {
            $raw  = array_map('intval', (array)($_POST['sched_days'] ?? []));
            $valid = array_filter($raw, fn($d) => $d >= 1 && $d <= 7);
            $days = $valid ? implode(',', $valid) : null;
        } elseif ($mode === 'date_range') {
            $dateFrom = $_POST['sched_from'] ?? null;
            $dateTo   = $_POST['sched_to']   ?? null;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$dateFrom)) $dateFrom = null;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$dateTo))   $dateTo   = null;
        }

        $db->prepare("UPDATE wheel_schedule SET mode=?, active_days=?, date_from=?, date_to=? WHERE id=1")
           ->execute([$mode, $days, $dateFrom, $dateTo]);
        $msg = '<div class="msg-ok">Planification de la roue enregistrée.</div>';
    }
}

$rewards  = $db->query("SELECT * FROM spin_rewards ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$spinLogs = $db->query("SELECT us.*, u.nom, u.prenom, sr.label AS reward_label FROM user_spins us JOIN utilisateurs u ON u.id=us.user_id LEFT JOIN spin_rewards sr ON sr.id=us.reward_id ORDER BY us.spun_at DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
$schedule = $db->query("SELECT * FROM wheel_schedule WHERE id=1")->fetch(PDO::FETCH_ASSOC);

include "../layout/header.php";
?>

<style>
.reward-row { background:#0d1424;border:1px solid rgba(255,255,255,.06);border-radius:12px;padding:16px;margin-bottom:12px;display:grid;grid-template-columns:40px 1fr repeat(4,100px) 80px 80px;gap:12px;align-items:center; }
.r-emoji { font-size:24px;text-align:center; }
.r-input { background:#111827;border:1px solid rgba(255,255,255,.1);border-radius:7px;padding:8px 10px;color:white;font-size:12px;width:100%; }
.prob-bar { height:4px;border-radius:2px;margin-top:4px; }
.msg-ok { background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.3);color:#34d399;padding:10px 16px;border-radius:10px;margin-bottom:16px; }
.day-pill { display:inline-block;padding:8px 14px;border-radius:8px;font-size:12px;font-weight:700;background:#111827;border:1px solid rgba(255,255,255,.08);color:#64748b;cursor:pointer;transition:.15s; }
.day-pill-on { background:rgba(56,189,248,.15);border-color:rgba(56,189,248,.5);color:#38bdf8; }
</style>

<script>
function onModeChange(val) {
    document.querySelectorAll('input[name="sched_mode"]').forEach(r => {
        r.checked = r.value === val;
        const lbl = r.closest('label');
        lbl.style.background    = r.checked ? 'rgba(56,189,248,.12)' : '#111827';
        lbl.style.borderColor   = r.checked ? 'rgba(56,189,248,.5)'  : 'rgba(255,255,255,.07)';
    });
    document.getElementById('sched-days-panel').style.display  = val === 'days_of_week' ? 'flex' : 'none';
    document.getElementById('sched-range-panel').style.display = val === 'date_range'   ? 'flex' : 'none';
}
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.day-cb').forEach(cb => {
        cb.addEventListener('change', () => {
            cb.nextElementSibling.classList.toggle('day-pill-on', cb.checked);
        });
    });
});
</script>

<section class="admin-products">
    <div style="display:flex;align-items:center;gap:16px;margin-bottom:28px;">
        <a href="dashboard.php" style="color:#38bdf8;font-size:13px;">← Dashboard</a>
        <h1 style="margin:0;">Roue des Récompenses</h1>
    </div>

    <?= $msg ?>

    <!-- ── WHEEL SCHEDULE ─────────────────────────────────────── -->
    <div style="background:#0d1424;border:1px solid rgba(255,255,255,.07);border-radius:16px;padding:24px;margin-bottom:32px;">
        <h2 style="font-size:16px;font-weight:800;color:white;margin-bottom:6px;">📅 Planification de la roue</h2>
        <p style="color:#64748b;font-size:13px;margin-bottom:20px;">Définissez quand la roue des récompenses est visible par les utilisateurs.</p>

        <?php
        $sm   = $schedule['mode'] ?? 'seasonal';
        $sDays = array_filter(array_map('intval', explode(',', $schedule['active_days'] ?? '')));
        $sFrom = $schedule['date_from'] ?? '';
        $sTo   = $schedule['date_to']   ?? '';
        $dayLabels = [1=>'Lun',2=>'Mar',3=>'Mer',4=>'Jeu',5=>'Ven',6=>'Sam',7=>'Dim'];
        ?>
        <form method="POST">
            <input type="hidden" name="action" value="save_schedule">

            <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:20px;">
                <?php
                $modes = [
                    'seasonal'     => ['🎄 Saisonnière',        'Noël & Ramadan (par défaut)'],
                    'days_of_week' => ['📆 Jours de la semaine', 'Choisissez les jours actifs'],
                    'date_range'   => ['🗓️ Période personnalisée','Dates de début et fin'],
                    'always'       => ['✅ Toujours active',      'La roue est toujours visible'],
                    'never'        => ['🚫 Désactivée',           'La roue est masquée'],
                ];
                foreach ($modes as $val => [$label, $desc]): ?>
                <label style="cursor:pointer;flex:1;min-width:140px;background:<?= $sm===$val?'rgba(56,189,248,.12)':'#111827' ?>;border:1px solid <?= $sm===$val?'rgba(56,189,248,.5)':'rgba(255,255,255,.07)' ?>;border-radius:10px;padding:12px 14px;transition:.15s;" onclick="onModeChange('<?= $val ?>')">
                    <input type="radio" name="sched_mode" value="<?= $val ?>" <?= $sm===$val?'checked':'' ?> style="display:none;">
                    <div style="font-size:13px;font-weight:700;color:white;margin-bottom:3px;"><?= $label ?></div>
                    <div style="font-size:11px;color:#64748b;"><?= $desc ?></div>
                </label>
                <?php endforeach; ?>
            </div>

            <!-- Days of week picker -->
            <div id="sched-days-panel" style="display:<?= $sm==='days_of_week'?'flex':'none' ?>;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
                <?php foreach ($dayLabels as $num => $name): ?>
                <label style="cursor:pointer;">
                    <input type="checkbox" name="sched_days[]" value="<?= $num ?>" <?= in_array($num,$sDays)?'checked':'' ?> style="display:none;" class="day-cb">
                    <span class="day-pill<?= in_array($num,$sDays)?' day-pill-on':'' ?>"><?= $name ?></span>
                </label>
                <?php endforeach; ?>
            </div>

            <!-- Date range picker -->
            <div id="sched-range-panel" style="display:<?= $sm==='date_range'?'flex':'none' ?>;gap:16px;flex-wrap:wrap;align-items:center;margin-bottom:16px;">
                <div>
                    <label style="font-size:11px;color:#64748b;display:block;margin-bottom:4px;">DATE DE DÉBUT</label>
                    <input type="date" name="sched_from" value="<?= htmlspecialchars($sFrom) ?>" class="r-input" style="width:160px;">
                </div>
                <div style="color:#64748b;padding-top:18px;">→</div>
                <div>
                    <label style="font-size:11px;color:#64748b;display:block;margin-bottom:4px;">DATE DE FIN</label>
                    <input type="date" name="sched_to" value="<?= htmlspecialchars($sTo) ?>" class="r-input" style="width:160px;">
                </div>
            </div>

            <button type="submit" class="btn" style="padding:10px 24px;">Enregistrer la planification</button>
        </form>
    </div>

    <div style="background:#0d1424;border:1px solid rgba(255,255,255,.07);border-radius:16px;padding:24px;margin-bottom:32px;">
        <h2 style="font-size:16px;font-weight:800;color:white;margin-bottom:18px;">⚙️ Configuration des segments</h2>
        <p style="color:#64748b;font-size:13px;margin-bottom:18px;">La somme des probabilités doit être égale à 100.</p>

        <?php foreach ($rewards as $r): ?>
        <form method="POST" style="margin-bottom:8px;">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= $r['id'] ?>">
            <div style="display:grid;grid-template-columns:50px 1fr 90px 90px 80px 60px 100px 90px;gap:10px;align-items:center;background:#111827;border-radius:10px;padding:10px 14px;border:1px solid <?= $r['is_active']?'rgba(255,255,255,.08)':'rgba(239,68,68,.2)' ?>;">
                <input type="text" name="emoji" value="<?= htmlspecialchars($r['emoji']) ?>" class="r-input" style="text-align:center;font-size:18px;padding:4px;">
                <input type="text" name="label" value="<?= htmlspecialchars($r['label']) ?>" class="r-input">
                <div><label style="font-size:9px;color:#64748b;display:block;margin-bottom:3px;">PROB %</label><input type="number" name="probability" value="<?= $r['probability'] ?>" step="0.1" min="0" max="100" class="r-input"></div>
                <div><label style="font-size:9px;color:#64748b;display:block;margin-bottom:3px;">VALEUR</label><input type="number" name="value" value="<?= $r['value'] ?>" step="0.01" class="r-input"></div>
                <div><label style="font-size:9px;color:#64748b;display:block;margin-bottom:3px;">TYPE</label><span style="font-size:11px;color:#94a3b8;"><?= $r['type'] ?></span></div>
                <input type="color" name="color" value="<?= htmlspecialchars($r['color']) ?>" style="width:50px;height:36px;border-radius:6px;border:none;background:none;cursor:pointer;">
                <button type="submit" class="btn" style="padding:8px 14px;font-size:11px;">Sauver</button>
                <form method="POST" style="display:inline;"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn" style="padding:8px 14px;font-size:11px;background:<?= $r['is_active']?'rgba(239,68,68,.15)':'rgba(16,185,129,.15)' ?>;border-color:<?= $r['is_active']?'rgba(239,68,68,.4)':'rgba(16,185,129,.4)' ?>;"><?= $r['is_active']?'Off':'On' ?></button></form>
            </div>
        </form>
        <?php endforeach; ?>
    </div>

    <div style="background:#0d1424;border:1px solid rgba(255,255,255,.07);border-radius:16px;padding:24px;">
        <h2 style="font-size:16px;font-weight:800;color:white;margin-bottom:18px;">📜 Historique des spins (20 derniers)</h2>
        <table class="admin-table">
            <tr><th>Utilisateur</th><th>Récompense</th><th>Coupon</th><th>Date</th></tr>
            <?php foreach ($spinLogs as $s): ?>
            <tr>
                <td><?= htmlspecialchars($s['prenom'].' '.$s['nom']) ?></td>
                <td><?= htmlspecialchars($s['reward_label'] ?? '—') ?></td>
                <td><?= $s['coupon_generated'] ? '<code style="color:#38bdf8">'.$s['coupon_generated'].'</code>' : '—' ?></td>
                <td style="font-size:12px;color:#64748b;"><?= date('d/m/Y H:i',strtotime($s['spun_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>

</section>

<?php include "../layout/footer.php"; ?>
