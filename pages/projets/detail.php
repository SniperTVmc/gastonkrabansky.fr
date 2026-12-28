<?php

$id = $routeParams['id'] ?? ($_GET['id'] ?? '');
if (!is_string($id) || !preg_match('/^[a-z0-9][a-z0-9-]*$/', $id)) {
    $page_not_found = true;
    return;
}

$projetItem = getProjetItemById($id);
if (!$projetItem) {
    $page_not_found = true;
    return;
}

$page_seo_custom = [
    'title' => ($projetItem['title'] ?? 'Projet') . ' — Gaston Krabansky',
    'description' => $projetItem['short_description'] ?? $projetItem['description'] ?? 'Découvrez les détails du projet ' . ($projetItem['title'] ?? ''),
    'canonical' => 'https://gastonkrabansky.fr/projets/' . rawurlencode($id),
    'og_image' => $projetItem['image'] ?? '/assets/images/profile/photo.webp',
    'og_type' => 'article',
    'schema' => [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareSourceCode',
        'name' => $projetItem['title'] ?? '',
        'description' => $projetItem['short_description'] ?? $projetItem['description'] ?? '',
        'author' => [
            '@type' => 'Person',
            'name' => 'Gaston Krabansky',
            'url' => 'https://gastonkrabansky.fr',
        ],
        'codeRepository' => $projetItem['github_url'] ?? $projetItem['repo'] ?? 'https://github.com/SniperTVmc/',
    ],
];
?>
<nav class="breadcrumb" aria-label="Fil d'Ariane">
    <a href="/">Accueil</a> /
    <a href="/projets">Projets</a> /
    <span class="current"><?= htmlspecialchars($projetItem['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
</nav>

<main class="projet-detail-container">
    <?= renderProjetDetailHtml($projetItem); ?>
</main>
