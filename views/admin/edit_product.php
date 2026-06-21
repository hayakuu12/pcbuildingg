<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/database.php";
require_once "../../config/removebg.php";
$db = Database::getConnection();

if (!isset($_GET["id"])) {
    header("Location: products.php");
    exit;
}

$id = $_GET["id"];

$stmt = $db->prepare("SELECT * FROM produits WHERE id = ?");
$stmt->execute([$id]);
$produit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produit) {
    header("Location: products.php");
    exit;
}

$categories = $db->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = $_POST["nom"];
    $description = $_POST["description"];
    $prix = $_POST["prix"];
    $stock = $_POST["stock"];
    $categorie_id = $_POST["categorie_id"];
    $typeComposant = $_POST["type_composant"] ?? null;
    $socketType = !empty($_POST["socket_type"]) ? $_POST["socket_type"] : null;

    $imageName = $produit["image"];
    $destDir   = "../../public/images/produits/";

    if (!empty($_FILES["image"]["name"])) {
        $removed = removeBg($_FILES["image"]["tmp_name"], $destDir);
        if ($removed) {
            $imageName = $removed;
        } else {
            // API failed → save original
            $imageName = time() . "_" . basename($_FILES["image"]["name"]);
            move_uploaded_file($_FILES["image"]["tmp_name"], $destDir . $imageName);
        }
    }

    $sql = "UPDATE produits
            SET nom = ?, description = ?, prix = ?, image = ?, stock = ?, categorie_id = ?,
                type_composant = ?, socket_type = ?
            WHERE id = ?";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        $nom,
        $description,
        $prix,
        $imageName,
        $stock,
        $categorie_id,
        $typeComposant,
        $socketType,
        $id
    ]);

    header("Location: products.php");
    exit;
}
?>

<?php include "../layout/header.php"; ?>

<section class="admin-form-container">
    <h1>Modifier Produit</h1>

    <form method="POST" enctype="multipart/form-data" class="admin-form">

        <input type="text" name="nom" value="<?= htmlspecialchars($produit['nom']) ?>" required>

        <textarea name="description" required><?= htmlspecialchars($produit['description']) ?></textarea>

        <input type="number" step="0.01" name="prix" value="<?= $produit['prix'] ?>" required>

        <input type="number" name="stock" value="<?= $produit['stock'] ?>" required>

        <select name="categorie_id" required>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" 
                    <?= $cat['id'] == $produit['categorie_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="type_composant" required>
            <option value="">Type de composant</option>
            <?php foreach (['GPU','CPU','RAM','Motherboard','SSD','PSU','Case','NVMe'] as $t): ?>
                <option value="<?= $t ?>" <?= $produit['type_composant'] === $t ? 'selected' : '' ?>>
                    <?= $t === 'Motherboard' ? 'Carte mère' : $t ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="socket_type">
            <option value="">Socket (optionnel)</option>
            <?php foreach (['AM4','AM5','LGA1700'] as $s): ?>
                <option value="<?= $s ?>" <?= $produit['socket_type'] === $s ? 'selected' : '' ?>>
                    <?= $s ?>
                </option>
            <?php endforeach; ?>
        </select>

        <p>Image actuelle :</p>
        <img src="../../public/images/produits/<?= htmlspecialchars($produit['image']) ?>" width="120">

        <input type="file" name="image" accept="image/*">

        <button type="submit" class="btn">Modifier</button>

    </form>
</section>

<?php include "../layout/footer.php"; ?>