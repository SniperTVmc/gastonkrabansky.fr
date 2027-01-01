<?php

return [
    'endpoint' => '/api/analytics/collect',

    'defaults' => [
        'enabled' => true,
        'exclude_admin' => true,
 'honor_dnt' => false,
 'consent_banner' => true,
        'pending_mode' => 'collect',
 'anon_on_refusal' => true,
        'geo_precision' => 'city',
 'retention_days' => 395,
 'auto_purge' => true,
        'cloudflare' => false,
        'rate_limit' => 180,
    ],

    'consent_cookie' => 'gk_consent',
    'visitor_cookie' => 'gk_vid',

    'session_timeout' => 1800,
    'max_body_bytes' => 6144,
    'max_events_per_request' => 8,

    'event_types' => ['page_view', 'engage', 'scroll', 'click', 'outbound', 'download', 'contact', 'not_found', 'easter'],
    'contact_events' => ['form_start', 'form_submit', 'form_sent', 'form_error'],
    'cv_pattern' => '~/cv/|/cv[^/]*\.pdf$~i',

    'allowed_hosts' => ['gastonkrabansky.fr', 'www.gastonkrabansky.fr'],

    'bot_pattern' => '~(bot|crawl|spider|slurp|archiver|headless|lighthouse|pagespeed|gtmetrix|pingdom|uptime|monitor|curl|wget|python|java/|httpclient|http-client|go-http|libwww|okhttp|axios|node-fetch|undici|phantom|selenium|puppeteer|playwright|facebookexternalhit|preview|scrapy|postman|insomnia|semrush|ahrefs|mj12|dataprovider|censys|zgrab|masscan|nmap|feedfetcher|validator)~i',

    'search_engines' => [
 'google.' => 'google', 'bing.com' => 'bing', 'duckduckgo.com' => 'duckduckgo',
        'ecosia.org' => 'ecosia', 'qwant.com' => 'qwant', 'yahoo.' => 'yahoo', 'search.brave.com' => 'brave',
    ],
    'social_networks' => [
        'linkedin.com' => 'linkedin', 'lnkd.in' => 'linkedin', 'github.com' => 'github',
        'facebook.com' => 'facebook', 'fb.com' => 'facebook', 'instagram.com' => 'instagram',
 't.co' => 'x', 'twitter.com' => 'x', 'x.com' => 'x', 'youtube.com' => 'youtube',
 'reddit.com' => 'reddit', 'discord.com' => 'discord', 'welcometothejungle.com' => 'welcometothejungle',
    ],

    'funnels' => [
        'recruiter' => [
     'label' => 'Parcours recruteur',
     'steps' => [
         ['sessions', 'Visite'],
         ['f_content', 'Projets / expériences consultés'],
  ['f_cv', 'CV consulté'],
  ['f_cv_dl', 'CV téléchargé'],
         ['f_contact', 'Page contact'],
         ['f_contact_start', 'Message commencé'],
         ['f_contact_sent', 'Message envoyé'],
     ],
        ],
        'bts' => [
     'label' => 'Parcours BTS SIO',
     'steps' => [
         ['sessions', 'Visite'],
         ['f_bts', 'Espace BTS SIO'],
  ['f_bts_detail', 'Réalisation / veille lue'],
  ['f_cv', 'CV consulté'],
  ['f_contact_sent', 'Message envoyé'],
     ],
 ],
    ],

    'goal_metrics' => [
        'clicks' => 'Clics sur le lien',
        'sessions' => 'Sessions',
        'cv_downloads' => 'Téléchargements du CV',
 'contact_sent' => 'Messages envoyés',
    ],

    'campaign_statuses' => [
        'draft' => 'Brouillon',
        'active' => 'Active',
        'paused' => 'En pause',
        'archived' => 'Archivée',
    ],

    'easter_secrets' => [
        'hero_firefly' => [
     'label' => 'Luciole dorée',
     'icon' => 'fa-wand-magic-sparkles',
     'where' => 'Accueil · en-tête',
     'setting' => 'hero_firefly',
     'events' => ['hero_firefly_click'],
     'preview' => 'hero_firefly_hover',
     'desc' => 'Clic sur la luciole cachée près du titre principal.',
 ],
        'firefly_page' => [
     'label' => 'Page cachée /firefly',
     'icon' => 'fa-book-open',
            'where' => '/firefly',
     'setting' => 'enabled',
     'events' => ['firefly_open'],
     'desc' => 'Arrivée sur la page secrète, quel que soit le chemin.',
        ],
 'journal_open' => [
     'label' => 'Journal ouvert',
     'icon' => 'fa-book',
     'where' => '/firefly',
     'setting' => 'enabled',
     'events' => ['journal_open'],
     'desc' => 'Première page du journal tournée.',
 ],
        'journal_end' => [
     'label' => 'Journal terminé',
     'icon' => 'fa-flag-checkered',
            'where' => '/firefly',
     'setting' => 'enabled',
     'events' => ['journal_end'],
     'desc' => 'Dernière page du journal atteinte.',
     'completion' => true,
        ],
 'scroll_trail' => [
            'label' => 'Papillon de défilement',
     'icon' => 'fa-feather',
     'where' => 'Accueil · bas de page',
     'setting' => 'scroll_trail',
     'derived' => ['scroll', '100', '/'],
     'desc' => 'Accueil lu jusqu’en bas : le tatouage est complet.',
        ],
    ],
];
