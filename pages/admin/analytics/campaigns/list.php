<?php

require_once APP_ROOT . '/layouts/admin/analytics-ui.php';

$page_styles = ['/assets/css/admin-analytics.css'];
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$ready = analyticsSchemaReady();
$error = '';
$campaigns = [];
$totals = [];
$f = analyticsParseFilters(['range' => '30d']);

if ($ready && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La session a expiré. Rechargez la page et recommencez.';
    } else {
        try {
     campaignDelete((int) ($_POST['id'] ?? 0));
     header('Location: /admin/analytics/campaigns?deleted=1');
     exit;
        } catch (Throwable $exception) {
     error_log('Campaign delete failed: ' . $exception->getMessage());
     $error = 'Impossible de supprimer cette campagne.';
 }
    }
}

if ($ready) {
    try {
 analyticsAutoMaintenance();
        $campaigns = campaignLoadAll();
 $totals = analyticsCampaignTotals($f['from'], $f['to']);
    } catch (Throwable $exception) {
 error_log('Campaign list failed: ' . $exception->getMessage());
        $error = 'Impossible de lire les campagnes.';
    }
}
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper an-page">
 <div class="admin-page-heading admin-realisation-heading">
     <div>
  <span class="admin-eyebrow">Statistiques · Campagnes</span>
  <h1>Campagnes</h1>
         <p>Créez des liens suivis (UTM), des liens courts <code>/go/…</code> et des QR codes, puis mesurez leur effet.</p>
     </div>
     <?php if ($ready): ?>
  <div class="an-toolbar-actions">
      <?= analyticsUiRefreshButton() ?>
      <a class="btn btn-fill" href="/admin/analytics/campaigns/new"><i class="fas fa-plus" aria-hidden="true"></i> Nouvelle campagne</a>
  </div>
     <?php endif; ?>
        </div>

 <?php if (isset($_GET['saved'])): ?><div class="admin-notice admin-notice-success" role="status">La campagne a été enregistrée.</div><?php endif; ?>
 <?php if (isset($_GET['deleted'])): ?><div class="admin-notice admin-notice-success" role="status">La campagne a été supprimée.</div><?php endif; ?>
 <?= analyticsUiRefreshNotice() ?>
        <?php if ($error): ?><div class="admin-notice admin-notice-warning" role="alert"><?= $e($error) ?></div><?php endif; ?>

        <?php if (!$ready): ?>
     <?= analyticsUiNotInstalled() ?>
        <?php else: ?>
     <section class="admin-card admin-project-library" aria-label="Campagnes">
  <div class="admin-realisation-list-heading">
      <div>
   <span class="admin-eyebrow">Bibliothèque</span>
   <h2>Vos campagnes</h2>
   <p>Chiffres des 30 derniers jours (<?= $e(analyticsUiPeriodLabel($f)) ?>).</p>
      </div>
      <span class="admin-realisation-count"><i class="fas fa-bullhorn" aria-hidden="true"></i> <?= count($campaigns) ?> campagne<?= count($campaigns) > 1 ? 's' : '' ?></span>
  </div>

  <?php if (!$campaigns): ?>
      <div class="admin-empty-state">
          <i class="fas fa-bullhorn" aria-hidden="true"></i>
   <h3>Aucune campagne pour le moment</h3>
   <p>Exemple : un lien LinkedIn vers votre CV, ou un QR code pour une carte de visite.</p>
   <a class="btn btn-outline sm" href="/admin/analytics/campaigns/new"><i class="fas fa-plus" aria-hidden="true"></i> Créer une campagne</a>
      </div>
  <?php else: ?>
      <?php foreach ($campaigns as $campaign): ?>
   <?php
$t = $totals[(int) $campaign['id']] ?? [];
       $short = campaignShortUrl($campaign);
   ?>
   <article class="an-campaign-row">
       <div class="an-campaign-main">
    <span class="admin-realisation-row-icon"><i class="fas fa-bullhorn" aria-hidden="true"></i></span>
    <div class="an-campaign-copy">
        <div class="an-campaign-title">
     <h3><a href="/admin/analytics/campaigns/<?= (int) $campaign['id'] ?>"><?= $e($campaign['name']) ?></a></h3>
     <code>/go/<?= $e($campaign['slug']) ?></code>
     <?= analyticsUiStatusPill($campaign) ?>
        </div>
        <div class="an-campaign-meta">
     <span><i class="fas fa-location-arrow" aria-hidden="true"></i><?= $e($campaign['target_url']) ?></span>
     <span><i class="fas fa-tag" aria-hidden="true"></i><?= $e($campaign['utm_source']) ?> / <?= $e($campaign['utm_medium']) ?></span>
     <?php if ($campaign['starts_on'] || $campaign['ends_on']): ?>
         <span><i class="far fa-calendar" aria-hidden="true"></i>
      <?= $campaign['starts_on'] ? $e(date('d/m/Y', strtotime($campaign['starts_on']))) : '…' ?> → <?= $campaign['ends_on'] ? $e(date('d/m/Y', strtotime($campaign['ends_on']))) : '…' ?></span>
     <?php endif; ?>
        </div>
    </div>
       </div>
       <div class="an-campaign-stats" aria-label="Résultats sur 30 jours">
    <span class="an-mini-stat"><strong><?= (int) ($t['clicks'] ?? 0) ?></strong><span>Clics</span></span>
    <span class="an-mini-stat"><strong><?= (int) ($t['sessions'] ?? 0) ?></strong><span>Sessions</span></span>
    <span class="an-mini-stat"><strong><?= (int) ($t['cv'] ?? 0) ?></strong><span>CV</span></span>
    <span class="an-mini-stat"><strong><?= (int) ($t['sent'] ?? 0) ?></strong><span>Messages</span></span>
       </div>
       <div class="admin-row-actions">
    <button type="button" class="btn btn-outline sm" data-copy="<?= $e($short) ?>"><i class="fas fa-link" aria-hidden="true"></i> Copier</button>
    <a class="btn btn-outline sm" href="/admin/analytics/campaigns/<?= (int) $campaign['id'] ?>"><i class="fas fa-chart-line" aria-hidden="true"></i> Résultats</a>
    <a class="btn btn-outline sm" href="/admin/analytics/campaigns/<?= (int) $campaign['id'] ?>/edit"><i class="fas fa-pen" aria-hidden="true"></i> Modifier</a>
    <a class="btn btn-outline sm" href="/admin/analytics/campaigns/new?duplicate=<?= (int) $campaign['id'] ?>" title="Créer une nouvelle campagne à partir de celle-ci"><i class="fas fa-clone" aria-hidden="true"></i> Dupliquer</a>
    <form method="post" class="admin-delete-form" data-confirm="Supprimer définitivement cette campagne et ses clics enregistrés ? Les sessions déjà mesurées restent comptées, sans campagne.">
        <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>">
        <input type="hidden" name="id" value="<?= (int) $campaign['id'] ?>">
        <button class="btn btn-danger sm" type="submit"><i class="fas fa-trash" aria-hidden="true"></i> Supprimer</button>
    </form>
       </div>
          </article>
      <?php endforeach; ?>
  <?php endif; ?>
     </section>
        <?php endif; ?>
    </main>
</div>

<script src="/assets/js/admin-analytics.js?v=<?= @filemtime(__DIR__ . '/../../../../assets/js/admin-analytics.js') ?: 1 ?>" defer></script>
