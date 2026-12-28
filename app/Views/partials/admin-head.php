<?php
    $assetVersion = static function (string $path) use ($projectRoot): string {
        $file = $projectRoot . '/' . $path;
        return is_file($file) ? '?v=' . filemtime($file) : '';
    };
?>
<head>

    <!-- Métadonnées -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Administration — Gaston Krabansky</title>

    <!-- Feuilles de style -->
    <link rel="stylesheet" href="/assets/css/style.css<?= $assetVersion('assets/css/style.css') ?>">
    <link rel="stylesheet" href="/assets/css/components.css<?= $assetVersion('assets/css/components.css') ?>">
    <link rel="stylesheet" href="/assets/css/responsive.css<?= $assetVersion('assets/css/responsive.css') ?>">
    <link rel="stylesheet" href="/assets/css/admin.css<?= $assetVersion('assets/css/admin.css') ?>">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Scripts -->
    <?php if ($statsSection !== null): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
    <?php endif; ?>
    <script src="/assets/js/navigation.js<?= $assetVersion('assets/js/navigation.js') ?>" defer></script>
    <script src="/assets/js/components.js<?= $assetVersion('assets/js/components.js') ?>" defer></script>
    <script src="/assets/js/admin.js<?= $assetVersion('assets/js/admin.js') ?>" defer></script>
</head>
