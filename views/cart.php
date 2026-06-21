<?php
session_start();
require_once "../config/database.php";

$db = Database::getConnection();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    if ($_GET['action'] == "add") {
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]++;
        } else {
            $_SESSION['cart'][$id] = 1;
        }
    }

    if ($_GET['action'] == "increase") {
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]++;
        }
    }

    if ($_GET['action'] == "decrease") {
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]--;
            if ($_SESSION['cart'][$id] <= 0) {
                unset($_SESSION['cart'][$id]);
            }
        }
    }

    if ($_GET['action'] == "remove") {
        unset($_SESSION['cart'][$id]);
    }

    header("Location: cart.php");
    exit;
}

$cartProducts = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(",", array_fill(0, count($ids), "?"));

    $sql = "SELECT * FROM produits WHERE id IN ($placeholders)";
    $stmt = $db->prepare($sql);
    $stmt->execute($ids);

    $cartProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<?php include "layout/header.php"; ?>

<section class="cart-container">
    <h1>Mon Panier</h1>

    <?php if (empty($cartProducts)): ?>

        <p>Votre panier est vide.</p>

    <?php else: ?>

        <table class="cart-table">
            <tr>
                <th>Image</th>
                <th>Produit</th>
                <th>Prix</th>
                <th>Quantité</th>
                <th>Sous-total</th>
                <th>Action</th>
            </tr>

            <?php foreach ($cartProducts as $p): ?>
                <?php
                    $qte = $_SESSION['cart'][$p['id']];
                    $sousTotal = $p['prix'] * $qte;
                    $total += $sousTotal;
                ?>

                <tr>
                    <td>
                        <img src="../public/images/produits/<?= htmlspecialchars($p['image']) ?>">
                    </td>

                    <td><?= htmlspecialchars($p['nom']) ?></td>

                    <td><?= htmlspecialchars($p['prix']) ?> DH</td>

                    <td>
                        <div class="qty-controls">
                            <a href="cart.php?action=decrease&id=<?= $p['id'] ?>" class="qty-btn">−</a>
                            <span><?= $qte ?></span>
                            <a href="cart.php?action=increase&id=<?= $p['id'] ?>" class="qty-btn">+</a>
                        </div>
                    </td>

                    <td><?= $sousTotal ?> DH</td>

                    <td>
                        <a href="cart.php?action=remove&id=<?= $p['id'] ?>" class="btn-danger">
                            Supprimer
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

        <h2 class="total">Total : <?= $total ?> DH</h2>

        <a href="checkout.php" class="btn">Valider la commande</a>

    <?php endif; ?>
</section>

<?php include "layout/footer.php"; ?>