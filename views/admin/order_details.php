<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/database.php";
$db = Database::getConnection();

if (!isset($_GET["id"])) {
    header("Location: orders.php");
    exit;
}

$id = $_GET["id"];

$stmt = $db->prepare("SELECT * FROM commandes WHERE id = ?");
$stmt->execute([$id]);
$commande = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$commande) {
    header("Location: orders.php");
    exit;
}

$sql = "SELECT details_commandes.*, produits.nom, produits.image
        FROM details_commandes
        JOIN produits ON details_commandes.produit_id = produits.id
        WHERE details_commandes.commande_id = ?";

$stmt = $db->prepare($sql);
$stmt->execute([$id]);
$details = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $statut = $_POST["statut"];

    $stmt = $db->prepare("UPDATE commandes SET statut = ? WHERE id = ?");
    $stmt->execute([$statut, $id]);

    header("Location: order_details.php?id=" . $id);
    exit;
}
?>

<?php include "../layout/header.php"; ?>

<section class="admin-products">

    <h1>Détails Commande</h1>

    <div class="order-box">
        <p><strong>Référence :</strong> <?= htmlspecialchars($commande["reference"]) ?></p>
        <p><strong>Client :</strong> <?= htmlspecialchars($commande["nom_client"]) ?></p>
        <p><strong>Téléphone :</strong> <?= htmlspecialchars($commande["telephone"]) ?></p>
        <p><strong>Adresse :</strong> <?= htmlspecialchars($commande["adresse"]) ?></p>
        <p><strong>Ville :</strong> <?= htmlspecialchars($commande["ville"]) ?></p>
        <p><strong>Total :</strong> <?= $commande["total"] ?> DH</p>
        <p><strong>Paiement :</strong> <?= htmlspecialchars($commande["mode_paiement"]) ?></p>
        <?php if (!empty($commande["recu_virement"])): ?>
        <p><strong>Reçu virement (100 DH) :</strong> <?= htmlspecialchars($commande["recu_virement"]) ?></p>
        <?php endif; ?>
        <p><strong>Statut :</strong> <?= htmlspecialchars($commande["statut"]) ?></p>
    </div>

    <form method="POST" class="status-form">
        <label>Changer statut :</label>

        <select name="statut">
            <option value="En cours" <?= $commande["statut"] == "En cours" ? "selected" : "" ?>>En cours</option>
            <option value="Confirmée" <?= $commande["statut"] == "Confirmée" ? "selected" : "" ?>>Confirmée</option>
            <option value="Expédiée" <?= $commande["statut"] == "Expédiée" ? "selected" : "" ?>>Expédiée</option>
            <option value="Livrée" <?= $commande["statut"] == "Livrée" ? "selected" : "" ?>>Livrée</option>
            <option value="Annulée" <?= $commande["statut"] == "Annulée" ? "selected" : "" ?>>Annulée</option>
        </select>

        <button type="submit" class="btn">Mettre à jour</button>
    </form>

    <h2>Produits commandés</h2>

    <table class="admin-table">
        <tr>
            <th>Image</th>
            <th>Produit</th>
            <th>Quantité</th>
            <th>Prix</th>
            <th>Sous-total</th>
        </tr>

        <?php foreach ($details as $d): ?>
            <tr>
                <td>
                    <img src="../../public/images/produits/<?= htmlspecialchars($d["image"]) ?>">
                </td>
                <td><?= htmlspecialchars($d["nom"]) ?></td>
                <td><?= $d["quantite"] ?></td>
                <td><?= $d["prix_unitaire"] ?> DH</td>
                <td><?= $d["sous_total"] ?> DH</td>
            </tr>
        <?php endforeach; ?>
    </table>

    <br>

    <a href="generate_invoice.php?id=<?= $commande['id'] ?>" target="_blank" class="btn">
        Générer Facture PDF
    </a>

    <a href="orders.php" class="btn">
        Retour
    </a>

</section>

<?php include "../layout/footer.php"; ?>