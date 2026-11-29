<?php
session_start();

// 1. Vide les données de session
$_SESSION = [];

// 2. Supprime le cookie de session côté navigateur
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => (bool) $params['secure'],
        'httponly' => (bool) $params['httponly'],
        'samesite' => $params['samesite'] ?: 'Lax',
    ]);
}

// 3. Détruit la session côté serveur
session_destroy();

header('Location: login.php');
exit;
