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
    $action = $_POST['action'] ?? 'save';

    if ($action === 'save') {
        $name       = trim($_POST['name'] ?? 'Mon Build');
        $name       = htmlspecialchars($name, ENT_QUOTES);
        $cpu        = intval($_POST['cpu_id'] ?? 0) ?: null;
        $mb         = intval($_POST['motherboard_id'] ?? 0) ?: null;
        $gpu        = intval($_POST['gpu_id'] ?? 0) ?: null;
        $ram        = intval($_POST['ram_id'] ?? 0) ?: null;
        $nvme       = intval($_POST['nvme_id'] ?? 0) ?: null;
        $psu        = intval($_POST['psu_id'] ?? 0) ?: null;
        $total      = floatval($_POST['total_price'] ?? 0);
        $gaming     = intval($_POST['gaming_score'] ?? 0);
        $streaming  = intval($_POST['streaming_score'] ?? 0);
        $prod       = intval($_POST['productivity_score'] ?? 0);
        $fps        = intval($_POST['fps_1080'] ?? 0);

        $stmt = $db->prepare("INSERT INTO saved_builds (user_id,name,cpu_id,motherboard_id,gpu_id,ram_id,nvme_id,psu_id,total_price,gaming_score,streaming_score,productivity_score,fps_1080) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$userId,$name,$cpu,$mb,$gpu,$ram,$nvme,$psu,$total,$gaming,$streaming,$prod,$fps]);
        echo json_encode(['ok'=>true,'id'=>$db->lastInsertId()]);
        exit;
    }

    if ($action === 'toggle_favorite') {
        $buildId = intval($_POST['build_id'] ?? 0);
        $stmt = $db->prepare("UPDATE saved_builds SET is_favorite = 1-is_favorite WHERE id=? AND user_id=?");
        $stmt->execute([$buildId, $userId]);
        echo json_encode(['ok'=>true]);
        exit;
    }

    if ($action === 'delete') {
        $buildId = intval($_POST['build_id'] ?? 0);
        $db->prepare("DELETE FROM saved_builds WHERE id=? AND user_id=?")->execute([$buildId, $userId]);
        echo json_encode(['ok'=>true]);
        exit;
    }
}

// GET: list builds
$stmt = $db->prepare("SELECT * FROM saved_builds WHERE user_id=? ORDER BY is_favorite DESC, created_at DESC");
$stmt->execute([$userId]);
echo json_encode(['ok'=>true,'builds'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
