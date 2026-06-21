<?php
session_start();
require_once "../config/database.php";
require_once "../config/seasonal.php";
header('Content-Type: application/json');

$db = Database::getConnection();

if (!isWheelActiveDB($db)) {
    echo json_encode(['ok' => false, 'error' => 'not_season', 'season' => 'none']);
    exit;
}

// GET rewards list
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rewards = $db->query("SELECT * FROM spin_rewards WHERE is_active=1 ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $canSpin = false;
    if (isset($_SESSION['user_id'])) {
        $uid  = (int)$_SESSION['user_id'];
        $stmt = $db->prepare("SELECT id FROM user_spins WHERE user_id=? AND DATE(spun_at)=CURDATE()");
        $stmt->execute([$uid]);
        $canSpin = !$stmt->fetch();
    }
    echo json_encode(['ok'=>true,'rewards'=>$rewards,'can_spin'=>$canSpin]);
    exit;
}

// POST: perform spin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['ok'=>false,'error'=>'not_logged_in']); exit;
    }
    $uid = (int)$_SESSION['user_id'];

    // Check if already spun today
    $stmt = $db->prepare("SELECT id FROM user_spins WHERE user_id=? AND DATE(spun_at)=CURDATE()");
    $stmt->execute([$uid]);
    if ($stmt->fetch()) {
        echo json_encode(['ok'=>false,'error'=>'already_spun']); exit;
    }

    // Weighted random pick
    $rewards = $db->query("SELECT * FROM spin_rewards WHERE is_active=1")->fetchAll(PDO::FETCH_ASSOC);
    $totalProb = array_sum(array_column($rewards, 'probability'));
    $rand = (mt_rand() / mt_getrandmax()) * $totalProb;
    $cumulative = 0;
    $chosen = $rewards[0];
    foreach ($rewards as $r) {
        $cumulative += $r['probability'];
        if ($rand <= $cumulative) { $chosen = $r; break; }
    }

    // Generate coupon if needed
    $couponCode = null;
    if (in_array($chosen['type'], ['percent_discount','fixed_coupon','free_delivery'])) {
        $couponCode = strtoupper('SPIN' . substr(md5(uniqid()), 0, 8));
        $type = $chosen['type'] === 'percent_discount' ? 'percent' : ($chosen['type'] === 'fixed_coupon' ? 'fixed' : 'free_delivery');
        $db->prepare("INSERT INTO coupons (code,type,value,min_order,usage_limit) VALUES (?,?,?,?,?)")
           ->execute([$couponCode, $type, $chosen['value'], 0, 1]);
    }

    // Record spin
    $db->prepare("INSERT INTO user_spins (user_id,reward_id,coupon_generated) VALUES (?,?,?)")
       ->execute([$uid, $chosen['id'], $couponCode]);

    // Award loyalty points for spinning
    $db->prepare("INSERT INTO loyalty_points (user_id,points) VALUES (?,10) ON DUPLICATE KEY UPDATE points=points+10")
       ->execute([$uid]);

    echo json_encode(['ok'=>true,'reward'=>$chosen,'coupon'=>$couponCode]);
}
