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
    header("Location: /pcbuilding/views/login.php?error=" . urlencode($_GET['error']));
    exit;
}

if (empty($_GET['code'])) {
    header("Location: /pcbuilding/views/login.php?error=no_code");
    exit;
}

// 1. Exchange code → access token
$token = oauthCurl('https://oauth2.googleapis.com/token', [
    'code'          => $_GET['code'],
    'client_id'     => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri'  => GOOGLE_REDIRECT_URI,
    'grant_type'    => 'authorization_code',
]);

if (empty($token['access_token'])) {
    header("Location: /pcbuilding/views/login.php?error=token_failed");
    exit;
}

// 2. Get user info
$info = oauthCurl('https://www.googleapis.com/oauth2/v2/userinfo', null, $token['access_token']);

$email  = $info['email']       ?? '';
$nom    = $info['family_name'] ?? ($info['name'] ?? 'Utilisateur');
$prenom = $info['given_name']  ?? '';

oauthLogin($db, $email, $nom, $prenom, 'google');
