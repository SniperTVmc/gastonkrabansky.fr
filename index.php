<?php
require_once __DIR__ . '/app/Core/SessionManager.php';
if (($_GET['route'] ?? null) !== 'analytics.collect') {
    SessionManager::start();
}

require_once __DIR__ . '/app/Core/FrontController.php';

(new FrontController())->dispatch($_GET);
