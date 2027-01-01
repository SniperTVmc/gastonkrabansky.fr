<?php

require_once APP_ROOT . '/layouts/admin/analytics-ui.php';

$page_styles = ['/assets/css/admin-analytics.css'];
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

if (!analyticsSchemaReady()) {
    echo '<div class="admin-main-content"><main class="admin-content-wrapper an-page">' . analyticsUiNotInstalled() . '</main></div>';
    return;
}

$id = (int) ($routeParams['id'] ?? 0);
$campaign = campaignLoad($id);
if ($campaign === null) {
    $page_not_found = true;
    return;
}

$f = analyticsParseFilters($_GET);
$tracked = campaignTrackedUrl($campaign);
$live = campaignIsLive($campaign);
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper an-page">
        <div class="admin-page-heading admin-realisation-heading">
     <div>
         <a href="/admin/analytics/campaigns" class="admin-back-link"><i class="fas fa-arrow-left" aria-hidden="true"></i> Toutes les campagnes</a>
  <span class="admin-eyebrow">Campagne · <?= $e($campaign['utm_source']) ?> / <?= $e($campaign['utm_medium']) ?></span>
         <h1><?= $e($campaign['name']) ?> <?= analyticsUiStatusPill($campaign) ?></h1>
  <p>Destination : <code><?= $e($campaign['target_url']) ?></code>
      <?php if ($campaign['starts_on'] || $campaign['ends_on']): ?>
          · <?= $campaign['starts_on'] ? $e(date('d/m/Y', strtotime($campaign['starts_on']))) : '…' ?> → <?= $campaign['ends_on'] ? $e(date('d/m/Y', strtotime($campaign['ends_on']))) : '…' ?>
      <?php endif; ?></p>
     </div>
     <div class="an-toolbar-actions">
         <?= analyticsUiRefreshButton() ?>
         <a class="btn btn-outline sm" href="/admin/analytics/export?dataset=campaigns&amp;<?= $e(analyticsFilterQuery($f)) ?>"><i class="fas fa-file-csv" aria-hidden="true"></i> CSV</a>
         <a class="btn btn-outline sm" href="/admin/analytics/campaigns/new?duplicate=<?= $id ?>" title="Créer une nouvelle campagne à partir de celle-ci"><i class="fas fa-clone" aria-hidden="true"></i> Dupliquer</a>
  <a class="btn btn-fill sm" href="/admin/analytics/campaigns/<?= $id ?>/edit"><i class="fas fa-pen" aria-hidden="true"></i> Modifier</a>
     </div>
        </div>

 <?php if (isset($_GET['saved'])): ?><div class="admin-notice admin-notice-success" role="status">La campagne a été enregistrée.</div><?php endif; ?>
 <?= analyticsUiRefreshNotice() ?>
        <?php if (!$live): ?>
     <div class="admin-notice admin-notice-warning" role="status">
  Cette campagne n’est pas diffusée (statut ou dates) : son lien court renvoie les visiteurs vers l’accueil et ne compte plus de clic.
     </div>
        <?php endif; ?>

 <div class="an-toolbar"><?= analyticsUiRangeBar($f, '/admin/analytics/campaigns/' . $id) ?>
  <a class="btn btn-outline sm" href="/admin/analytics/campaigns/<?= $id ?>?<?= $e(analyticsFilterQuery($f, ['compare' => $f['compare'] ? '0' : null])) ?>"><i class="fas fa-code-compare" aria-hidden="true"></i> <?= $f['compare'] ? 'Masquer la comparaison' : 'Comparer à la période précédente' ?></a>
  </div>
        <p class="an-period-note">
     Période : <strong><?= $e(analyticsUiPeriodLabel($f)) ?></strong>
     <?php if ($f['compare']): ?> · comparée à <strong><?= $e(analyticsUiPrevLabel($f)) ?></strong><?php endif; ?>
        </p>

 <div class="an-lazy" data-lazy="/admin/analytics/part/campaign-body?id=<?= $id ?>&amp;<?= $e(analyticsFilterQuery($f)) ?>"><?= analyticsUiSkeleton('top') ?></div>
        <noscript><div class="admin-notice admin-notice-warning">JavaScript est nécessaire pour afficher les statistiques.</div></noscript>
    </main>
</div>

<script src="/assets/js/admin-analytics.js?v=<?= @filemtime(__DIR__ . '/../../../../assets/js/admin-analytics.js') ?: 1 ?>" defer></script>
