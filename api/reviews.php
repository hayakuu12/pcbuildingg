<?php
session_start();
require_once "../config/database.php";
header('Content-Type: application/json');

$db = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['ok'=>false,'error'=>'not_logged_in']); exit;
    }
    $uid       = (int)$_SESSION['user_id'];
    $productId = intval($_POST['product_id'] ?? 0);
    $rating    = max(1, min(5, intval($_POST['rating'] ?? 5)));
    $review    = htmlspecialchars(trim($_POST['review'] ?? ''), ENT_QUOTES);

    $stmt = $db->prepare("INSERT INTO product_reviews (user_id,product_id,rating,review) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating), review=VALUES(review), created_at=NOW()");
    $stmt->execute([$uid, $productId, $rating, $review]);

    // Award loyalty points for reviewing
    $db->prepare("INSERT INTO loyalty_points (user_id,points) VALUES (?,5) ON DUPLICATE KEY UPDATE points=points+5")->execute([$uid]);

    echo json_encode(['ok'=>true]);
    exit;
}

$productId = intval($_GET['product_id'] ?? 0);
if (!$productId) { echo json_encode(['ok'=>false,'error'=>'missing id']); exit; }

$stmt = $db->prepare("SELECT r.*, u.nom, u.prenom FROM product_reviews r JOIN utilisateurs u ON u.id=r.user_id WHERE r.product_id=? ORDER BY r.created_at DESC");
$stmt->execute([$productId]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

$avg = 0;
if ($reviews) {
    $avg = round(array_sum(array_column($reviews,'rating')) / count($reviews), 1);
}

echo json_encode(['ok'=>true,'reviews'=>$reviews,'avg'=>$avg,'count'=>count($reviews)]);
