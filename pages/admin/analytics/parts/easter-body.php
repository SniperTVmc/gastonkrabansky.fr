<?php

$report = analyticsEasterReport($f);
$entryLabels = analyticsEasterEntryLabels();
$eventLabels = analyticsEasterLabels();
$deviceLabels = analyticsDevices();
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

$trendJson = ['labels' => $report['trend']['labels'], 'series' => []];
foreach ($report['trend']['series'] as $serie) {
    if (array_sum($serie['data']) > 0) {
        $trendJson['series'][] = ['name' => $serie['label'], 'data' => $serie['data']];
    }
}
$fireflyPage = $report['secrets']['firefly_page'];
$discoveryRate = $report['sessions_total'] > 0 ? $report['discoverers'] / $report['sessions_total'] * 100 : 0;
?>
<?= analyticsUiSection('fa-magnifying-glass', 'Découvertes', analyticsFormatNumber($report['sessions_total']) . ' session(s) mesurée(s) sur la période.') ?>
    <div class="admin-overview-stats an-kpis" role="group" aria-label="Indicateurs des easter eggs">
        <?= analyticsUiKpi('fa-magnifying-glass', 'Sessions avec une découverte', analyticsFormatNumber($report['discoverers'])) ?>
        <?= analyticsUiKpi('fa-percent', 'Taux de découverte', analyticsFormatPercent($discoveryRate, 2), '', 'des sessions') ?>
        <?= analyticsUiKpi('fa-book-open', 'Page /firefly ouverte', analyticsFormatNumber($fireflyPage['sessions']), analyticsUiDelta($fireflyPage['sessions'], $fireflyPage['prev_sessions']), 'sessions') ?>
 <?= analyticsUiKpi('fa-flag-checkered', 'Complétion du journal', $report['completion'] === null ? '—' : analyticsFormatPercent($report['completion'], 0), '', 'fin atteinte') ?>
    </div>

    <div class="an-egg-grid">
        <?php foreach ($report['secrets'] as $secret): ?>
     <article class="admin-card an-egg<?= !$secret['enabled'] ? ' is-disabled' : '' ?>">
  <div class="an-egg-head">
      <span class="an-egg-icon"><i class="fas <?= $e($secret['icon']) ?>" aria-hidden="true"></i></span>
      <div><h3><?= $e($secret['label']) ?></h3><small><?= $e($secret['where']) ?></small></div>
  </div>
         <div class="an-egg-count">
      <strong><?= $e(analyticsFormatNumber($secret['sessions'])) ?></strong>
      <span>session<?= $secret['sessions'] > 1 ? 's' : '' ?></span>
      <?= analyticsUiDelta($secret['sessions'], $secret['prev_sessions']) ?>
         </div>
         <p><?= $e($secret['desc']) ?></p>
  <div class="an-egg-foot">
      <span class="admin-status-pill <?= $secret['enabled'] ? 'is-read' : 'is-off' ?>"><?= $secret['enabled'] ? 'Activé' : 'Désactivé' ?></span>
      <?php if ($secret['rate'] > 0): ?><span><?= $e(analyticsFormatPercent($secret['rate'], 2)) ?> des sessions</span><?php endif; ?>
      <?php if ($secret['last_at']): ?><span><i class="far fa-clock" aria-hidden="true"></i> <?= $e(contactFormatDate((string) $secret['last_at'])) ?></span><?php endif; ?>
         </div>
     </article>
        <?php endforeach; ?>
    </div>
<?= analyticsUiSectionEnd() ?>

<?= analyticsUiSection('fa-route', 'Tendance & parcours', 'Évolution des découvertes et progression dans le journal.') ?>
    <div class="an-grid is-wide">
 <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Tendance</span><h3>Découvertes par jour</h3></div></div>
     <?php if (!$trendJson['series']): ?>
  <p class="an-empty">Aucune découverte sur cette période.</p>
     <?php else: ?>
         <div class="an-chart" data-chart="lines" data-source="an-egg-trend"></div>
         <ul class="an-legend" data-chart-legend="an-egg-trend"></ul>
     <?php endif; ?>
        </section>
 <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Parcours</span><h3>Progression</h3></div></div>
     <?= analyticsUiFunnel($report['funnel']) ?>
        </section>
    </div>
<?= analyticsUiSectionEnd() ?>

<?= analyticsUiSection('fa-book-open', 'Page cachée & journal', 'Comment on arrive sur /firefly et ce qui s’y passe.') ?>
    <div class="an-grid">
 <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Chemins d’entrée</span><h3>Comment arrive-t-on sur /firefly ?</h3></div></div>
     <?= analyticsUiBars(array_map(static fn($r) => ['label' => $r['label'], 'value' => $r['value']], $report['entry_paths']), 'Personne n’a encore ouvert la page cachée sur cette période.', static fn(string $key): string => $entryLabels[$key] ?? $key) ?>
     <?php if ($report['engagement'] !== null): ?>
  <p class="an-sub" style="margin-top:16px"><strong><?= $e(analyticsFormatPercent($report['engagement'], 0)) ?></strong> des lecteurs qui ouvrent le journal vont jusqu’à la dernière page.</p>
            <?php endif; ?>
        </section>
        <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Journal</span><h3>Dernières découvertes</h3></div></div>
     <?php if (!$report['recent']): ?>
  <p class="an-empty">Aucune découverte enregistrée pour le moment.</p>
     <?php else: ?>
         <div class="an-table-wrap"><table class="an-table">
      <thead><tr><th scope="col">Quand</th><th scope="col">Événement</th><th scope="col">Entrée</th><th scope="col">Lieu</th><th scope="col">Appareil</th></tr></thead>
      <tbody>
      <?php foreach ($report['recent'] as $row): ?>
          <tr>
       <td><?= $e(contactFormatDate((string) $row['created_at'])) ?></td>
       <td><?= $e($eventLabels[$row['event_name']] ?? $row['event_name']) ?></td>
<td><?= $row['target'] ? $e($entryLabels[$row['target']] ?? $row['target']) : '—' ?></td>
<td><?= $row['country'] !== 'ZZ' ? $e(analyticsCountryName((string) $row['country'])) : '—' ?></td>
       <td><?= $e($deviceLabels[$row['device_type']] ?? $row['device_type']) ?></td>
   </tr>
      <?php endforeach; ?>
      </tbody>
         </table></div>
     <?php endif; ?>
        </section>
    </div>
<?= analyticsUiSectionEnd() ?>
<script type="application/json" id="an-egg-trend"><?= json_encode($trendJson, $jsonFlags) ?></script>
