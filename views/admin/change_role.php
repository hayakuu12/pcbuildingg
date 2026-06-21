<?php
session_start();

if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] != "admin") {
    exit;
}

require_once "../../config/database.php";

$db = Database::getConnection();

if (isset($_GET["id"])) {

    $id = $_GET["id"];

    $stmt = $db->prepare("SELECT role FROM utilisateurs WHERE id=?");
    $stmt->execute([$id]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {

        $newRole = ($user["role"] == "admin") ? "user" : "admin";

        $update = $db->prepare("UPDATE utilisateurs SET role=? WHERE id=?");
        $update->execute([$newRole, $id]);
    }
}

header("Location: users.php");
exit;