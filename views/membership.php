<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";
$db     = Database::getConnection();
$userId = (int)$_SESSION["user_id"];

$success = '';
$error   = '';

// ── Handle upgrade request ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upgrade_to'])) {
    $planId  = (int)$_POST['upgrade_to'];
    $allowed = [1, 2, 3];
    if (in_array($planId, $allowed, true)) {
        // Get current membership
        $cur = $db->prepare("SELECT membership_id FROM user_memberships WHERE user_id=?");
        $cur->execute([$userId]);
        $curPlanId = (int)($cur->fetchColumn() ?: 1);

        if ($planId === $curPlanId) {
            $error = 'Vous êtes déjà sur ce plan.';
        } elseif ($planId < $curPlanId) {
            $error = 'Vous ne pouvez pas passer à un plan inférieur via cette page. Contactez le support.';
        } else {
            $action = $planId > $curPlanId ? 'upgrade' : 'downgrade';
            // Set expiry to 1 year from now for paid plans
            $expires = $planId > 1 ? date('Y-m-d H:i:s', strtotime('+1 year')) : null;

            // Upsert membership
            $stmt = $db->prepare("
                INSERT INTO user_memberships (user_id, membership_id, status, started_at, expires_at)
                VALUES (?, ?, 'active', NOW(), ?)
                ON DUPLICATE KEY UPDATE membership_id=VALUES(membership_id), status='active', started_at=NOW(), expires_at=VALUES(expires_at)
            ");
            $stmt->execute([$userId, $planId, $expires]);

            // Log history
            $db->prepare("INSERT INTO membership_history (user_id, membership_id, action, performed_by) VALUES (?,?,?,?)")
               ->execute([$userId, $planId, $action, $userId]);

            // Loyalty bonus for upgrading
            if ($planId === 2) $bonus = 200;
            elseif ($planId === 3) $bonus = 500;
            else $bonus = 0;

            if ($bonus > 0) {
                $db->prepare("INSERT INTO loyalty_points (user_id, points) VALUES (?,?) ON DUPLICATE KEY UPDATE points=points+?")
                   ->execute([$userId, $bonus, $bonus]);
                $db->prepare("INSERT INTO loyalty_transactions (user_id, points, type, description) VALUES (?,?,?,?)")
                   ->execute([$userId, $bonus, 'bonus', 'Bonus activation plan ' . ($planId === 2 ? 'Premium' : 'Pro Gamer')]);
            }

            $success = 'Votre plan a été mis à jour avec succès !';
        }
    }
}

// ── Load plans ────────────────────────────────────────────────
$plans = $db->query("SELECT * FROM memberships WHERE is_active=1 ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

// Current user membership
$stmt = $db->prepare("
    SELECT um.membership_id, um.status, um.expires_at, m.slug, m.name
    FROM user_memberships um
    JOIN memberships m ON m.id = um.membership_id
    WHERE um.user_id = ?
");
$stmt->execute([$userId]);
$userMembership = $stmt->fetch(PDO::FETCH_ASSOC);
$currentPlanId  = (int)($userMembership['membership_id'] ?? 1);
$currentSlug    = $userMembership['slug'] ?? 'free';
?>
<?php include "layout/header.php"; ?>

<style>
.membership-page { padding: 60px 60px 80px; max-width: 1200px; margin: 0 auto; position: relative; z-index: 1; }

.membership-page h1 {
    font-family: 'Orbitron', sans-serif;
    font-size: 46px; text-align: center; margin-bottom: 16px;
    background: linear-gradient(135deg, #fff, var(--blue), var(--pink));
    -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
}
.membership-subtitle { text-align: center; color: var(--muted); font-size: 17px; margin-bottom: 60px; }

/* Plan cards */
.plans-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 28px;
    margin-bottom: 70px;
}
.plan-card {
    background: linear-gradient(180deg, var(--card), var(--bg));
    border: 2px solid rgba(168,85,247,.12);
    border-radius: 28px;
    padding: 36px 32px;
    position: relative;
    overflow: hidden;
    transition: .35s;
    display: flex; flex-direction: column;
}
.plan-card::before {
    content: '';
    position: absolute;
    width: 220px; height: 220px;
    border-radius: 50%;
    top: -80px; right: -80px;
    filter: blur(40px);
    opacity: 0;
    transition: opacity .4s;
    pointer-events: none;
}
.plan-card:hover { transform: translateY(-8px); }
.plan-card:hover::before { opacity: .3; }

.plan-card.current-plan {
    box-shadow: 0 0 0 2px;
}
.plan-card.popular-plan .popular-badge {
    display: inline-block;
}
.popular-badge {
    display: none;
    position: absolute;
    top: 18px; right: 18px;
    background: linear-gradient(135deg, var(--pink), var(--blue2));
    color: white;
    font-size: 10px; font-weight: 800;
    letter-spacing: 1px;
    padding: 4px 12px;
    border-radius: 50px;
    font-family: 'Orbitron', sans-serif;
}

.plan-icon { font-size: 42px; margin-bottom: 16px; }
.plan-title {
    font-family: 'Orbitron', sans-serif;
    font-size: 24px; font-weight: 900;
    margin-bottom: 8px;
}
.plan-price-wrap { margin-bottom: 24px; }
.plan-price {
    font-family: 'Orbitron', sans-serif;
    font-size: 40px; font-weight: 900;
    line-height: 1;
}
.plan-price-unit { font-size: 14px; color: var(--muted); margin-top: 4px; }
.plan-price-yearly { font-size: 12px; color: var(--muted); }

.plan-features { flex: 1; list-style: none; display: flex; flex-direction: column; gap: 10px; margin-bottom: 30px; }
.plan-features li {
    display: flex; align-items: flex-start; gap: 10px;
    font-size: 14px; color: var(--muted); line-height: 1.4;
}
.plan-features li .feat-icon { flex-shrink: 0; font-size: 15px; }
.plan-features li.feat-disabled { opacity: .35; }

.plan-cta { margin-top: auto; }
.btn-current {
    display: block; text-align: center;
    padding: 14px 24px; border-radius: 50px;
    font-family: 'Orbitron', sans-serif; font-size: 12px; font-weight: 700;
    border: 2px solid; letter-spacing: 1px;
    opacity: .7; cursor: default;
}

/* Comparison table */
.compare-section h2 {
    font-family: 'Orbitron', sans-serif;
    font-size: 32px; text-align: center; margin-bottom: 36px;
    background: linear-gradient(135deg, #fff, var(--blue));
    -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
}
.compare-table {
    width: 100%; border-collapse: collapse;
    background: linear-gradient(180deg, var(--card), var(--bg));
    border: 1px solid rgba(168,85,247,.1);
    border-radius: 24px; overflow: hidden;
}
.compare-table thead th {
    background: rgba(168,85,247,.07);
    padding: 20px 16px;
    font-family: 'Orbitron', sans-serif; font-size: 13px;
    border-bottom: 1px solid rgba(168,85,247,.15);
}
.compare-table td {
    padding: 16px;
    border-bottom: 1px solid rgba(255,255,255,.04);
    font-size: 14px;
    color: var(--muted);
    text-align: center;
}
.compare-table td:first-child { text-align: left; color: white; font-weight: 600; padding-left: 24px; }
.compare-table tr:last-child td { border-bottom: none; }
.compare-table tr:hover td { background: rgba(168,85,247,.04); }
.check { color: #22c55e; font-size: 18px; }
.cross { color: #ef4444; font-size: 16px; }

.membership-alert {
    padding: 16px 22px; border-radius: 14px; margin-bottom: 28px; font-size: 15px; font-weight: 600; text-align: center;
}
.membership-alert.success { background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.35);color:#86efac; }
.membership-alert.error   { background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.35);color:#fca5a5; }

@media(max-width:900px) {
    .membership-page { padding: 30px 16px 60px; }
    .membership-page h1 { font-size: 32px; }
    .plans-grid { grid-template-columns: 1fr; max-width: 480px; margin: 0 auto 50px; }
    .compare-table { display: block; overflow-x: auto; }
}
</style>

<div class="membership-page">
    <h1>Choisissez votre Plan</h1>
    <p class="membership-subtitle">Profitez d'avantages exclusifs adaptés à votre passion du gaming et de la tech.</p>

    <?php if ($success): ?>
    <div class="membership-alert success">🎉 <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="membership-alert error">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- ── Plan Cards ───────────────────────────────────────── -->
    <div class="plans-grid">

        <?php
        $icons   = ['free' => '🆓', 'premium' => '💜', 'pro_gamer' => '⚡'];
        $planDefs = [
            'free'      => [
                'feats' => [
                    ['✓', 'Acheter des produits', false],
                    ['✓', "Jusqu'à 3 builds sauvegardés", false],
                    ['✓', 'Accès aux offres standard', false],
                    ['✓', 'Support standard', false],
                    ['✗', 'Réduction produits', true],
                    ['✗', 'Livraison gratuite', true],
                    ['✗', 'Accès anticipé', true],
                ],
            ],
            'premium'   => [
                'feats' => [
                    ['✓', 'Builds PC illimités', false],
                    ['✓', '5% de réduction sur tous les produits', false],
                    ['✓', 'Promotions exclusives', false],
                    ['✓', 'Support prioritaire', false],
                    ['✓', 'Badge Premium sur le profil', false],
                    ['✓', '+200 points fidélité à l\'activation', false],
                    ['✗', 'Livraison gratuite', true],
                    ['✗', 'Accès anticipé', true],
                ],
            ],
            'pro_gamer' => [
                'feats' => [
                    ['✓', 'Tous les avantages Premium', false],
                    ['✓', '10% de réduction permanente', false],
                    ['✓', 'Livraison gratuite illimitée', false],
                    ['✓', 'Offres gaming exclusives', false],
                    ['✓', 'Analyse performance PC avancée', false],
                    ['✓', 'Badge Pro Gamer sur le profil', false],
                    ['✓', 'Accès anticipé aux promotions', false],
                    ['✓', '+500 points fidélité à l\'activation', false],
                ],
            ],
        ];

        foreach ($plans as $plan):
            $slug     = $plan['slug'];
            $isCurrent = ($plan['id'] == $currentPlanId);
            $color    = $plan['color'];
            $defs     = $planDefs[$slug] ?? ['feats' => []];
        ?>
        <div class="plan-card <?= $isCurrent ? 'current-plan' : '' ?> <?= $slug==='premium' ? 'popular-plan' : '' ?>"
             style="border-color:<?= $isCurrent ? htmlspecialchars($color) : 'rgba(168,85,247,.12)' ?>;
                    <?= $isCurrent ? 'box-shadow:0 0 0 2px '.htmlspecialchars($color).',0 20px 60px rgba(0,0,0,.4)' : '' ?>">

            <?php if ($isCurrent): ?>
            <div style="position:absolute;top:18px;right:18px;background:<?= htmlspecialchars($color) ?>;color:<?= $slug==='free'?'#0b0f1a':'white' ?>;font-size:10px;font-weight:800;padding:4px 12px;border-radius:50px;font-family:'Orbitron',sans-serif;letter-spacing:1px;">ACTIF</div>
            <?php elseif ($slug === 'premium'): ?>
            <div class="popular-badge">POPULAIRE</div>
            <?php endif; ?>

            <style>.plan-card:nth-child(<?= array_search($plan, $plans)+1 ?>)::before { background: <?= htmlspecialchars($color) ?>; }</style>

            <div class="plan-icon"><?= $icons[$slug] ?? '🌟' ?></div>
            <div class="plan-title" style="color:<?= htmlspecialchars($color) ?>;"><?= htmlspecialchars($plan['name']) ?></div>

            <div class="plan-price-wrap">
                <?php if ($plan['price_monthly'] == 0): ?>
                <div class="plan-price" style="color:white;">Gratuit</div>
                <div class="plan-price-unit">Pour toujours</div>
                <?php else: ?>
                <div class="plan-price" style="color:<?= htmlspecialchars($color) ?>;"><?= number_format((float)$plan['price_monthly'], 0, ',', ' ') ?> <span style="font-size:20px;">DH</span></div>
                <div class="plan-price-unit">par mois</div>
                <?php $saving = $plan['price_monthly'] > 0 ? round((1 - $plan['price_yearly'] / ($plan['price_monthly'] * 12)) * 100) : 0; ?>
                <div class="plan-price-yearly"><?= number_format((float)$plan['price_yearly'], 0, ',', ' ') ?> DH/an (économisez <?= $saving ?>%)</div>
                <?php endif; ?>
            </div>

            <ul class="plan-features">
                <?php foreach ($defs['feats'] as [$icon, $text, $disabled]): ?>
                <li class="<?= $disabled ? 'feat-disabled' : '' ?>">
                    <span class="feat-icon" style="color:<?= $disabled ? '#ef4444' : htmlspecialchars($color) ?>;"><?= $icon ?></span>
                    <span><?= htmlspecialchars($text) ?></span>
                </li>
                <?php endforeach; ?>
            </ul>

            <div class="plan-cta">
                <?php if ($isCurrent): ?>
                <div class="btn-current" style="color:<?= htmlspecialchars($color) ?>;border-color:<?= htmlspecialchars($color) ?>44;">Plan Actuel</div>
                <?php elseif ($plan['id'] > $currentPlanId): ?>
                <form method="POST">
                    <input type="hidden" name="upgrade_to" value="<?= (int)$plan['id'] ?>">
                    <button type="submit" class="btn" style="width:100%;background:linear-gradient(135deg,<?= htmlspecialchars($color) ?>,<?= htmlspecialchars($color) ?>99);">
                        Activer <?= htmlspecialchars($plan['name']) ?>
                    </button>
                </form>
                <?php else: ?>
                <div class="btn-current" style="color:var(--muted);border-color:rgba(255,255,255,.1);font-size:11px;">Plan inférieur</div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ── Comparison Table ──────────────────────────────────── -->
    <div class="compare-section">
        <h2>Comparaison détaillée</h2>
        <table class="compare-table">
            <thead>
                <tr>
                    <th style="text-align:left;padding-left:24px;width:35%;">Fonctionnalité</th>
                    <?php foreach ($plans as $plan): ?>
                    <th style="color:<?= htmlspecialchars($plan['color']) ?>;"><?= htmlspecialchars($plan['name']) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php
                $rows = [
                    ['Achat de produits',                 [true, true, true]],
                    ['Builds sauvegardés',                ['3 max', 'Illimité', 'Illimité']],
                    ['Réduction produits',                ['—', '5%', '10%']],
                    ['Livraison gratuite',                [false, false, true]],
                    ['Promotions exclusives',             [false, true, true]],
                    ['Offres gaming exclusives',          [false, false, true]],
                    ['Support prioritaire',               [false, true, true]],
                    ['Badge profil',                      [false, '★ Premium', '⚡ Pro Gamer']],
                    ['Accès anticipé aux promotions',     [false, false, true]],
                    ['Analyse performance PC avancée',    [false, false, true]],
                    ['Points fidélité bonus (activation)',['—', '200 pts', '500 pts']],
                ];
                foreach ($rows as [$label, $values]):
                ?>
                <tr>
                    <td><?= htmlspecialchars($label) ?></td>
                    <?php foreach ($values as $i => $val):
                        $col = $plans[$i]['color'] ?? '#8892a4';
                    ?>
                    <td>
                        <?php if ($val === true): ?>
                            <span class="check">✓</span>
                        <?php elseif ($val === false): ?>
                            <span class="cross">✕</span>
                        <?php else: ?>
                            <span style="color:<?= htmlspecialchars($col) ?>;font-weight:700;"><?= htmlspecialchars((string)$val) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div style="text-align:center;margin-top:50px;color:var(--muted);font-size:13px;">
        Pour toute question sur les memberships, <a href="#" style="color:var(--blue);">contactez le support</a>.<br>
        Les abonnements payants sont valables 1 an à partir de l'activation.
    </div>
</div>

<?php include "layout/footer.php"; ?>
