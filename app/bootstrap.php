<?php

define('APP_ROOT', dirname(__DIR__));

require_once APP_ROOT . '/app/services/database.php';
loadEnv(APP_ROOT . '/.env');

require_once APP_ROOT . '/app/config/seo.php';
require_once APP_ROOT . '/app/core/auth.php';
require_once APP_ROOT . '/app/core/view.php';
require_once APP_ROOT . '/app/core/rich-text.php';
require_once APP_ROOT . '/app/core/router.php';

require_once APP_ROOT . '/app/services/realisations.php';
require_once APP_ROOT . '/app/services/veilles.php';
require_once APP_ROOT . '/app/services/sections.php';
require_once APP_ROOT . '/app/services/easter.php';
require_once APP_ROOT . '/app/services/portfolio.php';
require_once APP_ROOT . '/app/services/contact.php';
require_once APP_ROOT . '/app/core/qr.php';
require_once APP_ROOT . '/app/core/mmdb.php';
require_once APP_ROOT . '/app/services/analytics.php';
require_once APP_ROOT . '/app/services/analytics-reports.php';
require_once APP_ROOT . '/app/services/campaigns.php';
require_once APP_ROOT . '/app/services/analytics-endpoints.php';
require_once APP_ROOT . '/app/services/sitemap.php';
require_once APP_ROOT . '/app/loaders/experiences.php';
require_once APP_ROOT . '/app/loaders/projets.php';
require_once APP_ROOT . '/app/loaders/realisations.php';
require_once APP_ROOT . '/app/loaders/veilles.php';

if (session_status() === PHP_SESSION_NONE) {
    $sessionSecure = (($_SERVER['HTTPS'] ?? '') !== '' && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $sessionSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
