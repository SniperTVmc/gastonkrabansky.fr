<?php

$section = (string) ($_GET['section'] ?? 'all');
$want = static fn(string $name): bool => $section === 'all' || $section === $name;
$from = $f['from'];
$to = $f['to'];
$exportQuery = analyticsFilterQuery($f);
$csv = static fn(string $dataset): string => '<a class="btn btn-outline sm" href="/admin/analytics/export?dataset=' . $dataset . '&amp;' . htmlspecialchars($exportQuery, ENT_QUOTES, 'UTF-8') . '"><i class="fas fa-file-csv" aria-hidden="true"></i> CSV</a>';

$pages = $want('contenus') ? analyticsTopPages($f, $from, $to) : [];
$buttons = $want('contenus') ? analyticsTopEvents($f, $from, $to, 'click') : [];
$outbound = $want('contenus') ? analyticsTopEvents($f, $from, $to, 'outbound', 8) : [];
$downloads = $want('contenus') ? analyticsTopEvents($f, $from, $to, 'download', 8) : [];
$contact = $want('parcours') ? analyticsTopEvents($f, $from, $to, 'contact', 6) : [];
$notFound = $want('parcours') ? analyticsTopEvents($f, $from, $to, 'not_found', 8) : [];
$sources = $want('acquisition') ? analyticsTopSources($f, $from, $to) : [];
$countries = $want('acquisition') ? array_values(array_filter(analyticsBreakdown($f, $from, $to, 'country'), static fn(array $r): bool => $r['label'] !== 'ZZ')) : [];
$regions = $want('acquisition') ? analyticsRawBreakdown($f, $from, $to, 'region', 8) : [];
$cities = $want('acquisition') ? analyticsRawBreakdown($f, $from, $to, 'city', 8) : [];
$transitions = $want('parcours') ? analyticsTransitions($f, $from, $to) : [];
$consent = $want('cookies')
    ? analyticsConsentStats($from, $to)
    : ['accept' => 0, 'refuse' => 0, 'rate' => null, 'anon_pageviews' => 0, 'anon_pages' => []];
$bts = $want('contenus') ? analyticsFunnel($f, $from, $to, 'bts') : [];

$chart = !$want('plateforme') ? [] : [
    'devices' => analyticsBreakdown($f, $from, $to, 'device_type'),
    'os' => analyticsRawBreakdown($f, $from, $to, 'os', 6),
    'browsers' => analyticsRawBreakdown($f, $from, $to, 'browser', 6),
    'labels' => ['devices' => analyticsDevices()],
];
$contactLabels = ['form_start' => 'Formulaire commencé', 'form_submit' => 'Envoi tenté', 'form_sent' => 'Message envoyé', 'form_error' => 'Erreur d’envoi'];
$consentSeen = ($consent['accept'] + $consent['refuse'] + $consent['anon_pageviews']) > 0;
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
?>
<?php if ($want('contenus')): ?>
<?= analyticsUiSection('fa-file-lines', 'Contenus & interactions', 'Ce qui est lu et ce sur quoi les visiteurs cliquent.', $csv('pages')) ?>
    <div class="an-grid is-wide">
        <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Contenus</span><h3>Pages les plus vues</h3></div></div>
     <?php if (!$pages): ?>
  <p class="an-empty">Aucune page vue sur cette période.</p>
            <?php else: ?>
         <div class="an-table-wrap">
      <table class="an-table">
   <thead><tr><th scope="col">Page</th><th scope="col" class="is-num">Vues</th><th scope="col" class="is-num">Sessions</th><th scope="col" class="is-num">Temps moyen</th><th scope="col" class="is-num">Scroll ≥ 75 %</th></tr></thead>
   <tbody>
          <?php foreach ($pages as $row): ?>
<tr>
    <td title="<?= $e($row['path']) ?>"><a href="/admin/analytics?<?= $e(analyticsFilterQuery($f, ['page' => $row['path']])) ?>"><?= $e($row['path']) ?></a></td>
    <td class="is-num"><?= $e(analyticsFormatNumber($row['pageviews'])) ?></td>
    <td class="is-num"><?= $e(analyticsFormatNumber($row['sessions'])) ?></td>
           <td class="is-num"><?= $row['avg_duration'] > 0 ? $e(analyticsFormatDuration($row['avg_duration'])) : '—' ?></td>
    <td class="is-num"><?= $e(analyticsFormatPercent($row['scroll_rate'], 0)) ?></td>
       </tr>
          <?php endforeach; ?>
   </tbody>
      </table>
  </div>
     <?php endif; ?>
        </section>
        <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Conversion</span><h3><?= $e(analyticsConfig('funnels')['bts']['label']) ?></h3></div></div>
     <?= analyticsUiFunnel($bts) ?>
        </section>
    </div>

    <div class="an-grid is-3">
        <section class="admin-card an-card">
            <div class="an-card-head"><div><span class="admin-eyebrow">Interactions</span>
  <h3>Boutons <?= analyticsUiInfo('Ajoutez <code>data-track="nom"</code> sur un bouton ou un lien pour le suivre ici.') ?></h3></div></div>
     <?= analyticsUiBars($buttons, 'Aucun clic suivi pour le moment.') ?>
 </section>
 <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Interactions</span><h3>Liens sortants</h3></div></div>
     <?= analyticsUiBars(array_map(static fn($r) => ['label' => $r['label'], 'value' => $r['hits']], $outbound), 'Aucun clic sortant.') ?>
        </section>
        <section class="admin-card an-card">
            <div class="an-card-head"><div><span class="admin-eyebrow">Interactions</span><h3>Téléchargements</h3></div></div>
     <?= analyticsUiBars(array_map(static fn($r) => ['label' => $r['label'], 'value' => $r['hits']], $downloads), 'Aucun téléchargement.') ?>
        </section>
    </div>
<?= analyticsUiSectionEnd() ?>
<?php endif; ?>

<?php if ($want('acquisition')): ?>
<?= analyticsUiSection('fa-bullseye', 'Acquisition & public', 'D’où viennent les visiteurs, et où se trouvent-ils.', $csv('sources')) ?>
    <div class="an-grid">
        <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Acquisition</span><h3>Sources de trafic</h3></div></div>
     <?php if (!$sources): ?>
  <p class="an-empty">Aucune session sur cette période.</p>
     <?php else: ?>
  <div class="an-table-wrap">
      <table class="an-table">
   <thead><tr><th scope="col">Source</th><th scope="col">Média</th><th scope="col" class="is-num">Sessions</th><th scope="col" class="is-num">CV</th><th scope="col" class="is-num">Messages</th></tr></thead>
   <tbody>
          <?php foreach ($sources as $row): ?>
       <tr>
    <td><a href="/admin/analytics?<?= $e(analyticsFilterQuery($f, ['source' => $row['source']])) ?>"><?= $e($row['source']) ?></a></td>
    <td><?= $e($row['medium']) ?></td>
    <td class="is-num"><?= $e(analyticsFormatNumber($row['sessions'])) ?></td>
           <td class="is-num"><?= (int) $row['cv_downloads'] ?></td>
    <td class="is-num"><?= (int) $row['contact_sent'] ?></td>
       </tr>
   <?php endforeach; ?>
          </tbody>
      </table>
         </div>
     <?php endif; ?>
        </section>
 <section class="admin-card an-card">
     <div class="an-card-head">
  <div><span class="admin-eyebrow">Géographie</span><h3>Pays</h3></div>
         <?php if ($countries): ?><?= $csv('countries') ?><?php endif; ?>
     </div>
            <?php if ($countries): ?>
  <?= analyticsUiBars($countries, '', static fn(string $code): string => analyticsCountryName($code)) ?>
     <?php else: ?>
  <p class="an-empty">Aucune localisation reçue pour le moment.<br><a href="/admin/analytics/settings">Vérifier la configuration de la géolocalisation</a></p>
     <?php endif; ?>
        </section>
    </div>
    <?php if ($regions || $cities): ?>
        <div class="an-grid">
     <section class="admin-card an-card">
  <div class="an-card-head"><div><span class="admin-eyebrow">Géographie</span><h3>Régions</h3></div></div>
  <?= analyticsUiBars($regions, 'Aucune région reçue.') ?>
     </section>
     <section class="admin-card an-card">
         <div class="an-card-head"><div><span class="admin-eyebrow">Géographie</span><h3>Villes</h3></div></div>
         <?= analyticsUiBars($cities, 'Aucune ville reçue.') ?>
     </section>
 </div>
    <?php endif; ?>
<?= analyticsUiSectionEnd() ?>
<?php endif; ?>

<?php if ($want('plateforme')): ?>
<?= analyticsUiSection('fa-display', 'Plateforme', 'Appareils, systèmes et navigateurs utilisés.') ?>
    <div class="an-grid is-3">
        <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Plateforme</span><h3>Appareils</h3></div></div>
            <div data-chart="donut" data-source="devices"></div>
        </section>
 <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Plateforme</span><h3>Systèmes</h3></div></div>
     <div data-chart="donut" data-source="os"></div>
        </section>
        <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Plateforme</span><h3>Navigateurs</h3></div></div>
     <div data-chart="donut" data-source="browsers"></div>
        </section>
    </div>
<?= analyticsUiSectionEnd() ?>
<?php endif; ?>

<?php if ($want('parcours')): ?>
<?= analyticsUiSection('fa-route', 'Parcours & qualité', 'Navigation entre les pages, contact et erreurs.') ?>
    <div class="an-grid is-3">
 <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Navigation</span><h3>Parcours entre pages</h3></div></div>
     <?php if (!$transitions): ?>
  <p class="an-empty">Pas encore de navigation interne.</p>
     <?php else: ?>
  <div class="an-table-wrap"><table class="an-table"><tbody>
      <?php foreach ($transitions as $row): ?>
          <tr><td title="<?= $e($row['from_path']) ?>"><?= $e($row['from_path']) ?></td><td class="an-arrow"><i class="fas fa-arrow-right" aria-label="vers"></i></td><td title="<?= $e($row['to_path']) ?>"><?= $e($row['to_path']) ?></td><td class="is-num"><?= (int) $row['hits'] ?></td></tr>
      <?php endforeach; ?>
  </tbody></table></div>
     <?php endif; ?>
        </section>
        <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Contact</span><h3>Formulaire</h3></div></div>
     <?= analyticsUiBars(array_map(static fn($r) => ['label' => $contactLabels[$r['label']] ?? $r['label'], 'value' => $r['hits']], $contact), 'Aucune interaction avec le formulaire.') ?>
        </section>
        <section class="admin-card an-card">
     <div class="an-card-head"><div><span class="admin-eyebrow">Qualité</span><h3>Erreurs 404</h3></div></div>
     <?= analyticsUiBars(array_map(static fn($r) => ['label' => $r['label'], 'value' => $r['hits']], $notFound), 'Aucune page introuvable consultée.') ?>
        </section>
    </div>
<?= analyticsUiSectionEnd() ?>
<?php endif; ?>

<?php if ($consentSeen): ?>
<?php if ($want('cookies')): ?>
<?= analyticsUiSection('fa-cookie-bite', 'Cookies', 'Choix faits dans le bandeau, comptés de façon anonyme.') ?>
    <div class="an-grid">
        <section class="admin-card an-card">
     <div class="an-card-head">
  <div><span class="admin-eyebrow">Bandeau</span>
      <h3>Choix des visiteurs <?= analyticsUiInfo('Chaque choix est compté de façon anonyme (jour + type d’appareil), sans identifiant. Un refus efface les données de la session en cours et stoppe la mesure complète.') ?></h3></div>
  <?php if ($consent['rate'] !== null): ?>
      <span class="admin-status-pill is-read"><?= $e(analyticsFormatPercent($consent['rate'], 0)) ?> d’acceptation</span>
         <?php endif; ?>
     </div>
     <?= analyticsUiBars([['label' => 'Acceptent', 'value' => $consent['accept']], ['label' => 'Refusent', 'value' => $consent['refuse']]]) ?>
        </section>
        <section class="admin-card an-card">
     <div class="an-card-head">
  <div><span class="admin-eyebrow">Sans cookie</span>
      <h3>Pages vues anonymes <?= analyticsUiInfo('Visites de personnes qui ont refusé (ou pas encore choisi) : seuls la page, l’appareil et le pays sont comptés, sans identifiant ni stockage.') ?></h3></div>
         <span class="admin-status-pill is-unread"><?= $e(analyticsFormatNumber($consent['anon_pageviews'])) ?> au total</span>
     </div>
     <?= analyticsUiBars($consent['anon_pages'], 'Aucune visite anonyme sur cette période.') ?>
        </section>
    </div>
<?= analyticsUiSectionEnd() ?>
<?php endif; ?>
<?php endif; ?>
<script type="application/json" class="an-json"><?= json_encode($chart, $jsonFlags) ?></script>
