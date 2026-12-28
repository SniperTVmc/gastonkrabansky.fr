<?php

$id = $routeParams['id'] ?? ($_GET['id'] ?? '');
$type = $routeParams['type'] ?? ($_GET['type'] ?? null);
if (
    !is_string($id)
    || !preg_match('/^[a-z0-9][a-z0-9-]*$/', $id)
    || !in_array($type, ['scolaire', 'professionnel'], true)
) {
    $page_not_found = true;
    return;
}

$item = getParcoursItemById($id, $type);
if (!$item) {
    $page_not_found = true;
    return;
}

$page_seo_custom = [
    'title' => ($item['title'] ?? 'Expérience') . ' — Gaston Krabansky',
    'description' => $item['short_description'] ?? $item['description'] ?? 'Découvrez les détails de l’expérience ' . ($item['title'] ?? ''),
    'canonical' => 'https://gastonkrabansky.fr/experiences/' . rawurlencode($type) . '/' . rawurlencode($id),
    'og_image' => $item['image'] ?? '/assets/images/profile/photo.webp',
    'og_type' => 'article',
    'schema' => [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => $item['title'] ?? '',
        'description' => $item['short_description'] ?? $item['description'] ?? '',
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
    <a href="/experiences">Expériences</a> /
    <span class="current"><?= htmlspecialchars($item['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
</nav>

<main class="experience-detail-container">
    <?= renderParcoursDetailHtml($item); ?>
</main>
