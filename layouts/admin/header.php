<?php
$asset_version = static function (string $path): string {
    $file = APP_ROOT . '/' . ltrim($path, '/');
    return is_file($file) ? '?v=' . filemtime($file) : '';
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>

    <!-- Base metadata -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Administration — Gaston Krabansky</title>

    <link rel="icon" type="image/png" href="/assets/images/favicon/favicon-96x96.png" sizes="96x96">
    <link rel="shortcut icon" href="/assets/images/favicon/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/images/favicon/apple-touch-icon.png">
    <link rel="manifest" href="/assets/images/favicon/site.webmanifest">

    <!-- Stylesheets -->
    <link rel="stylesheet" href="/assets/css/fonts.css<?= $asset_version('assets/css/fonts.css') ?>">
    <link rel="stylesheet" href="/assets/css/style.css<?= $asset_version('assets/css/style.css') ?>">
    <link rel="stylesheet" href="/assets/css/fontawesome.min.css<?= $asset_version('assets/css/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="/assets/css/components.css<?= $asset_version('assets/css/components.css') ?>">
    <link rel="stylesheet" href="/assets/css/responsive.css<?= $asset_version('assets/css/responsive.css') ?>">
    <link rel="stylesheet" href="/assets/css/admin.css<?= $asset_version('assets/css/admin.css') ?>">
    <?php foreach (($page_styles ?? []) as $page_style): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($page_style, ENT_QUOTES, 'UTF-8') ?><?= $asset_version($page_style) ?>">
    <?php endforeach; ?>

    <!-- Scripts -->
    <script src="/assets/js/navigation.js<?= $asset_version('/assets/js/navigation.js') ?>" defer></script>
    <script src="/assets/js/notifications.js<?= $asset_version('/assets/js/notifications.js') ?>" defer></script>
    <script src="/assets/js/components.js<?= $asset_version('assets/js/components.js') ?>" defer></script>
    <script src="/assets/js/admin-dialog.js<?= $asset_version('assets/js/admin-dialog.js') ?>" defer></script>
    <script src="/assets/js/admin-section-editor.js<?= $asset_version('assets/js/admin-section-editor.js') ?>" defer></script>
    <script src="/assets/js/admin-form-changes.js<?= $asset_version('assets/js/admin-form-changes.js') ?>" defer></script>
    <script src="/assets/js/admin.js<?= $asset_version('/assets/js/admin.js') ?>" defer></script>
</head>
<body data-page="<?= htmlspecialchars((string) ($bodyPage ?? 'admin'), ENT_QUOTES, 'UTF-8') ?>">
