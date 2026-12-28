<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !CsrfTokenManager::isValid((string) ($_POST['csrf_token'] ?? ''))
) {
    http_response_code(403);
    exit('Requête refusée.');
}

SessionManager::destroy();
header('Location: /admin');
exit;