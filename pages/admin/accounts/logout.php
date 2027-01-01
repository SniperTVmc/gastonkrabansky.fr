<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
    header('Location: ' . (adminIsAuthenticated() ? '/admin/dashboard' : '/admin'));
    exit;
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
 'secure' => $params['secure'],
        'httponly' => $params['httponly'],
 'samesite' => $params['samesite'] ?? 'Lax',
    ]);
}
session_destroy();
header('Location: /admin');
exit;
