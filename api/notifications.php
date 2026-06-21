<?php
require_once "../config/database.php";
header('Content-Type: application/json');

$db = Database::getConnection();

// Return random active notification (for dynamic toasts)
$notifs = $db->query("SELECT n.*, p.nom AS product_name FROM notifications n LEFT JOIN produits p ON p.id=n.product_id WHERE n.is_active=1 ORDER BY RAND() LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Also return recently purchased (from commandes) for social proof
$recent = $db->query("SELECT u.prenom, p.nom AS product_name, dc.created_at FROM details_commandes dc JOIN produits p ON p.id=dc.produit_id LEFT JOIN commandes c ON c.id=dc.commande_id LEFT JOIN utilisateurs u ON u.id=c.user_id ORDER BY dc.id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);

// Low stock products
$lowStock = $db->query("SELECT nom, stock FROM produits WHERE stock > 0 AND stock <= 3 ORDER BY RAND() LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);

// Viewing count (fake but realistic)
$viewing = $db->query("SELECT id, nom FROM produits WHERE stock > 0 ORDER BY RAND() LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['ok'=>true,'notifications'=>$notifs,'recent_purchases'=>$recent,'low_stock'=>$lowStock,'viewing'=>$viewing]);
