<?php
session_start();
require_once "../config/database.php";
header('Content-Type: application/json');

$db = Database::getConnection();

if (($_POST['action'] ?? '') === 'remove') {
    unset($_SESSION['coupon']);
    echo json_encode(['ok' => true]);
    exit;
}

$code  = strtoupper(trim($_POST['code'] ?? ''));
$total = floatval($_POST['total'] ?? 0);

if (!$code) {
    echo json_encode(['ok'=>false,'error'=>'Code manquant']); exit;
}

$stmt = $db->prepare("SELECT * FROM coupons WHERE code=? AND is_active=1");
$stmt->execute([$code]);
$coupon = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$coupon) {
    echo json_encode(['ok'=>false,'error'=>'Code invalide ou expiré']); exit;
}
if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < time()) {
    echo json_encode(['ok'=>false,'error'=>'Ce coupon a expiré']); exit;
}
if ($coupon['usage_limit'] > 0 && $coupon['used_count'] >= $coupon['usage_limit']) {
    echo json_encode(['ok'=>false,'error'=>'Quota de ce coupon épuisé']); exit;
}
if ($total < $coupon['min_order']) {
    echo json_encode(['ok'=>false,'error'=>'Minimum de commande non atteint ('.number_format($coupon['min_order'],0).' DH)']); exit;
}

$discount = 0;
$label    = '';
if ($coupon['type'] === 'percent') {
    $discount = round($total * $coupon['value'] / 100, 2);
    $label    = $coupon['value'] . '% de remise';
} elseif ($coupon['type'] === 'fixed') {
    $discount = min((float)$coupon['value'], $total);
    $label    = number_format($coupon['value'],0) . ' DH de remise';
} elseif ($coupon['type'] === 'free_delivery') {
    $discount = 0;
    $label    = 'Livraison gratuite';
}

$_SESSION['coupon'] = ['code'=>$code,'discount'=>$discount,'label'=>$label,'type'=>$coupon['type']];

echo json_encode(['ok'=>true,'discount'=>$discount,'label'=>$label,'new_total'=>$total-$discount]);
