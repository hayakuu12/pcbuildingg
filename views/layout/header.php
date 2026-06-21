<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$cartCount = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += $qty;
    }
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PC Building</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;600;700;900&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/pcbuilding/public/css/style.css">
</head>

<body>

    <header>

        <div class="logo">
            <h2>High Tech</h2>
        </div>

        <nav>
            <a href="/pcbuilding/index.php" class="<?= $currentPage == 'index.php' ? 'nav-active' : '' ?>">Accueil</a>
            <a href="/pcbuilding/views/products.php" class="<?= $currentPage == 'products.php' ? 'nav-active' : '' ?>">Produits</a>
            <a href="/pcbuilding/views/cart.php" class="nav-cart <?= $currentPage == 'cart.php' ? 'nav-active' : '' ?>">
                Panier
                <?php if ($cartCount > 0): ?>
                    <span class="cart-badge"><?= $cartCount ?></span>
                <?php endif; ?>
            </a>
            <a href="/pcbuilding/views/pc_builder.php" class="<?= $currentPage == 'pc_builder.php' ? 'nav-active' : '' ?>">PC Builder</a>
            <a href="/pcbuilding/views/membership.php" class="<?= $currentPage == 'membership.php' ? 'nav-active' : '' ?>" style="color:var(--blue);">👑 Plans</a>

            <?php if (isset($_SESSION["user_role"]) && $_SESSION["user_role"] == "admin"): ?>
                <a href="/pcbuilding/views/admin/dashboard.php" class="admin-link <?= $currentPage == 'dashboard.php' ? 'nav-active' : '' ?>">Admin</a>
            <?php endif; ?>

            <?php if (isset($_SESSION["user_id"])): ?>
                <?php
                // Wishlist count
                $wishlistCount = 0;
                try {
                    require_once __DIR__ . "/../../config/database.php";
                    $dbHdr = Database::getConnection();
                    $wStmt = $dbHdr->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id=?");
                    $wStmt->execute([$_SESSION["user_id"]]);
                    $wishlistCount = (int)$wStmt->fetchColumn();
                    // Loyalty points
                    $lpStmt = $dbHdr->prepare("SELECT points FROM loyalty_points WHERE user_id=?");
                    $lpStmt->execute([$_SESSION["user_id"]]);
                    $loyaltyPoints = (int)($lpStmt->fetchColumn() ?: 0);
                } catch (Exception $e) { $wishlistCount = 0; $loyaltyPoints = 0; }
                ?>
                <a href="/pcbuilding/views/wishlist.php" class="nav-cart <?= $currentPage == 'wishlist.php' ? 'nav-active' : '' ?>" title="Ma liste de souhaits">
                    ♡
                    <?php if ($wishlistCount > 0): ?>
                        <span class="cart-badge"><?= $wishlistCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="/pcbuilding/views/saved_builds.php" class="<?= $currentPage == 'saved_builds.php' ? 'nav-active' : '' ?>" title="Mes builds">Builds</a>
                <?php
                // Membership badge
                $mBadgeLabel = ''; $mBadgeColor = '';
                try {
                    $mStmt = $dbHdr->prepare("SELECT m.badge_label, m.badge_color FROM user_memberships um JOIN memberships m ON m.id=um.membership_id WHERE um.user_id=? AND um.status='active' AND m.slug!='free'");
                    $mStmt->execute([$_SESSION["user_id"]]);
                    $mRow = $mStmt->fetch(PDO::FETCH_ASSOC);
                    if ($mRow) { $mBadgeLabel = $mRow['badge_label']; $mBadgeColor = $mRow['badge_color']; }
                } catch(Exception $e) {}
                ?>
                <a href="/pcbuilding/views/profile.php" class="user-link <?= $currentPage == 'profile.php' ? 'nav-active' : '' ?>">
                    <?= htmlspecialchars($_SESSION["user_nom"]) ?>
                    <?php if ($mBadgeLabel): ?>
                        <span style="font-size:9px;font-family:'Orbitron',sans-serif;background:<?= htmlspecialchars($mBadgeColor) ?>22;color:<?= htmlspecialchars($mBadgeColor) ?>;border:1px solid <?= htmlspecialchars($mBadgeColor) ?>55;border-radius:20px;padding:1px 7px;margin-left:4px;letter-spacing:.5px;"><?= htmlspecialchars($mBadgeLabel) ?></span>
                    <?php elseif ($loyaltyPoints > 0): ?>
                        <span style="font-size:10px;background:rgba(245,158,11,.15);color:#fbbf24;border:1px solid rgba(245,158,11,.3);border-radius:20px;padding:1px 7px;margin-left:4px;"><?= $loyaltyPoints ?>pts</span>
                    <?php endif; ?>
                </a>
                <a href="/pcbuilding/views/logout.php" class="logout-link">Déconnexion</a>
            <?php else: ?>
                <a href="/pcbuilding/views/login.php" class="<?= $currentPage == 'login.php' ? 'nav-active' : '' ?>">Connexion</a>
                <a href="/pcbuilding/views/register.php" class="register-link <?= $currentPage == 'register.php' ? 'nav-active' : '' ?>">Inscription</a>
            <?php endif; ?>
        </nav>
    </header>