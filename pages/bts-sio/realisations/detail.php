<?php

$id = $routeParams['id'] ?? ($_GET['id'] ?? '');
if (!is_string($id) || !preg_match('/^[a-z0-9][a-z0-9-]*$/', $id)) {
    $page_not_found = true;
    return;
}

$realisationItem = getRealisationItemById($id);
if (!$realisationItem) {
    $page_not_found = true;
    return;
}

$page_seo_custom = [
    'title' => ($realisationItem['title'] ?? 'Réalisation BTS SIO') . ' — Gaston Krabansky',
    'description' => $realisationItem['short_description'] ?? $realisationItem['description'] ?? 'Découvrez cette réalisation professionnelle effectuée dans le cadre du BTS SIO SLAM par Gaston Krabansky.',
    'canonical' => 'https://gastonkrabansky.fr/bts-sio/realisations/' . rawurlencode($id),
    'og_image' => $realisationItem['image'] ?? '/assets/images/profile/photo.webp',
    'og_type' => 'article',
    'schema' => [
        '@context' => 'https://schema.org',
        '@type' => 'CreativeWork',
        'name' => $realisationItem['title'] ?? '',
        'description' => $realisationItem['short_description'] ?? $realisationItem['description'] ?? '',
        'author' => [
            '@type' => 'Person',
            'name' => 'Gaston Krabansky',
            'url' => 'https://gastonkrabansky.fr',
        ],
    ],
];
?>
<nav class="breadcrumb" aria-label="Fil d'Ariane">
    <a href="/">Accueil</a> /
    <a href="/bts-sio">BTS SIO</a> /
    <a href="/bts-sio/realisations">Réalisations &amp; Compétences</a> /
    <span class="current"><?= htmlspecialchars($realisationItem['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
</nav>

<main class="realisation-detail-container">
    <?= renderRealisationsDetailHtml($realisationItem); ?>
</main>
