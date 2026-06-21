<?php
session_start();

if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] != "admin") {
    exit;
}

require_once "../../config/database.php";

$db = Database::getConnection();

if (isset($_GET["id"])) {

    $id = $_GET["id"];

    $stmt = $db->prepare("DELETE FROM utilisateurs WHERE id=?");
    $stmt->execute([$id]);
}

header("Location: users.php");
exit;