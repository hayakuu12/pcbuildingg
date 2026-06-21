<?php
session_start();
require_once "../config/database.php";

if (empty($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit;
}

$db      = Database::getConnection();
$email   = $_SESSION['reset_email'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code     = trim($_POST['code']     ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm']  ?? '');

    if ($password !== $confirm) {
        $message = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($password) < 6) {
        $message = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        $stmt = $db->prepare("SELECT id FROM password_resets WHERE email = ? AND code = ? AND expires_at > NOW()");
        $stmt->execute([$email, $code]);

        if ($stmt->rowCount() > 0) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE email = ?")->execute([$hashed, $email]);
            $db->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);

            unset($_SESSION['reset_email']);
            header("Location: login.php?reset=success");
            exit;
        } else {
            $message = "Code invalide ou expiré.";
        }
    }
}
?>

<?php include "layout/header.php"; ?>

<section class="auth-page">
    <div class="auth-card">

        <h1>Nouveau mot de passe</h1>
        <p class="auth-subtitle">
            Un code à 6 chiffres a été envoyé à <strong style="color:#38bdf8"><?= htmlspecialchars($email) ?></strong>
        </p>

        <?php if (!empty($message)): ?>
            <p class="error"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <form method="POST" class="auth-form" id="resetForm">

            <div class="input-group">
                <label>Code à 6 chiffres</label>
                <input
                    type="text"
                    name="code"
                    placeholder="000000"
                    maxlength="6"
                    pattern="\d{6}"
                    inputmode="numeric"
                    style="letter-spacing:10px;font-size:22px;text-align:center;"
                    required
                >
            </div>

            <div class="input-group">
                <label>Nouveau mot de passe</label>
                <div class="password-box">
                    <input type="password" name="password" id="password" placeholder="Minimum 6 caractères" required>
                    <button type="button" id="togglePassword">Voir</button>
                </div>
            </div>

            <div class="input-group">
                <label>Confirmer le mot de passe</label>
                <div class="password-box">
                    <input type="password" name="confirm" id="confirm" placeholder="Répétez le mot de passe" required>
                    <button type="button" id="toggleConfirm">Voir</button>
                </div>
            </div>

            <button type="submit" class="btn">Changer le mot de passe</button>

        </form>

        <p class="auth-link"><a href="forgot_password.php">Renvoyer le code</a></p>

    </div>
</section>

<script src="../public/js/auth.js"></script>
<script>
document.getElementById('toggleConfirm').addEventListener('click', function () {
    const input = document.getElementById('confirm');
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    this.textContent = isHidden ? 'Masquer' : 'Voir';
});
</script>

<?php include "layout/footer.php"; ?>
