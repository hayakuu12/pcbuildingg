<?php
session_start();

if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] != "admin") {
    exit;
}

require_once "../../config/database.php";

$db = Database::getConnection();

if (isset($_GET["id"])) {

    $id = $_GET["id"];

    $stmt = $db->prepare("SELECT actif FROM utilisateurs WHERE id=?");
    $stmt->execute([$id]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {

        $newStatus = $user["actif"] ? 0 : 1;

        $update = $db->prepare("UPDATE utilisateurs SET actif=? WHERE id=?");
        $update->execute([$newStatus, $id]);
    }
}

header("Location: users.php");
exit;