<?php

$id = (int) ($_GET['id'] ?? 0);
$campaign = campaignLoad($id);
if ($campaign === null) {
    http_response_code(404);
    echo '<div class="admin-card an-card"><p class="an-empty">Campagne introuvable.</p></div>';
    return;
}
analyticsAutoMaintenance();
$stats = analyticsCampaignStats($campaign, $f['from'], $f['to']);
$prev = $f['compare'] ? analyticsCampaignStats($campaign, $f['prev_from'], $f['prev_to']) : null;
$goal = analyticsCampaignGoalProgress($campaign, $stats);

$tracked = campaignTrackedUrl($campaign);
$short = campaignShortUrl($campaign);
$qrSvg = qrSvg(campaignShortUrl($campaign, 'qr'), 200, 2);
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

$lines = [
    'labels' => $stats['labels'],
    'series' => [
        ['name' => 'Clics', 'data' => $stats['clicks_by_day']],
 ['name' => 'Sessions', 'data' => $stats['sessions_by_day']],
    ],
];
if ($prev) {
    $lines['series'][] = ['name' => 'Clics (précédent)', 'data' => $prev['clicks_by_day'], 'dashed' => true, 'labels' => $prev['labels'], 'color' => '#8c5837'];
    $lines['series'][] = ['name' => 'Sessions (précédent)', 'data' => $prev['sessions_by_day'], 'dashed' => true, 'labels' => $prev['labels'], 'color' => '#bcb2ab'];
}

$delta = static fn(string $key, bool $lower = false): string => $prev ? analyticsUiDelta($stats[$key], $prev[$key], $lower) : '';
?>
<?= analyticsUiSection('fa-chart-line', 'Résultats', 'Clics, sessions et actions générés par cette campagne sur la période.') ?>
 <section class="admin-overview-stats an-kpis" aria-label="Indicateurs de la campagne">
     <?= analyticsUiKpi('fa-arrow-pointer', 'Clics sur le lien', analyticsFormatNumber($stats['clicks']), $delta('clicks'), $stats['clicks_qr'] . ' via QR') ?>
     <?= analyticsUiKpi('fa-users', 'Sessions', analyticsFormatNumber($stats['sessions']), $delta('sessions'), $stats['landing_rate'] !== null ? analyticsFormatPercent($stats['landing_rate'], 0) . ' des clics' : '') ?>
     <?= analyticsUiKpi('fa-stopwatch', 'Durée moyenne', analyticsFormatDuration($stats['avg_duration']), $delta('avg_duration'), 'par session') ?>
     <?= analyticsUiKpi('fa-door-open', 'Taux de rebond', analyticsFormatPercent($stats['bounce_rate']), $delta('bounce_rate', true)) ?>
     <?= analyticsUiKpi('fa-file-lines', 'Pages vues', analyticsFormatNumber($stats['pageviews']), $delta('pageviews')) ?>
     <?= analyticsUiKpi('fa-eye', 'CV consulté', analyticsFormatNumber($stats['cv_views']), $delta('cv_views')) ?>
     <?= analyticsUiKpi('fa-download', 'CV téléchargé', analyticsFormatNumber($stats['cv_downloads']), $delta('cv_downloads')) ?>
     <?= analyticsUiKpi('fa-paper-plane', 'Messages envoyés', analyticsFormatNumber($stats['contact_sent']), $delta('contact_sent'), $stats['contact_started'] . ' commencés') ?>
        </section>

        <div class="an-grid is-wide">
     <section class="admin-card an-card">
         <div class="an-card-head"><div><span class="admin-eyebrow">Évolution</span><h2>Clics et sessions</h2></div></div>
  <div class="an-chart" data-chart="lines" data-source="an-campaign-lines"></div>
         <ul class="an-legend" data-chart-legend="an-campaign-lines"></ul>
     </section>

     <div style="display:grid;gap:22px;align-content:start">
  <section class="admin-card an-card">
      <div class="an-card-head"><div><span class="admin-eyebrow">Diffusion</span><h2>Liens</h2></div></div>
      <div class="an-link-block">
          <label>Lien court (à partager)
       <span class="an-copy"><output id="c-short"><?= $e($short) ?></output>
    <button type="button" class="btn btn-outline sm" data-copy="#c-short"><i class="fas fa-copy" aria-hidden="true"></i> Copier</button></span>
          </label>
   <label>Lien suivi complet (UTM)
       <span class="an-copy"><output id="c-utm"><?= $e($tracked) ?></output>
    <button type="button" class="btn btn-outline sm" data-copy="#c-utm"><i class="fas fa-copy" aria-hidden="true"></i> Copier</button></span>
   </label>
      </div>
         </section>
         <section class="admin-card an-card">
      <div class="an-card-head"><div><span class="admin-eyebrow">Impression</span><h2>QR code</h2></div><?= analyticsUiInfo('Le QR code pointe vers <code>/go/' . $e($campaign['slug']) . '?via=qr</code> : les scans sont comptés à part des clics sur le lien.', 'end') ?></div>
      <div class="an-qr">
          <div class="an-qr-code" id="qr-box"><?= $qrSvg ?></div>

          <div class="an-qr-actions">
       <a class="btn btn-outline sm" href="/admin/analytics/campaigns/<?= $id ?>/qr.svg?download=1&amp;v=<?= $e(substr(md5($campaign['slug'] . '|' . ($campaign['updated_at'] ?? '')), 0, 8)) ?>"><i class="fas fa-download" aria-hidden="true"></i> SVG</a>
       <button type="button" class="btn btn-fill sm" data-qr-png="#qr-box" data-filename="qr-<?= $e($campaign['slug']) ?>.png"><i class="fas fa-image" aria-hidden="true"></i> PNG</button>
   </div>
      </div>
         </section>
     </div>
        </div>

 <div class="an-grid">
     <section class="admin-card an-card">
         <div class="an-card-head"><div><span class="admin-eyebrow">Contenus</span><h2>Pages consultées</h2></div></div>
         <?php if (!$stats['top_pages']): ?>
      <p class="an-empty">Aucune page vue attribuée à cette campagne sur la période.</p>
  <?php else: ?>
      <div class="an-table-wrap"><table class="an-table">
          <thead><tr><th>Page</th><th class="is-num">Vues</th><th class="is-num">Sessions</th><th class="is-num">Temps moyen</th></tr></thead>
   <tbody>
   <?php foreach ($stats['top_pages'] as $row): ?>
<tr><td title="<?= $e($row['path']) ?>"><?= $e($row['path']) ?></td>
           <td class="is-num"><?= (int) $row['pageviews'] ?></td><td class="is-num"><?= (int) $row['sessions'] ?></td>
    <td class="is-num"><?= $row['avg_duration'] > 0 ? $e(analyticsFormatDuration($row['avg_duration'])) : '—' ?></td></tr>
   <?php endforeach; ?>
   </tbody>
      </table></div>
         <?php endif; ?>
     </section>

     <section class="admin-card an-card">
         <div class="an-card-head"><div><span class="admin-eyebrow">Résultats</span><h2>Actions et objectif</h2></div></div>
  <ul class="an-stat-list">
      <li>Page contact consultée<strong><?= (int) $stats['contact_views'] ?></strong></li>
      <li>Formulaire commencé<strong><?= (int) $stats['contact_started'] ?></strong></li>
      <li>Message envoyé<strong><?= (int) $stats['contact_sent'] ?></strong></li>
      <li>CV consulté → téléchargé<strong><?= (int) $stats['cv_views'] ?> → <?= (int) $stats['cv_downloads'] ?></strong></li>
         </ul>
  <?php if ($goal): ?>
      <div class="an-goal" style="margin-top:20px">
          <div class="an-funnel-head"><strong style="color:var(--text-color)">Objectif : <?= $e($goal['label']) ?></strong>
       <span><?= $e(analyticsFormatNumber($goal['current'])) ?> / <?= $e(analyticsFormatNumber($goal['target'])) ?></span></div>
          <div class="an-goal-track"><span class="an-goal-fill" style="width:<?= max(1.5, round($goal['percent'], 1)) ?>%"></span></div>
   <small class="an-sub"><?= $e(analyticsFormatPercent($goal['percent'], 0)) ?> de l’objectif sur la période affichée</small>
      </div>
         <?php endif; ?>
         <?php if (!empty($campaign['notes'])): ?>
      <p class="an-code-note" style="margin-top:18px"><?= $e($campaign['notes']) ?></p>
  <?php endif; ?>
     </section>
 </div>

        <script type="application/json" id="an-campaign-lines"><?= json_encode($lines, $jsonFlags) ?></script>
<?= analyticsUiSectionEnd() ?>
