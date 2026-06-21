<?php
session_start();
require_once "../config/database.php";
require_once "../config/oauth.php";

$db = Database::getConnection();
$message = "";

// ── OAUTH REDIRECT BUILDERS ───────────────────────────────────
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

$googleUrl = 'https://accounts.google.com/o/oauth2/auth?' . http_build_query([
    'client_id'     => GOOGLE_CLIENT_ID,
    'redirect_uri'  => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope'         => 'email profile',
    'state'         => $state,
    'prompt'        => 'select_account',
]);

// Error messages from OAuth callbacks
$oauthErrors = [
    'no_email'     => 'Le compte ne partage pas son email.',
    'blocked'      => 'Votre compte est bloqué.',
    'token_failed' => 'Échec de connexion OAuth. Réessayez.',
];
if (!empty($_GET['error']) && isset($oauthErrors[$_GET['error']])) {
    $message = $oauthErrors[$_GET['error']];
}

$success = (!empty($_GET['reset']) && $_GET['reset'] === 'success')
    ? 'Mot de passe modifié avec succès. Connectez-vous.'
    : '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    $stmt = $db->prepare("SELECT * FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user["mot_de_passe"])) {
        if (isset($user["actif"]) && !$user["actif"]) {
            $message = "Votre compte est bloqué.";
        } else {
            $_SESSION["user_id"]   = $user["id"];
            $_SESSION["user_nom"]  = $user["nom"];
            $_SESSION["user_role"] = $user["role"];
            header("Location: /pcbuilding/index.php");
            exit;
        }
    } else {
        $message = "Email ou mot de passe incorrect.";
    }
}
?>

<?php include "layout/header.php"; ?>

<section class="auth-page">

    <div class="auth-card">

        <h1>Connexion</h1>
        <p class="auth-subtitle">Connectez-vous pour gérer vos commandes et votre PC Build.</p>

        <?php if (!empty($success)): ?>
            <p class="success"><?= htmlspecialchars($success) ?></p>
        <?php endif; ?>

        <?php if (!empty($message)): ?>
            <p class="error">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <form method="POST" class="auth-form" id="loginForm">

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
                        placeholder="Votre mot de passe"
                        required
                    >

                    <button type="button" id="togglePassword">
                        Voir
                    </button>
                </div>
            </div>

            <button type="submit" class="btn">
                Se connecter
            </button>

        </form>

        <p class="auth-link" style="margin-top:14px;">
            <a href="forgot_password.php">Mot de passe oublié ?</a>
        </p>

        <div class="oauth-divider">
            <span>ou continuer avec</span>
        </div>

        <div class="oauth-buttons">

            <a href="<?= $googleUrl ?>" class="oauth-btn oauth-google" style="width:100%;justify-content:center;">
                <svg viewBox="0 0 24 24" width="20" height="20">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                Continuer avec Google
            </a>

        </div>

        <p class="auth-link">
            Pas encore de compte ?
            <a href="register.php">Créer un compte</a>
        </p>

    </div>

</section>

<script src="../public/js/auth.js"></script>

<?php include "layout/footer.php"; ?>