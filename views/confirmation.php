<?php
session_start();
require_once "../config/database.php";

$db = Database::getConnection();

if ($_SERVER["REQUEST_METHOD"] != "POST" || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$nom = $_POST['nom'];
$telephone = $_POST['telephone'];
$adresse = $_POST['adresse'];
$ville = $_POST['ville'];
$modePaiement = $_POST['mode_paiement'];
$recuVirement = isset($_POST['recu_virement']) ? trim($_POST['recu_virement']) : null;

$total = 0;

$ids = array_keys($_SESSION['cart']);
$placeholders = implode(",", array_fill(0, count($ids), "?"));

$sql = "SELECT * FROM produits WHERE id IN ($placeholders)";
$stmt = $db->prepare($sql);
$stmt->execute($ids);

$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($produits as $p) {
    $qte = $_SESSION['cart'][$p['id']];
    $total += $p['prix'] * $qte;
}

$subtotal    = $total;
$discount    = 0;
$couponCode  = null;
$couponLabel = null;

if (!empty($_SESSION['coupon'])) {
    $coup        = $_SESSION['coupon'];
    $discount    = (float)$coup['discount'];
    $couponCode  = $coup['code'];
    $couponLabel = $coup['label'];
    $total       = max(0, $total - $discount);
    $db->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE code=?")->execute([$couponCode]);
    unset($_SESSION['coupon']);
}

$reference = "CMD-" . time();

$userId = $_SESSION["user_id"] ?? null;

$sql = "INSERT INTO commandes
(reference, user_id, nom_client, telephone, adresse, ville, mode_paiement, total, statut, recu_virement)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $db->prepare($sql);

$stmt->execute([
    $reference,
    $userId,
    $nom,
    $telephone,
    $adresse,
    $ville,
    $modePaiement,
    $total,
    "En cours",
    $recuVirement
]);

$commandeId = $db->lastInsertId();

foreach ($produits as $p) {
    $qte = $_SESSION['cart'][$p['id']];
    $sousTotal = $p['prix'] * $qte;

    $sql = "INSERT INTO details_commandes
    (commande_id, produit_id, quantite, prix_unitaire, sous_total)
    VALUES (?, ?, ?, ?, ?)";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        $commandeId,
        $p['id'],
        $qte,
        $p['prix'],
        $sousTotal
    ]);
}

unset($_SESSION['cart']);
?>

<?php include "layout/header.php"; ?>

<section class="confirmation-page">

    <div class="success-card">

        <div class="success-icon" id="successIcon">
            ✓
        </div>

        <h1>Commande confirmée</h1>

        <p class="thanks">
            Merci <strong><?= htmlspecialchars($nom) ?></strong>, votre commande a été enregistrée avec succès.
        </p>

        <div class="order-summary">

            <div class="summary-row">
                <span>Référence</span>
                <strong><?= htmlspecialchars($reference) ?></strong>
            </div>

            <?php if ($discount > 0): ?>
            <div class="summary-row">
                <span>Sous-total</span>
                <strong><?= number_format($subtotal, 0, ',', ' ') ?> DH</strong>
            </div>
            <div class="summary-row">
                <span>Remise (<?= htmlspecialchars($couponLabel) ?>)</span>
                <strong style="color:#34d399;">-<?= number_format($discount, 0, ',', ' ') ?> DH</strong>
            </div>
            <?php endif; ?>
            <div class="summary-row">
                <span>Total payé</span>
                <strong><?= number_format($total, 0, ',', ' ') ?> DH</strong>
            </div>

            <div class="summary-row">
                <span>Mode de paiement</span>
                <strong><?= htmlspecialchars($modePaiement) ?></strong>
            </div>

            <div class="summary-row">
                <span>Statut</span>
                <strong class="status">En cours</strong>
            </div>

        </div>

        <div class="confirmation-actions">
            <a href="products.php" class="btn">Retour aux produits</a>
            <a href="profile.php" class="btn btn-secondary">Voir mes commandes</a>
        </div>

    </div>

</section>

<script>
const card = document.querySelector(".success-card");
const icon = document.getElementById("successIcon");

window.addEventListener("load", () => {
    card.classList.add("show");
    icon.classList.add("pop");
});

document.querySelectorAll(".summary-row").forEach((row, index) => {
    setTimeout(() => {
        row.classList.add("show-row");
    }, 300 + index * 150);
});
</script>

<?php include "layout/footer.php"; ?>