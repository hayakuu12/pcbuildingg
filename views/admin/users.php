<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/database.php";

$db = Database::getConnection();

$users = $db->query("SELECT * FROM utilisateurs ORDER BY id DESC")
            ->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include "../layout/header.php"; ?>

<section class="admin-products">

    <h1>Gestion Utilisateurs</h1>

    <table class="admin-table">

        <tr>
            <th>ID</th>
            <th>Nom</th>
            <th>Email</th>
            <th>Role</th>
            <th>Statut</th>
            <th>Date</th>
            <th>Actions</th>
        </tr>

        <?php foreach($users as $u): ?>

            <tr>

                <td><?= $u['id'] ?></td>

                <td>
                    <?= htmlspecialchars($u['nom']) ?>
                    <?= htmlspecialchars($u['prenom']) ?>
                </td>

                <td><?= htmlspecialchars($u['email']) ?></td>

                <td><?= htmlspecialchars($u['role']) ?></td>

                <td>
                    <?= $u['actif'] ? 'Actif' : 'Bloqué' ?>
                </td>

                <td><?= $u['date_creation'] ?></td>

                <td>

                    <a href="change_role.php?id=<?= $u['id'] ?>"
                       class="btn-edit">
                        Role
                    </a>

                    <a href="toggle_user.php?id=<?= $u['id'] ?>"
                       class="btn">

                        <?= $u['actif'] ? 'Bloquer' : 'Débloquer' ?>

                    </a>

                    <a href="delete_user.php?id=<?= $u['id'] ?>"
                       class="btn-danger">
                        Supprimer
                    </a>

                </td>

            </tr>

        <?php endforeach; ?>

    </table>

</section>

<?php include "../layout/footer.php"; ?>