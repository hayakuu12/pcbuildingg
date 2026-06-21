<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/database.php";
$db = Database::getConnection();

$commandes = $db->query("SELECT * FROM commandes ORDER BY date_commande DESC")
                ->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include "../layout/header.php"; ?>

<section class="admin-products">

    <h1>Gestion Commandes</h1>

    <table class="admin-table">
        <tr>
            <th>Référence</th>
            <th>Client</th>
            <th>Téléphone</th>
            <th>Total</th>
            <th>Paiement</th>
            <th>Statut</th>
            <th>Date</th>
            <th>Action</th>
        </tr>

        <?php foreach ($commandes as $cmd): ?>
            <tr>
                <td><?= htmlspecialchars($cmd["reference"]) ?></td>
                <td><?= htmlspecialchars($cmd["nom_client"]) ?></td>
                <td><?= htmlspecialchars($cmd["telephone"]) ?></td>
                <td><?= $cmd["total"] ?> DH</td>
                <td><?= htmlspecialchars($cmd["mode_paiement"]) ?></td>
                <td><?= htmlspecialchars($cmd["statut"]) ?></td>
                <td><?= $cmd["date_commande"] ?></td>
                <td>
                    <a href="order_details.php?id=<?= $cmd["id"] ?>" class="btn-edit">
                        Détails
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

</section>

<?php include "../layout/footer.php"; ?>