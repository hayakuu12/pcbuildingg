<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php");
    exit;
}

include "../layout/header.php";
?>

<section class="admin-dashboard">

    <h1>Dashboard Admin</h1>

    <div class="admin-cards">

        <a href="products.php" class="admin-card">
            Gestion Produits
        </a>

        <a href="orders.php" class="admin-card">
            Gestion Commandes
        </a>

        <a href="users.php" class="admin-card">
            Gestion Utilisateurs
        </a>

        <a href="offers.php" class="admin-card">
            Offres &amp; Flash Sales
        </a>

        <a href="coupons.php" class="admin-card">
            Coupons
        </a>

        <a href="rewards.php" class="admin-card">
            Roue des Récompenses
        </a>

        <a href="marketing.php" class="admin-card">
            Marketing &amp; Mise en Avant
        </a>

        <a href="memberships.php" class="admin-card" style="border-color:rgba(168,85,247,.25);color:var(--blue);">
            👑 Memberships
        </a>

    </div>

</section>

<?php include "../layout/footer.php"; ?>
