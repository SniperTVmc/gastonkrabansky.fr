<?php

require_once APP_ROOT . '/layouts/admin/analytics-ui.php';

$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$contactStats = adminContactMessageStats();
$recentMessages = adminLoadRecentContactMessages(5);
$typeLabels = [
    'project' => 'Projet',
    'professional' => 'Opportunité professionnelle',
    'question' => 'Question ou suggestion',
    'other' => 'Autre',
];

$collections = [
    ['label' => 'Réalisations', 'single' => 'Réalisation', 'group' => 'BTS SIO', 'icon' => 'fa-briefcase', 'url' => '/admin/realisations', 'items' => adminLoadRealisations()],
    ['label' => 'Veilles', 'single' => 'Veille', 'group' => 'BTS SIO', 'icon' => 'fa-lightbulb', 'url' => '/admin/veilles', 'items' => adminLoadVeilles()],
    ['label' => 'Projets', 'single' => 'Projet', 'group' => 'Portfolio', 'icon' => 'fa-diagram-project', 'url' => '/admin/projets', 'items' => adminLoadProjets()],
    ['label' => 'Expériences', 'single' => 'Expérience', 'group' => 'Portfolio', 'icon' => 'fa-route', 'url' => '/admin/experiences', 'items' => adminLoadExperiences()],
];

$recentChanges = [];
foreach ($collections as $collection) {
    foreach ($collection['items'] as $item) {
        $timestamp = strtotime((string) ($item['updated_at'] ?? ''));
        if ($timestamp === false) {
     continue;
 }
        $id = (string) ($item['id'] ?? '');
 $title = trim(strip_tags((string) ($item['title'] ?? '')));
 $recentChanges[] = [
            'timestamp' => $timestamp,
     'title' => $title !== '' ? $title : $id,
     'single' => $collection['single'],
     'icon' => $collection['icon'],
     'url' => $collection['url'] . '/' . rawurlencode($id),
     'updated_at' => (string) $item['updated_at'],
 ];
    }
}
usort($recentChanges, static fn(array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']);
$recentChanges = array_slice($recentChanges, 0, 4);

$audience = null;
$audienceError = false;
$f = analyticsParseFilters(['range' => '7d']);

try {
    if (analyticsSchemaReady()) {
 analyticsAutoMaintenance();
        $audience = analyticsCacheRemember(
     sha1('home-dashboard|' . $f['from'] . '|' . $f['to']),
     300,
     static function () use ($f): array {
         $totals = analyticsCampaignTotals($f['from'], $f['to']);
  $liveCampaigns = [];
         foreach (campaignLoadAll() as $campaign) {
      if (campaignIsLive($campaign)) {
          $liveCampaigns[] = [
'name' => (string) $campaign['name'],
       'clicks' => (int) ($totals[(int) $campaign['id']]['clicks'] ?? 0),
       'sessions' => (int) ($totals[(int) $campaign['id']]['sessions'] ?? 0),
   ];
      }
  }
         return [
      'kpis' => analyticsKpis($f, $f['from'], $f['to']),
      'prev' => analyticsKpis($f, $f['prev_from'], $f['prev_to']),
      'series' => analyticsSeries($f, $f['from'], $f['to']),
      'pages' => analyticsTopPages($f, $f['from'], $f['to'], 4),
      'sources' => analyticsTopSources($f, $f['from'], $f['to'], 4),
      'campaigns' => array_slice($liveCampaigns, 0, 3),
  ];
     }
        );
    }
} catch (Throwable $exception) {
    error_log('Admin dashboard analytics failed: ' . $exception->getMessage());
    $audienceError = true;
    $audience = null;
}

$frDays = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
$frDaysLong = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$frMonths = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

$now = time();
$greeting = (int) date('G', $now) >= 18 || (int) date('G', $now) < 5 ? 'Bonsoir' : 'Bonjour';
$todayLabel = ucfirst($frDaysLong[(int) date('w', $now)]) . ' ' . date('j', $now) . ' ' . $frMonths[(int) date('n', $now)] . ' ' . date('Y', $now);

$deltaBadge = static function ($current, $previous): string {
    $delta = analyticsDelta($current, $previous);
    if ($delta === null) {
 return (int) $current > 0
     ? '<span class="dash-delta is-new">nouveau</span>'
     : '<span class="dash-delta is-flat">—</span>';
    }
    $rounded = (int) round($delta);
    if ($rounded === 0) {
        return '<span class="dash-delta is-flat" title="Stable par rapport aux 7 jours précédents">= 0 %</span>';
    }
    $class = $rounded > 0 ? 'is-up' : 'is-down';
    $icon = $rounded > 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down';
    return '<span class="dash-delta ' . $class . '" title="Par rapport aux 7 jours précédents"><i class="fas ' . $icon . '" aria-hidden="true"></i> '
        . ($rounded > 0 ? '+' : '') . $rounded . ' %</span>';
};

$sourceLabel = static function (string $source): string {
    return match ($source) {
        'direct', '' => 'Accès direct',
 default => $source,
    };
};

if ($contactStats['unread'] > 0) {
    $summary = $contactStats['unread'] . ' message' . ($contactStats['unread'] > 1 ? 's' : '') . ' non lu' . ($contactStats['unread'] > 1 ? 's' : '') . ' vous attend' . ($contactStats['unread'] > 1 ? 'ent' : '');
} else {
    $summary = 'Tout est à jour, aucun message en attente';
}
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper admin-dashboard dash">

        <!-- En-tête -->
        <header class="dash-hero admin-card">
     <div class="dash-hero-copy">
         <span class="admin-eyebrow"><?= $e($todayLabel) ?></span>
         <h1><?= $greeting ?>, <?= $e($_SESSION['admin_user'] ?? 'administrateur') ?> <span class="dash-wave" aria-hidden="true">👋</span></h1>
  <p class="dash-hero-summary<?= $contactStats['unread'] > 0 ? ' is-alert' : '' ?>">
      <i class="fas <?= $contactStats['unread'] > 0 ? 'fa-bell' : 'fa-circle-check' ?>" aria-hidden="true"></i>
      <?= $e($summary) ?>
  </p>
            </div>
     <div class="dash-hero-actions">
  <a class="btn btn-outline sm" href="/" target="_blank" rel="noopener noreferrer"><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i> Voir le site</a>
  <a class="btn btn-fill sm" href="/admin/messages<?= $contactStats['unread'] > 0 ? '?filter=unread' : '' ?>"><i class="fas fa-inbox" aria-hidden="true"></i> Boîte de réception</a>
     </div>
        </header>

        <!-- Audience -->
        <section class="admin-card dash-audience" aria-labelledby="dash-audience-title">
     <div class="admin-section-heading">
         <div>
      <span class="admin-eyebrow">Audience · 7 derniers jours</span>
      <h2 id="dash-audience-title">Fréquentation du site</h2>
         </div>
         <div class="dash-heading-tools">
      <?php if ($audience !== null): ?><?= analyticsUiRefreshButton('', 'btn btn-outline sm dash-icon-btn') ?><?php endif; ?>
      <a href="/admin/analytics?range=7d">Statistiques détaillées <i class="fas fa-arrow-right"></i></a>
  </div>
     </div>
     <?= analyticsUiRefreshNotice() ?>

     <?php if ($audience === null): ?>
         <div class="admin-empty-state dash-audience-empty">
      <i class="fas fa-chart-area" aria-hidden="true"></i>
      <?php if ($audienceError): ?>
          <p>Impossible de lire les statistiques pour le moment.</p>
      <?php else: ?>
          <p>La mesure d’audience n’est pas encore installée.</p>
   <a class="btn btn-outline sm" href="/admin/analytics/settings">Configurer la mesure</a>
      <?php endif; ?>
  </div>
     <?php else: ?>
         <?php
      $k = $audience['kpis'];
      $p = $audience['prev'];
      $kpiTiles = [
          ['Visiteurs', 'fa-users', $k['visitors'], $p['visitors'],
       $k['returning'] > 0 ? 'dont ' . analyticsFormatNumber($k['returning']) . ' déjà venu' . ($k['returning'] > 1 ? 's' : '') : analyticsFormatNumber($k['sessions']) . ' visite' . ($k['sessions'] > 1 ? 's' : '')],
          ['Pages vues', 'fa-eye', $k['pageviews'], $p['pageviews'],
       number_format($k['pages_per_session'], 1, ',', ' ') . ' page' . ($k['pages_per_session'] >= 2 ? 's' : '') . ' par visite'],
          ['CV téléchargés', 'fa-file-arrow-down', $k['cv_downloads'], $p['cv_downloads'],
       'temps moyen ' . analyticsFormatDuration((float) $k['avg_duration'])],
   ['Contacts envoyés', 'fa-paper-plane', $k['contact_sent'], $p['contact_sent'],
       analyticsFormatNumber($k['contact_started']) . ' formulaire' . ($k['contact_started'] > 1 ? 's' : '') . ' commencé' . ($k['contact_started'] > 1 ? 's' : '')],
      ];
  ?>
         <div class="dash-kpis">
      <?php foreach ($kpiTiles as [$label, $icon, $value, $previous, $detail]): ?>
   <div class="dash-kpi">
       <span class="dash-kpi-label"><i class="fas <?= $e($icon) ?>" aria-hidden="true"></i> <?= $e($label) ?></span>
       <span class="dash-kpi-value">
           <strong><?= $e(analyticsFormatNumber($value)) ?></strong>
           <?= $deltaBadge($value, $previous) ?>
       </span>
       <span class="dash-kpi-detail"><?= $e($detail) ?></span>
          </div>
      <?php endforeach; ?>
  </div>

         <div class="dash-audience-grid">
      <?php
   $series = $audience['series'];
   $maxVisitors = max(1, ...$series['visitors']);
      ?>
      <div class="dash-panel">
          <h3>Visiteurs par jour</h3>
   <div class="dash-bars" role="img" aria-label="Visiteurs par jour sur les 7 derniers jours">
       <?php foreach ($series['labels'] as $i => $day): ?>
    <?php
        $ts = strtotime($day);
        $value = (int) $series['visitors'][$i];
        $height = $value > 0 ? max(6, $value / $maxVisitors * 100) : 0;
        $isToday = $day === date('Y-m-d');
    ?>
    <div class="dash-bar<?= $isToday ? ' is-today' : '' ?>" title="<?= $e($frDays[(int) date('w', $ts)] . ' ' . date('j', $ts) . ' : ' . $value . ' visiteur' . ($value > 1 ? 's' : '')) ?>">
 <span class="dash-bar-value"><?= $value ?></span>
        <span class="dash-bar-track"><span class="dash-bar-fill" style="height: <?= round($height, 1) ?>%"></span></span>
 <span class="dash-bar-label"><?= $e($isToday ? 'auj.' : $frDays[(int) date('w', $ts)]) ?></span>
    </div>
       <?php endforeach; ?>
          </div>
      </div>

      <div class="dash-panel">
   <h3>Pages les plus vues</h3>
   <?php if (!$audience['pages']): ?>
       <p class="dash-muted">Aucune page vue sur la période.</p>
   <?php else: ?>
       <?php $maxPage = max(1, (int) $audience['pages'][0]['pageviews']); ?>
       <ol class="dash-ranking">
    <?php foreach ($audience['pages'] as $page): ?>
        <li>
     <span class="dash-ranking-row">
         <span class="dash-ranking-name" title="<?= $e($page['path']) ?>"><?= $e($page['path']) ?></span>
         <strong><?= $e(analyticsFormatNumber($page['pageviews'])) ?></strong>
     </span>
     <span class="dash-ranking-bar"><span style="width: <?= round((int) $page['pageviews'] / $maxPage * 100, 1) ?>%"></span></span>
        </li>
           <?php endforeach; ?>
</ol>
   <?php endif; ?>
      </div>

      <div class="dash-panel">
   <h3>D’où viennent les visiteurs</h3>
   <?php if (!$audience['sources']): ?>
       <p class="dash-muted">Aucune visite sur la période.</p>
          <?php else: ?>
       <?php $maxSource = max(1, (int) $audience['sources'][0]['sessions']); ?>
       <ol class="dash-ranking">
    <?php foreach ($audience['sources'] as $source): ?>
        <li>
     <span class="dash-ranking-row">
         <span class="dash-ranking-name"><?= $e($sourceLabel((string) $source['source'])) ?></span>
         <strong><?= $e(analyticsFormatNumber($source['sessions'])) ?></strong>
     </span>
     <span class="dash-ranking-bar"><span style="width: <?= round((int) $source['sessions'] / $maxSource * 100, 1) ?>%"></span></span>
        </li>
    <?php endforeach; ?>
       </ol>
   <?php endif; ?>
      </div>
         </div>
     <?php endif; ?>
 </section>

        <div class="admin-dashboard-columns">

     <!-- Messages -->
     <section class="admin-card admin-recent-card">
  <div class="admin-section-heading">
      <div>
          <span class="admin-eyebrow">Boîte de réception · <?= (int) $contactStats['total'] ?> reçu<?= $contactStats['total'] > 1 ? 's' : '' ?></span>
          <h2>
       Derniers messages
       <?php if ($contactStats['unread'] > 0): ?>
    <span class="dash-count-badge"><?= (int) $contactStats['unread'] ?> non lu<?= $contactStats['unread'] > 1 ? 's' : '' ?></span>
       <?php endif; ?>
          </h2>
      </div>
      <a href="/admin/messages">Tous les messages <i class="fas fa-arrow-right"></i></a>
         </div>

  <?php if (!$recentMessages): ?>
      <div class="admin-empty-state">
   <i class="far fa-envelope-open" aria-hidden="true"></i>
   <h2>Votre boîte est vide</h2>
          <p>Les nouveaux messages du formulaire apparaîtront ici.</p>
      </div>
         <?php else: ?>
      <div class="admin-recent-list">
   <?php foreach ($recentMessages as $message): ?>
       <?php $isUnread = $message['read_at'] === null; ?>
       <a class="admin-recent-message <?= $isUnread ? 'is-unread' : '' ?>" href="/admin/messages/<?= (int) $message['id'] ?>">
    <span class="admin-recent-message-icon"><i class="<?= $isUnread ? 'fas fa-envelope' : 'far fa-envelope-open' ?>" aria-hidden="true"></i></span>
    <span class="admin-recent-message-content">
        <span class="admin-recent-message-title">
     <strong><?= $e($message['subject'] ?: 'Demande de contact') ?></strong>
     <span class="admin-status-pill <?= $isUnread ? 'is-unread' : 'is-read' ?>">
  <i class="<?= $isUnread ? 'fas fa-envelope' : 'fas fa-check-circle' ?>" aria-hidden="true"></i>
         <?= $isUnread ? 'Non lu' : 'Lu' ?>
     </span>
 </span>
        <span class="admin-recent-message-meta">
     <?= $e($message['name']) ?>
     <span aria-hidden="true">·</span>
     <?= $e($typeLabels[$message['message_type']] ?? $message['message_type']) ?>
     <span aria-hidden="true">·</span>
     <?= $e(contactFormatDate((string) $message['created_at'])) ?>
        </span>
    </span>
    <i class="fas fa-chevron-right admin-recent-message-arrow" aria-hidden="true"></i>
       </a>
   <?php endforeach; ?>
      </div>
         <?php endif; ?>
     </section>

     <div class="admin-dashboard-side">

  <!-- Contenus -->
  <section class="admin-card admin-recent-card">
      <div class="admin-section-heading">
   <div>
       <span class="admin-eyebrow">Contenus</span>
<h2>Votre site en chiffres</h2>
          </div>
      </div>
      <div class="dash-content-grid">
   <?php foreach ($collections as $collection): ?>
       <div class="dash-content-tile">
           <a class="dash-content-main" href="<?= $e($collection['url']) ?>">
        <span class="dash-content-icon"><i class="fas <?= $e($collection['icon']) ?>" aria-hidden="true"></i></span>
 <span>
            <strong><?= count($collection['items']) ?></strong>
     <small><?= $e($collection['label']) ?></small>
 </span>
    </a>
    <a class="dash-content-add" href="<?= $e($collection['url']) ?>/new" title="Ajouter : <?= $e($collection['single']) ?>" aria-label="Ajouter : <?= $e($collection['single']) ?>"><i class="fas fa-plus" aria-hidden="true"></i></a>
       </div>
   <?php endforeach; ?>
      </div>
         </section>

  <!-- Dernières modifications -->
  <section class="admin-card admin-recent-card">
      <div class="admin-section-heading">
   <div>
       <span class="admin-eyebrow">Activité</span>
       <h2>Dernières modifications</h2>
   </div>
      </div>
      <?php if (!$recentChanges): ?>
   <p class="dash-muted">Les fiches modifiées récemment apparaîtront ici.</p>
      <?php else: ?>
          <ul class="dash-timeline">
       <?php foreach ($recentChanges as $change): ?>
    <li>
        <a href="<?= $e($change['url']) ?>">
            <span class="dash-timeline-icon"><i class="fas <?= $e($change['icon']) ?>" aria-hidden="true"></i></span>
     <span class="dash-timeline-copy">
  <strong><?= $e($change['title']) ?></strong>
  <small><?= $e($change['single']) ?> · <?= $e(adminFormatUpdatedAt($change['updated_at'])) ?></small>
     </span>
        </a>
    </li>
       <?php endforeach; ?>
          </ul>
      <?php endif; ?>
         </section>

         <!-- Campagnes actives (seulement s'il y en a) -->
         <?php if (!empty($audience['campaigns'])): ?>
      <section class="admin-card admin-recent-card">
          <div class="admin-section-heading">
       <div>
           <span class="admin-eyebrow">Campagnes · 7 jours</span>
    <h2>En cours</h2>
       </div>
       <a href="/admin/analytics/campaigns">Voir <i class="fas fa-arrow-right"></i></a>
   </div>
          <ul class="dash-campaigns">
       <?php foreach ($audience['campaigns'] as $campaign): ?>
           <li>
        <span class="dash-live-dot" aria-hidden="true"></span>
        <span class="dash-campaign-name"><?= $e($campaign['name']) ?></span>
 <span class="dash-campaign-stats">
     <span title="Clics sur le lien"><i class="fas fa-arrow-pointer" aria-hidden="true"></i> <?= $e(analyticsFormatNumber($campaign['clicks'])) ?></span>
     <span title="Visites"><i class="fas fa-users" aria-hidden="true"></i> <?= $e(analyticsFormatNumber($campaign['sessions'])) ?></span>
        </span>
    </li>
       <?php endforeach; ?>
          </ul>
      </section>
         <?php endif; ?>
     </div>
 </div>
    </main>
</div>
