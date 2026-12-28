<?php

$id = $routeParams['id'] ?? ($_GET['id'] ?? '');
if (!is_string($id) || !preg_match('/^[a-z0-9][a-z0-9-]*$/', $id)) {
    $page_not_found = true;
    return;
}

$veilleItem = getVeilleItemById($id);
if (!$veilleItem) {
    $page_not_found = true;
    return;
}

$page_seo_custom = [
    'title' => ($veilleItem['title'] ?? 'Veille Technologique') . ' — Gaston Krabansky',
    'description' => $veilleItem['short_description'] ?? $veilleItem['description'] ?? 'Consultez cette veille technologique menée dans le cadre du BTS SIO par Gaston Krabansky.',
    'canonical' => 'https://gastonkrabansky.fr/bts-sio/veilles/' . rawurlencode($id),
    'og_image' => $veilleItem['image'] ?? '/assets/images/profile/photo.webp',
    'og_type' => 'article',
    'schema' => [
        '@context' => 'https://schema.org',
        '@type' => 'TechArticle',
        'headline' => $veilleItem['title'] ?? '',
        'description' => $veilleItem['short_description'] ?? $veilleItem['description'] ?? '',
        'datePublished' => $veilleItem['date'] ?? null,
        'author' => [
            '@type' => 'Person',
            'name' => 'Gaston Krabansky',
            'url' => 'https://gastonkrabansky.fr',
        ],
        'publisher' => [
            '@type' => 'Person',
            'name' => 'Gaston Krabansky',
        ],
    ],
];
?>
<nav class="breadcrumb" aria-label="Fil d'Ariane">
    <a href="/">Accueil</a> /
    <a href="/bts-sio">BTS SIO</a> /
    <a href="/bts-sio/veilles">Veilles</a> /
    <span class="current"><?= htmlspecialchars($veilleItem['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
</nav>

<main class="veille-detail-container">
    <?= renderVeilleDetailHtml($veilleItem); ?>
</main>
