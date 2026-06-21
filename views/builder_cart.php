<?php
session_start();

require_once "../config/database.php";

$db = Database::getConnection();

$products = [];

$total = 0;

if (!empty($_SESSION['builder_cart'])) {

    $ids = $_SESSION['builder_cart'];

    $placeholders =
        implode(",", array_fill(0, count($ids), "?"));

    $sql = "SELECT * FROM produits
            WHERE id IN ($placeholders)";

    $stmt = $db->prepare($sql);

    $stmt->execute($ids);

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as $p) {

        $total += $p['prix'];
    }
}
?>

<?php include "layout/header.php"; ?>

<section class="cart-container">

    <h1>Votre Build PC</h1>

    <table class="admin-table">

        <tr>
            <th>Image</th>
            <th>Produit</th>
            <th>Prix</th>
        </tr>

        <?php foreach($products as $p): ?>

            <tr>

                <td>
                    <img src="../public/images/produits/<?= $p['image'] ?>">
                </td>

                <td>
                    <?= htmlspecialchars($p['nom']) ?>
                </td>

                <td>
                    <?= $p['prix'] ?> DH
                </td>

            </tr>

        <?php endforeach; ?>

    </table>

    <h2 class="total">
        Total :
        <?= $total ?> DH
    </h2>
    <a href="add_build_to_card.php" class="btn">
    Ajouter ce build au panier
</a>

</section>

<?php include "layout/footer.php"; ?>