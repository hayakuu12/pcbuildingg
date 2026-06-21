<?php
session_start();
require_once "../config/database.php";
require_once "../config/mail.php";
require_once "../vendor/autoload.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$db = Database::getConnection();

$db->exec("CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    code VARCHAR(6) NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX idx_email (email)
)");

$message = "";
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    $stmt = $db->prepare("SELECT id FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->rowCount() > 0) {
        $code    = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        $db->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
        $db->prepare("INSERT INTO password_resets (email, code, expires_at) VALUES (?, ?, ?)")
           ->execute([$email, $code, $expires]);

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USERNAME;
            $mail->Password   = MAIL_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = MAIL_PORT;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = 'Code de réinitialisation — PC Building';
            $mail->Body    = '
                <div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;background:#0e1222;color:#e2e8f0;border-radius:16px;padding:32px;text-align:center;">
                    <h2 style="color:#38bdf8;margin-bottom:8px;">PC Building Store</h2>
                    <p style="color:#94a3b8;margin-bottom:24px;">Votre code de réinitialisation de mot de passe :</p>
                    <div style="background:#080c18;border:1px dashed rgba(56,189,248,.4);border-radius:12px;padding:20px;margin-bottom:24px;">
                        <span style="font-size:42px;font-weight:900;letter-spacing:14px;color:#38bdf8;font-family:monospace;">' . $code . '</span>
                    </div>
                    <p style="color:#64748b;font-size:13px;">Ce code expire dans <strong style="color:#e2e8f0;">15 minutes</strong>.<br>Si vous n\'avez pas demandé cela, ignorez cet email.</p>
                </div>';
            $mail->AltBody = "Votre code de réinitialisation : $code\nExpire dans 15 minutes.";

            $mail->send();
            $_SESSION['reset_email'] = $email;
            header("Location: reset_password.php");
            exit;
        } catch (Exception $e) {
            $message = "Erreur d'envoi : " . $mail->ErrorInfo;
            $db->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
        }
    } else {
        $message = "Aucun compte trouvé avec cet email.";
    }
}
?>

<?php include "layout/header.php"; ?>

<section class="auth-page">
    <div class="auth-card">

        <h1>Mot de passe oublié</h1>
        <p class="auth-subtitle">Entrez votre email et nous vous enverrons un code à 6 chiffres.</p>

        <?php if (!empty($message)): ?>
            <p class="error"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <form method="POST" class="auth-form">
            <div class="input-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="exemple@gmail.com" required>
            </div>
            <button type="submit" class="btn">Envoyer le code</button>
        </form>

        <p class="auth-link"><a href="login.php">Retour à la connexion</a></p>

    </div>
</section>

<?php include "layout/footer.php"; ?>
