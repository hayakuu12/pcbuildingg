<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}
require_once "../config/database.php";

$db      = Database::getConnection();
$userId  = (int)$_SESSION['user_id'];
$buildId = intval($_GET['build_id'] ?? 0);

if (!$buildId) {
    header("Location: pc_builder.php"); exit;
}

$stmt = $db->prepare("SELECT * FROM saved_builds WHERE id=? AND user_id=?");
$stmt->execute([$buildId, $userId]);
$build = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$build) {
    header("Location: saved_builds.php"); exit;
}

// Load component IDs into builder_cart
$components = array_filter([
    $build['cpu_id'],
    $build['motherboard_id'],
    $build['gpu_id'],
    $build['ram_id'],
    $build['nvme_id'],
    $build['psu_id'],
]);

$_SESSION['builder_cart'] = array_values($components);

// Use existing add_build_to_card flow
header("Location: add_build_to_card.php");
exit;
