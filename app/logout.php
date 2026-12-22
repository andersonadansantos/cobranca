<?php
require_once __DIR__ . '/../includes/auth.php';

// Logout do app: encerra sessão e volta para a tela de login do app.
$appLogin = 'acesso.php';
if (($_SESSION['app_login_page'] ?? '') === 'index.php') {
    $appLogin = 'index.php';
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
header('Location: ' . $appLogin, true, 303);
exit;
