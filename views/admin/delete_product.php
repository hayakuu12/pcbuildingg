<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/database.php";

$db = Database::getConnection();

if (!isset($_GET["id"])) {
    header("Location: products.php");
    exit;
}

$id = intval($_GET["id"]);

$stmt = $db->prepare("SELECT image FROM produits WHERE id = ?");
$stmt->execute([$id]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);

if ($product) {

    if (!empty($product["image"])) {

        $imagePath =
        "../../public/images/produits/" . $product["image"];

        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
    }

    $stmt = $db->prepare("DELETE FROM produits WHERE id = ?");
    $stmt->execute([$id]);
}

header("Location: products.php?deleted=1");
exit;