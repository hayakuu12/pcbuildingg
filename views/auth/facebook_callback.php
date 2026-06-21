<?php
session_start();
require_once "../../config/database.php";
require_once "../../config/oauth.php";

$db = Database::getConnection();

// CSRF check
if (empty($_GET['state']) || $_GET['state'] !== ($_SESSION['oauth_state'] ?? '')) {
    die("Requête invalide (state mismatch).");
}
unset($_SESSION['oauth_state']);

if (isset($_GET['error'])) {
    header("Location: /pcbuilding/views/login.php?error=" . urlencode($_GET['error_description'] ?? $_GET['error']));
    exit;
}

if (empty($_GET['code'])) {
    header("Location: /pcbuilding/views/login.php?error=no_code");
    exit;
}

// 1. Exchange code → access token
$token = oauthCurl('https://graph.facebook.com/v18.0/oauth/access_token?' . http_build_query([
    'client_id'     => FACEBOOK_APP_ID,
    'client_secret' => FACEBOOK_APP_SECRET,
    'redirect_uri'  => FACEBOOK_REDIRECT_URI,
    'code'          => $_GET['code'],
]));

if (empty($token['access_token'])) {
    header("Location: /pcbuilding/views/login.php?error=token_failed");
    exit;
}

// 2. Get user info
$info = oauthCurl('https://graph.facebook.com/me?fields=id,first_name,last_name,email&access_token=' . urlencode($token['access_token']));

$email  = $info['email']      ?? '';
$nom    = $info['last_name']  ?? 'Utilisateur';
$prenom = $info['first_name'] ?? '';

oauthLogin($db, $email, $nom, $prenom, 'facebook');
