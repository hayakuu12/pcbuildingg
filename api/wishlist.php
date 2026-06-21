<?php
session_start();
require_once "../config/database.php";
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['ok' => false, 'error' => 'not_logged_in']);
    exit;
}

$db     = Database::getConnection();
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = intval($_POST['product_id'] ?? 0);
    if (!$productId) { echo json_encode(['ok'=>false,'error'=>'invalid_id']); exit; }

    $check = $db->prepare("SELECT id FROM wishlist WHERE user_id=? AND product_id=?");
    $check->execute([$userId, $productId]);

    if ($check->fetch()) {
        $db->prepare("DELETE FROM wishlist WHERE user_id=? AND product_id=?")->execute([$userId, $productId]);
        echo json_encode(['ok'=>true,'action'=>'removed']);
    } else {
        $db->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?,?)")->execute([$userId, $productId]);
        echo json_encode(['ok'=>true,'action'=>'added']);
    }
    exit;
}

$stmt = $db->prepare("SELECT p.* FROM wishlist w JOIN produits p ON p.id=w.product_id WHERE w.user_id=? ORDER BY w.created_at DESC");
$stmt->execute([$userId]);
echo json_encode(['ok'=>true,'items'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
