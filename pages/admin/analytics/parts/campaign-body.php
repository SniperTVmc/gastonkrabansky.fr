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

$utmChips = array_filter([
    'Source' => $campaign['utm_source'],
    'Média' => $campaign['utm_medium'],
    'Campagne' => $campaign['utm_campaign'],
    'Variante' => $campaign['utm_content'] ?? '',
    'Mot-clé' => $campaign['utm_term'] ?? '',
], static fn($v): bool => (string) $v !== '');
?>

<?= analyticsUiSection('fa-chart-line', 'Résultats', 'Ce que la campagne a rapporté sur la période : clics sur le lien, visites générées et actions importantes.') ?>
    <section class="admin-overview-stats an-kpis" aria-label="Indicateurs de la campagne">
 <?= analyticsUiKpi('fa-arrow-pointer', 'Clics sur le lien', analyticsFormatNumber($stats['clicks']), $delta('clicks'), $stats['clicks_qr'] . ' via QR') ?>
 <?= analyticsUiKpi('fa-users', 'Sessions', analyticsFormatNumber($stats['sessions']), $delta('sessions'), $stats['landing_rate'] !== null ? analyticsFormatPercent($stats['landing_rate'], 0) . ' des clics' : '') ?>
        <?= analyticsUiKpi('fa-download', 'CV téléchargé', analyticsFormatNumber($stats['cv_downloads']), $delta('cv_downloads'), $stats['cv_views'] . ' consultation' . ($stats['cv_views'] > 1 ? 's' : '')) ?>
 <?= analyticsUiKpi('fa-paper-plane', 'Messages envoyés', analyticsFormatNumber($stats['contact_sent']), $delta('contact_sent'), $stats['contact_started'] . ' commencé' . ($stats['contact_started'] > 1 ? 's' : '')) ?>
    </section>

    <section class="admin-card an-card">
 <div class="an-card-head"><div><span class="admin-eyebrow">Évolution</span><h2>Clics et sessions par jour</h2></div></div>
        <div class="an-chart" data-chart="lines" data-source="an-campaign-lines"></div>
 <ul class="an-legend" data-chart-legend="an-campaign-lines"></ul>
    </section>
<?= analyticsUiSectionEnd() ?>

<?= analyticsUiSection('fa-magnifying-glass-chart', 'Comportement des visiteurs', 'Ce que font les personnes arrivées par ce lien : pages lues, temps passé et progression vers l’objectif.') ?>
    <section class="admin-overview-stats an-kpis" aria-label="Qualité des visites">
 <?= analyticsUiKpi('fa-file-lines', 'Pages vues', analyticsFormatNumber($stats['pageviews']), $delta('pageviews')) ?>
 <?= analyticsUiKpi('fa-stopwatch', 'Durée moyenne', analyticsFormatDuration($stats['avg_duration']), $delta('avg_duration'), 'par session') ?>
 <?= analyticsUiKpi('fa-door-open', 'Taux de rebond', analyticsFormatPercent($stats['bounce_rate']), $delta('bounce_rate', true), 'une seule page vue') ?>
 <?= analyticsUiKpi('fa-envelope-open', 'Page contact', analyticsFormatNumber($stats['contact_views']), $delta('contact_views')) ?>
    </section>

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
     <div class="an-card-head"><div><span class="admin-eyebrow">Conversions</span><h2>Parcours et objectif</h2></div></div>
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
     <?php else: ?>
         <p class="an-sub" style="margin-top:16px"><i class="fas fa-bullseye" aria-hidden="true"></i> Aucun objectif défini. <a href="/admin/analytics/campaigns/<?= $id ?>/edit">En ajouter un</a></p>
     <?php endif; ?>
     <?php if (!empty($campaign['notes'])): ?>
         <p class="an-code-note" style="margin-top:18px"><i class="fas fa-note-sticky" aria-hidden="true"></i> <?= $e($campaign['notes']) ?></p>
     <?php endif; ?>
 </section>
    </div>
<?= analyticsUiSectionEnd() ?>

<?= analyticsUiSection('fa-share-nodes', 'Diffusion', 'Les liens et le QR code à partager. Utilisez de préférence le lien court : il est plus lisible et compte chaque clic.') ?>
    <div class="an-grid is-share">
 <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">À partager</span><h2>Liens de la campagne</h2></div></div>
     <div class="an-link-block">
         <div class="an-link-field">
      <span class="an-link-label"><i class="fas fa-link" aria-hidden="true"></i> Lien court <em>recommandé</em></span>
      <output id="c-short" class="an-link-value is-main"><?= $e($short) ?></output>
      <div class="an-link-actions">
          <button type="button" class="btn btn-fill sm" data-copy="#c-short"><i class="fas fa-copy" aria-hidden="true"></i> Copier</button>
   <a class="btn btn-outline sm" href="<?= $e($short) ?>" target="_blank" rel="noopener noreferrer" title="Ouvre le lien court dans un nouvel onglet. Connecté à l’administration, ce test n’est pas compté (si l’exclusion des administrateurs est activée)."><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i> Tester</a>
      </div>
  </div>
         <div class="an-link-field">
      <span class="an-link-label"><i class="fas fa-tags" aria-hidden="true"></i> Lien complet avec paramètres UTM <?= analyticsUiInfo('À utiliser si la plateforme refuse les redirections. Les visites sont bien attribuées à la campagne, mais le clic lui-même n’est pas compté.') ?></span>
      <output id="c-utm" class="an-link-value"><?= $e($tracked) ?></output>
      <div class="an-link-actions">
          <button type="button" class="btn btn-outline sm" data-copy="#c-utm"><i class="fas fa-copy" aria-hidden="true"></i> Copier</button>
      </div>
  </div>
  <?php if ($utmChips): ?>
      <div class="an-utm-chips" aria-label="Paramètres UTM">
   <?php foreach ($utmChips as $label => $value): ?>
       <span><small><?= $e($label) ?></small><?= $e($value) ?></span>
   <?php endforeach; ?>
      </div>
  <?php endif; ?>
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
<?= analyticsUiSectionEnd() ?>

<script type="application/json" id="an-campaign-lines"><?= json_encode($lines, $jsonFlags) ?></script>
