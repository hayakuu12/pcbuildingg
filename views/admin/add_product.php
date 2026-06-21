<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] != "admin") {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/database.php";
require_once "../../config/removebg.php";
$db = Database::getConnection();

$categories = $db->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = $_POST["nom"];
    $description = $_POST["description"];
    $prix = $_POST["prix"];
    $stock = $_POST["stock"];
    $categorie_id = $_POST["categorie_id"];
    $typeComposant = $_POST["type_composant"] ?? null;
    $socketType = !empty($_POST["socket_type"]) ? $_POST["socket_type"] : null;

    $imageName = "";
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

    $sql = "INSERT INTO produits (nom, description, prix, image, stock, categorie_id, type_composant, socket_type)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $db->prepare($sql);
    $stmt->execute([$nom, $description, $prix, $imageName, $stock, $categorie_id, $typeComposant, $socketType]);

    header("Location: products.php");
    exit;
}
?>

<?php include "../layout/header.php"; ?>

<section class="admin-form-container">
    <h1>Ajouter Produit</h1>

    <form method="POST" enctype="multipart/form-data" class="admin-form">

        <input type="text" name="nom" placeholder="Nom produit" required>

        <textarea name="description" placeholder="Description" required></textarea>

        <input type="number" step="0.01" name="prix" placeholder="Prix" required>

        <input type="number" name="stock" placeholder="Stock" required>

        <select name="categorie_id" required>
            <option value="">Choisir catégorie</option>

            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>">
                    <?= htmlspecialchars($cat['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="type_composant" required>
            <option value="">Type de composant</option>
            <option value="GPU">GPU</option>
            <option value="CPU">CPU</option>
            <option value="RAM">RAM</option>
            <option value="Motherboard">Carte mère</option>
            <option value="SSD">SSD</option>
            <option value="PSU">Alimentation</option>
            <option value="Case">Boîtier</option>
            <option value="NVMe">M.2 NVMe</option>
        </select>

        <select name="socket_type">
            <option value="">Socket (optionnel)</option>
            <option value="AM4">AM4</option>
            <option value="AM5">AM5</option>
            <option value="LGA1700">LGA1700</option>
        </select>

        <input type="file" name="image" accept="image/*" required>

        <button type="submit" class="btn">Ajouter</button>

    </form>
</section>

<?php include "../layout/footer.php"; ?>