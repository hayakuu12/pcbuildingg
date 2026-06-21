<?php
session_start();
require_once "../config/database.php";

$db = Database::getConnection();
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = trim($_POST["nom"]);
    $prenom = trim($_POST["prenom"]);
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    $check = $db->prepare("SELECT id FROM utilisateurs WHERE email = ?");
    $check->execute([$email]);

    if ($check->rowCount() > 0) {
        $message = "Email déjà utilisé";
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe)
                VALUES (?, ?, ?, ?)";

        $stmt = $db->prepare($sql);
        $stmt->execute([$nom, $prenom, $email, $hashedPassword]);

        header("Location: login.php");
        exit;
    }
}
?>

<?php include "layout/header.php"; ?>

<section class="auth-page">

    <div class="auth-card">

        <h1>Inscription</h1>

        <p class="auth-subtitle">
            Créez votre compte pour commander et configurer votre PC.
        </p>

        <?php if (!empty($message)): ?>
            <p class="error">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <form method="POST" class="auth-form" id="registerForm">

            <div class="input-group">
                <label>Nom</label>
                <input
                    type="text"
                    name="nom"
                    id="nom"
                    placeholder="Votre nom"
                    required
                >
            </div>

            <div class="input-group">
                <label>Prénom</label>
                <input
                    type="text"
                    name="prenom"
                    id="prenom"
                    placeholder="Votre prénom"
                    required
                >
            </div>

            <div class="input-group">
                <label>Email</label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    placeholder="exemple@gmail.com"
                    required
                >
            </div>

            <div class="input-group">
                <label>Mot de passe</label>

                <div class="password-box">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Minimum 6 caractères"
                        required
                    >

                    <button type="button" id="togglePassword">
                        Voir
                    </button>
                </div>
            </div>

            <p id="passwordHint" class="password-hint">
                Le mot de passe doit contenir au moins 6 caractères.
            </p>

            <button type="submit" class="btn">
                S'inscrire
            </button>

        </form>

        <p class="auth-link">
            Déjà inscrit ?
            <a href="login.php">Se connecter</a>
        </p>

    </div>

</section>

<script src="../public/js/auth.js"></script>

<?php include "layout/footer.php"; ?>