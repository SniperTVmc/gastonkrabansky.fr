<?php

require_once APP_ROOT . '/layouts/admin/analytics-ui.php';

$page_styles = ['/assets/css/admin-easter.css', '/assets/css/admin-analytics.css'];
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$ready = false;
$error = '';
$f = analyticsParseFilters($_GET);

try {
    $ready = analyticsSchemaReady();
} catch (Throwable $exception) {
    error_log('Easter stats failed: ' . $exception->getMessage());
    $error = 'Impossible de lire les statistiques des easter eggs.';
}

$masterOn = easterEnabled();
$howInfo = 'Les découvertes sont des événements anonymes rattachés à une session. Le papillon de défilement est déduit d’une lecture de l’accueil jusqu’en bas.';
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper an-page">
        <div class="admin-page-heading admin-realisation-heading">
     <div>
         <span class="admin-eyebrow">Easter egg</span>
         <h1>Statistiques <?= analyticsUiInfo($e($howInfo)) ?></h1>
         <p>Qui trouve les secrets du site, par quel chemin, et jusqu’où va la lecture du journal.</p>
     </div>
            <div class="an-toolbar-actions">
  <span class="admin-status-pill admin-easter-status <?= $masterOn ? 'is-read' : 'is-off' ?>">
      <i class="fas <?= $masterOn ? 'fa-circle-check' : 'fa-circle-xmark' ?>" aria-hidden="true"></i> <?= $masterOn ? 'Actif' : 'Désactivé' ?>
         </span>
  <a class="btn btn-outline sm" href="/admin/easter-egg"><i class="fas fa-sliders" aria-hidden="true"></i> Réglages</a>
         <?php if ($ready): ?>
      <a class="btn btn-outline sm" href="/admin/analytics/export?dataset=easter&amp;<?= $e(analyticsFilterQuery($f)) ?>"><i class="fas fa-file-csv" aria-hidden="true"></i> CSV</a>
      <?= analyticsUiRefreshButton() ?>
  <?php endif; ?>
     </div>
        </div>

 <?= analyticsUiRefreshNotice() ?>
 <?php if ($error): ?><div class="admin-notice admin-notice-warning" role="alert"><?= $e($error) ?></div><?php endif; ?>

        <?php if (!$ready): ?>
     <?= $error === '' ? analyticsUiNotInstalled() : '' ?>
        <?php else: ?>
     <div class="an-toolbar">
         <?= analyticsUiRangeBar($f, '/admin/easter-egg/stats') ?>
         <a class="btn btn-outline sm" href="/admin/easter-egg/stats?<?= $e(analyticsFilterQuery($f, ['compare' => $f['compare'] ? '0' : null])) ?>">
      <i class="fas <?= $f['compare'] ? 'fa-toggle-on' : 'fa-toggle-off' ?>" aria-hidden="true"></i> Comparer à la période précédente
         </a>
     </div>
     <p class="an-period-note">
         Période : <strong><?= $e(analyticsUiPeriodLabel($f)) ?></strong>
  <?php if ($f['compare']): ?> · comparée à <strong><?= $e(analyticsUiPrevLabel($f)) ?></strong><?php endif; ?>
            </p>

     <div class="an-lazy" data-lazy="/admin/analytics/part/easter-body?<?= $e(analyticsFilterQuery($f)) ?>"><?= analyticsUiSkeleton('top') ?></div>
     <noscript><div class="admin-notice admin-notice-warning">JavaScript est nécessaire pour afficher les statistiques.</div></noscript>
 <?php endif; ?>
    </main>
</div>

<script src="/assets/js/admin-analytics.js?v=<?= @filemtime(__DIR__ . '/../../../assets/js/admin-analytics.js') ?: 1 ?>" defer></script>
