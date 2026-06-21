<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/database.php";

$db = Database::getConnection();

$sql = "SELECT produits.*, categories.nom AS categorie
        FROM produits
        LEFT JOIN categories
        ON produits.categorie_id = categories.id";

$stmt = $db->query($sql);
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include "../layout/header.php"; ?>

<section class="admin-products">

    <div class="top-bar">
        <h1>Gestion Produits</h1>

        <a href="add_product.php" class="btn">
            Ajouter Produit
        </a>
    </div>

    <table class="admin-table">

        <tr>
            <th>ID</th>
            <th>Image</th>
            <th>Nom</th>
            <th>Prix</th>
            <th>Stock</th>
            <th>Catégorie</th>
            <th>Actions</th>
        </tr>

        <?php foreach($produits as $p): ?>

            <tr>

                <td><?= $p['id'] ?></td>

                <td>
                    <img src="../../public/images/produits/<?= $p['image'] ?>">
                </td>

                <td><?= htmlspecialchars($p['nom']) ?></td>

                <td><?= $p['prix'] ?> DH</td>

                <td><?= $p['stock'] ?></td>

                <td><?= htmlspecialchars($p['categorie']) ?></td>

                <td>

                    <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn-edit">
                        Modifier
                    </a>

                    <a href="delete_product.php?id=<?= $p['id'] ?>" class="btn-danger">
                        Supprimer
                    </a>

                </td>

            </tr>

        <?php endforeach; ?>

    </table>

</section>

<?php include "../layout/footer.php"; ?>