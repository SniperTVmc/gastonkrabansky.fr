<?php

return [
    'public' => [
        '/' => ['page' => 'home.php', 'seo' => 'accueil', 'body_page' => 'accueil'],
        '/competences' => ['page' => 'skills.php', 'seo' => 'competences'],
        '/contact' => ['page' => 'contact.php', 'seo' => 'contact'],
        '/cv' => ['page' => 'cv.php', 'seo' => 'cv'],
        '/projets' => ['page' => 'projets/list.php', 'seo' => 'projets'],
        '/projets/{id}' => ['page' => 'projets/detail.php', 'seo' => 'projets'],
        '/experiences' => ['page' => 'experiences/list.php', 'seo' => 'experiences'],
        '/experiences/{type}/{id}' => [
            'page' => 'experiences/detail.php',
            'seo' => 'experiences',
            'constraints' => ['type' => 'scolaire|professionnel'],
        ],
        '/mentions-legales' => ['page' => 'legal/mentions-legales.php', 'seo' => 'mentions_legales'],
        '/politique-de-confidentialite' => ['page' => 'legal/privacy.php', 'seo' => 'politique_confidentialite'],
        '/politique-cookies' => ['page' => 'legal/cookies.php', 'seo' => 'politique_cookies'],
    ],
    'bts-sio' => [
        '/bts-sio' => ['page' => 'bts-sio/presentation.php', 'seo' => 'bts_presentation'],
        '/bts-sio/realisations' => ['page' => 'bts-sio/realisations/list.php', 'seo' => 'bts_realisations'],
        '/bts-sio/realisations/{id}' => ['page' => 'bts-sio/realisations/detail.php', 'seo' => 'bts_realisations'],
        '/bts-sio/veilles' => ['page' => 'bts-sio/veilles/list.php', 'seo' => 'veilles'],
        '/bts-sio/veilles/{id}' => ['page' => 'bts-sio/veilles/detail.php', 'seo' => 'veilles'],
    ],
    'admin' => [
        '/admin' => [
            'page' => 'admin/login.php',
            'seo' => 'admin',
            'body_page' => 'admin-login',
            'auth' => false,
            'navigation' => false,
            'footer' => false,
        ],
        '/admin/logout' => [
            'page' => 'admin/logout.php',
            'body_page' => 'admin-logout',
            'auth' => false,
            'navigation' => false,
            'footer' => false,
        ],
        '/admin/dashboard' => ['page' => 'admin/dashboard.php', 'seo' => 'admin', 'body_page' => 'admin-dashboard'],
        '/admin/realisations' => ['page' => 'admin/realisations.php', 'seo' => 'admin', 'body_page' => 'admin-realisations'],
        '/admin/realisations/new' => ['page' => 'admin/realisation.php', 'seo' => 'admin', 'body_page' => 'admin-realisation-new'],
        '/admin/realisations/{id}' => ['page' => 'admin/realisation.php', 'seo' => 'admin', 'body_page' => 'admin-realisations'],
        '/admin/messages' => ['page' => 'admin/messages.php', 'seo' => 'admin', 'body_page' => 'admin-messages'],
        '/admin/messages/{id}' => [
            'page' => 'admin/message.php',
            'seo' => 'admin',
            'body_page' => 'admin-message',
            'constraints' => ['id' => '[1-9][0-9]*'],
        ],
        '/admin/notifications' => ['page' => 'admin/notifications.php', 'seo' => 'admin', 'body_page' => 'admin-notifications'],
    ],
];
