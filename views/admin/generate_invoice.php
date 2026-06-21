<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    exit;
}

require_once "../../vendor/autoload.php";
require_once "../../config/database.php";

use Dompdf\Dompdf;

$db = Database::getConnection();

if (!isset($_GET["id"])) {
    exit;
}

$id = $_GET["id"];

$stmt = $db->prepare("SELECT * FROM commandes WHERE id = ?");
$stmt->execute([$id]);

$commande = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$commande) {
    exit;
}

$sql = "SELECT details_commandes.*, produits.nom
        FROM details_commandes
        JOIN produits
        ON details_commandes.produit_id = produits.id
        WHERE commande_id = ?";

$stmt = $db->prepare($sql);
$stmt->execute([$id]);

$details = $stmt->fetchAll(PDO::FETCH_ASSOC);

$html = '
<h1>Facture</h1>

<p><strong>Référence :</strong> '.$commande["reference"].'</p>
<p><strong>Client :</strong> '.$commande["nom_client"].'</p>
<p><strong>Téléphone :</strong> '.$commande["telephone"].'</p>
<p><strong>Adresse :</strong> '.$commande["adresse"].'</p>

<hr>

<table width="100%" border="1" cellspacing="0" cellpadding="8">

<tr>
    <th>Produit</th>
    <th>Quantité</th>
    <th>Prix</th>
    <th>Sous-total</th>
</tr>
';

foreach ($details as $d) {

    $html .= '
    <tr>
        <td>'.$d["nom"].'</td>
        <td>'.$d["quantite"].'</td>
        <td>'.$d["prix_unitaire"].' DH</td>
        <td>'.$d["sous_total"].' DH</td>
    </tr>
    ';
}

$html .= '
</table>

<h2>Total : '.$commande["total"].' DH</h2>
';

$dompdf = new Dompdf();

$dompdf->loadHtml($html);

$dompdf->setPaper("A4", "portrait");

$dompdf->render();

$dompdf->stream(
    "facture-".$commande["reference"].".pdf",
    ["Attachment" => false]
);