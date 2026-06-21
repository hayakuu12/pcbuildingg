<?php
session_start();
require_once "../config/database.php";
header('Content-Type: application/json');

$db      = Database::getConnection();
$userId  = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
$sessId  = session_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = intval($_POST['product_id'] ?? 0);
    if (!$productId) { echo json_encode(['ok'=>false]); exit; }

    // Remove old entry if exists, then insert fresh
    if ($userId) {
        $db->prepare("DELETE FROM recently_viewed WHERE user_id=? AND product_id=?")->execute([$userId, $productId]);
        $db->prepare("INSERT INTO recently_viewed (user_id, product_id) VALUES (?,?)")->execute([$userId, $productId]);
        // Keep only last 10
        $db->prepare("DELETE FROM recently_viewed WHERE user_id=? AND id NOT IN (SELECT id FROM (SELECT id FROM recently_viewed WHERE user_id=? ORDER BY viewed_at DESC LIMIT 10) t)")->execute([$userId, $userId]);
    } else {
        $db->prepare("DELETE FROM recently_viewed WHERE session_id=? AND product_id=?")->execute([$sessId, $productId]);
        $db->prepare("INSERT INTO recently_viewed (session_id, product_id) VALUES (?,?)")->execute([$sessId, $productId]);
        $db->prepare("DELETE FROM recently_viewed WHERE session_id=? AND id NOT IN (SELECT id FROM (SELECT id FROM recently_viewed WHERE session_id=? ORDER BY viewed_at DESC LIMIT 10) t)")->execute([$sessId, $sessId]);
    }
    echo json_encode(['ok'=>true]);
    exit;
}

// GET: return last 8 recently viewed
if ($userId) {
    $stmt = $db->prepare("SELECT p.* FROM recently_viewed rv JOIN produits p ON p.id=rv.product_id WHERE rv.user_id=? ORDER BY rv.viewed_at DESC LIMIT 8");
    $stmt->execute([$userId]);
} else {
    $stmt = $db->prepare("SELECT p.* FROM recently_viewed rv JOIN produits p ON p.id=rv.product_id WHERE rv.session_id=? ORDER BY rv.viewed_at DESC LIMIT 8");
    $stmt->execute([$sessId]);
}
echo json_encode(['ok'=>true,'products'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
