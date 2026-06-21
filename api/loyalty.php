<?php
session_start();
require_once "../config/database.php";
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['ok'=>false,'error'=>'not_logged_in']); exit;
}

$db  = Database::getConnection();
$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'claim_daily') {
        // Check if already claimed today
        $stmt = $db->prepare("SELECT id FROM daily_rewards WHERE user_id=? AND DATE(claimed_at)=CURDATE()");
        $stmt->execute([$uid]);
        if ($stmt->fetch()) {
            echo json_encode(['ok'=>false,'error'=>'already_claimed']); exit;
        }
        // Award 15 points
        $db->prepare("INSERT INTO loyalty_points (user_id,points) VALUES (?,15) ON DUPLICATE KEY UPDATE points=points+15")->execute([$uid]);
        $db->prepare("INSERT INTO daily_rewards (user_id,reward_type,reward_value) VALUES (?,'points','15')")->execute([$uid]);
        $db->prepare("INSERT INTO loyalty_transactions (user_id,points,type,description) VALUES (?,15,'bonus','Récompense journalière')")->execute([$uid]);
        echo json_encode(['ok'=>true,'points'=>15,'message'=>'+15 points journaliers!']);
        exit;
    }

    if ($action === 'add') {
        $pts  = intval($_POST['points'] ?? 0);
        $desc = htmlspecialchars($_POST['description'] ?? 'Points gagnés', ENT_QUOTES);
        $db->prepare("INSERT INTO loyalty_points (user_id,points) VALUES (?,?) ON DUPLICATE KEY UPDATE points=points+?")->execute([$uid,$pts,$pts]);
        $db->prepare("INSERT INTO loyalty_transactions (user_id,points,type,description) VALUES (?,?,'earn',?)")->execute([$uid,$pts,$desc]);
        echo json_encode(['ok'=>true]);
        exit;
    }
}

// GET balance
$stmt = $db->prepare("SELECT points FROM loyalty_points WHERE user_id=?");
$stmt->execute([$uid]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$points = $row ? (int)$row['points'] : 0;

// Check daily reward status
$stmt2 = $db->prepare("SELECT id FROM daily_rewards WHERE user_id=? AND DATE(claimed_at)=CURDATE()");
$stmt2->execute([$uid]);
$claimedToday = (bool)$stmt2->fetch();

// Recent transactions
$stmt3 = $db->prepare("SELECT * FROM loyalty_transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
$stmt3->execute([$uid]);
$transactions = $stmt3->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['ok'=>true,'points'=>$points,'claimed_today'=>$claimedToday,'transactions'=>$transactions]);
