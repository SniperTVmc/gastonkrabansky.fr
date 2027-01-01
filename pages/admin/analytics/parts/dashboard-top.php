<?php

analyticsAutoMaintenance();

$k = analyticsKpis($f, $f['from'], $f['to']);
$p = $f['compare'] ? analyticsKpis($f, $f['prev_from'], $f['prev_to']) : null;
$chart = [
    'series' => analyticsSeries($f, $f['from'], $f['to']),
    'prev_series' => $f['compare'] ? analyticsSeries($f, $f['prev_from'], $f['prev_to']) : null,
];
$funnel = analyticsFunnel($f, $f['from'], $f['to'], 'recruiter');
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
?>
<?= analyticsUiSection('fa-gauge-high', 'Vue d’ensemble', 'Les chiffres clés de la période et leur évolution.') ?>
    <div class="admin-overview-stats an-kpis" role="group" aria-label="Indicateurs clés">
 <?= analyticsUiKpi('fa-users', 'Sessions', analyticsFormatNumber($k['sessions']), analyticsUiDelta($k['sessions'], $p['sessions'] ?? null)) ?>
        <?= analyticsUiKpi('fa-user-clock', 'Visiteurs', analyticsFormatNumber($k['visitors']), analyticsUiDelta($k['visitors'], $p['visitors'] ?? null), $k['returning'] > 0 ? 'dont ' . $k['returning'] . ' récurrent' . ($k['returning'] > 1 ? 's' : '') : '') ?>
        <?= analyticsUiKpi('fa-file-lines', 'Pages vues', analyticsFormatNumber($k['pageviews']), analyticsUiDelta($k['pageviews'], $p['pageviews'] ?? null), number_format($k['pages_per_session'], 1, ',', ' ') . ' / session') ?>
 <?= analyticsUiKpi('fa-stopwatch', 'Durée moyenne', analyticsFormatDuration($k['avg_duration']), analyticsUiDelta($k['avg_duration'], $p['avg_duration'] ?? null), 'par session') ?>
        <?= analyticsUiKpi('fa-door-open', 'Taux de rebond', analyticsFormatPercent($k['bounce_rate']), analyticsUiDelta($k['bounce_rate'], $p['bounce_rate'] ?? null, true)) ?>
        <?= analyticsUiKpi('fa-download', 'CV téléchargé', analyticsFormatNumber($k['cv_downloads']), analyticsUiDelta($k['cv_downloads'], $p['cv_downloads'] ?? null), 'sessions') ?>
 <?= analyticsUiKpi('fa-paper-plane', 'Messages envoyés', analyticsFormatNumber($k['contact_sent']), analyticsUiDelta($k['contact_sent'], $p['contact_sent'] ?? null), $k['contact_started'] . ' commencés') ?>
        <?= analyticsUiKpi('fa-arrow-up-right-from-square', 'Liens sortants', analyticsFormatNumber($k['outbound']), analyticsUiDelta($k['outbound'], $p['outbound'] ?? null), $k['not_found'] > 0 ? $k['not_found'] . ' erreur(s) 404' : '') ?>
    </div>

    <div class="an-grid is-wide">
        <section class="admin-card an-card" aria-label="Évolution du trafic">
     <div class="an-card-head">
         <div><span class="admin-eyebrow">Trafic</span><h3>Évolution</h3></div>
         <div class="admin-message-tabs" role="group" aria-label="Indicateur affiché">
      <a href="#" class="active" data-metric="sessions">Sessions</a>
      <a href="#" data-metric="visitors">Visiteurs</a>
      <a href="#" data-metric="pageviews">Pages vues</a>
  </div>
     </div>
     <div class="an-chart" data-chart="timeseries"></div>
     <ul class="an-legend" data-chart-legend></ul>
 </section>
 <section class="admin-card an-card">
     <div class="an-card-head">
  <div><span class="admin-eyebrow">Conversion</span><h3><?= $e(analyticsConfig('funnels')['recruiter']['label']) ?></h3></div>
     </div>
            <?= analyticsUiFunnel($funnel) ?>
 </section>
    </div>
    <script type="application/json" class="an-json"><?= json_encode($chart, $jsonFlags) ?></script>
<?= analyticsUiSectionEnd() ?>
