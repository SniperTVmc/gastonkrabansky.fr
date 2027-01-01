<?php

require_once APP_ROOT . '/layouts/admin/analytics-ui.php';

$page_styles = ['/assets/css/admin-analytics.css'];
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$ready = false;
$error = '';
$f = analyticsParseFilters($_GET);
$options = ['campaigns' => [], 'sources' => [], 'countries' => [], 'pages' => []];

try {
    $ready = analyticsSchemaReady();
    if ($ready) {
 $options = analyticsCacheRemember(sha1('options|' . $f['from'] . '|' . $f['to']), 120, static fn(): array => analyticsFilterOptions($f['from'], $f['to']));
    }
} catch (Throwable $exception) {
    error_log('Analytics dashboard failed: ' . $exception->getMessage());
    $error = 'Impossible de lire les statistiques. Vérifiez la base de données (importez database.sql si besoin).';
    $ready = false;
}

$partQuery = analyticsFilterQuery($f);
$refresh = isset($_GET['refresh']) ? '&refresh=1' : '';
$exportQuery = $partQuery;
$ignored = analyticsIgnoredBrowser();
$deviceLabels = analyticsDevices();

$measuredInfo = '<strong>Ce qui est mesuré</strong><ul>'
    . '<li>Pages vues, parcours, provenance et campagnes (UTM)</li>'
    . '<li>Temps réellement passé, profondeur de défilement</li>'
    . '<li>Clics <code>data-track</code>, liens sortants, téléchargements, formulaire de contact, 404</li>'
    . '<li>Appareil, système, navigateur, langue</li>'
    . '<li>Localisation approximative (pays, région, ville)</li></ul>'
    . '<p style="margin:8px 0 0">L’adresse IP n’est jamais enregistrée : elle sert uniquement à déduire la localisation, puis est oubliée. Les robots sont filtrés.</p>';
$periodInfo = 'Visiteurs = personnes distinctes (identifiant anonyme du cookie quand il est accepté, sinon empreinte du jour).'
    . ($f['page'] !== '' ? ' Filtre de page actif : pages vues et événements concernent cette page ; les métriques de session concernent les sessions démarrées dessus.' : '');
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper an-page">
 <div class="admin-page-heading admin-realisation-heading">
     <div>
         <span class="admin-eyebrow">Statistiques</span>
         <h1>Audience <?= analyticsUiInfo($measuredInfo) ?></h1>
     </div>
     <div class="an-toolbar-actions">
         <a class="btn btn-outline sm" href="/admin/analytics/campaigns"><i class="fas fa-bullhorn" aria-hidden="true"></i> Campagnes</a>
         <a class="btn btn-outline sm" href="/admin/easter-egg/stats"><i class="fas fa-egg" aria-hidden="true"></i> Easter eggs</a>
         <a class="btn btn-outline sm" href="/admin/analytics/settings"><i class="fas fa-user-shield" aria-hidden="true"></i> Réglages</a>
     </div>
        </div>

 <?php if (($_GET['saved'] ?? '') === 'ignore'): ?>
     <div class="admin-notice admin-notice-success" role="status">
  <?= $ignored ? 'Ce navigateur est maintenant exclu des statistiques.' : 'Ce navigateur est de nouveau mesuré.' ?>
     </div>
        <?php endif; ?>
 <?php if (($_GET['error'] ?? '') === 'csrf'): ?>
     <div class="admin-notice admin-notice-warning" role="alert">La session du formulaire a expiré. Recommencez.</div>
 <?php endif; ?>
        <?php if ($error): ?><div class="admin-notice admin-notice-warning" role="alert"><?= $e($error) ?></div><?php endif; ?>

 <?php if (!$ready): ?>
     <?= $error === '' ? analyticsUiNotInstalled() : '' ?>
 <?php else: ?>

     <div data-dynamic-root class="an-dynamic">
     <div class="an-toolbar">
         <?= analyticsUiRangeBar($f, '/admin/analytics') ?>
         <div class="an-toolbar-actions">
      <form method="post" action="/admin/analytics/ignore-browser" class="an-inline-form">
   <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>">
   <input type="hidden" name="return" value="/admin/analytics">
   <input type="hidden" name="ignore" value="<?= $ignored ? '0' : '1' ?>">
   <button type="submit" class="btn <?= $ignored ? 'btn-fill' : 'btn-outline' ?> sm">
       <i class="fas <?= $ignored ? 'fa-eye' : 'fa-eye-slash' ?>" aria-hidden="true"></i>
       <?= $ignored ? 'Re-mesurer ce navigateur' : 'Ignorer ce navigateur' ?>
   </button>
      </form>
      <a class="btn btn-outline sm" href="/admin/analytics?<?= $e($partQuery) ?>&amp;refresh=1" title="Recalculer sans utiliser le cache"><i class="fas fa-rotate" aria-hidden="true"></i> Actualiser</a>
      <a class="btn btn-outline sm" href="/admin/analytics/export?dataset=overview&amp;<?= $e($exportQuery) ?>"><i class="fas fa-file-csv" aria-hidden="true"></i> CSV</a>
         </div>
     </div>

     <form class="admin-card an-filters" method="get" action="/admin/analytics" aria-label="Filtres">
  <input type="hidden" name="range" value="<?= $e($f['range']) ?>">
         <?php if ($f['range'] === 'custom'): ?>
      <input type="hidden" name="from" value="<?= $e($f['from']) ?>"><input type="hidden" name="to" value="<?= $e($f['to']) ?>">
  <?php endif; ?>
  <label class="admin-filter-control"><span>Campagne</span>
      <select name="campaign" data-autosubmit>
   <option value="0">Toutes</option>
   <?php foreach ($options['campaigns'] as $campaign): ?>
<option value="<?= (int) $campaign['id'] ?>" <?= $f['campaign'] === (int) $campaign['id'] ? 'selected' : '' ?>><?= $e($campaign['name']) ?></option>
   <?php endforeach; ?>
      </select>
  </label>
         <label class="admin-filter-control"><span>Source</span>
      <select name="source" data-autosubmit>
   <option value="">Toutes</option>
   <?php foreach ($options['sources'] as $source): ?>
       <option value="<?= $e($source) ?>" <?= $f['source'] === $source ? 'selected' : '' ?>><?= $e($source) ?></option>
   <?php endforeach; ?>
      </select>
  </label>
  <label class="admin-filter-control"><span>Appareil</span>
      <select name="device" data-autosubmit>
   <option value="">Tous</option>
   <?php foreach ($deviceLabels as $key => $label): ?>
       <option value="<?= $e($key) ?>" <?= $f['device'] === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
          <?php endforeach; ?>
      </select>
         </label>
         <?php $filterCountries = array_values(array_filter($options['countries'], static fn($c): bool => $c !== 'ZZ')); ?>
  <?php if ($filterCountries): ?>
      <label class="admin-filter-control"><span>Pays</span>
   <select name="country" data-autosubmit>
       <option value="">Tous</option>
       <?php foreach ($filterCountries as $code): ?>
           <option value="<?= $e($code) ?>" <?= $f['country'] === $code ? 'selected' : '' ?>><?= $e(analyticsCountryName((string) $code)) ?></option>
<?php endforeach; ?>
          </select>
      </label>
         <?php endif; ?>
         <label class="admin-filter-control"><span>Page</span>
      <select name="page" data-autosubmit>
          <option value="">Toutes</option>
   <?php foreach ($options['pages'] as $path): ?>
<option value="<?= $e($path) ?>" <?= $f['page'] === $path ? 'selected' : '' ?>><?= $e($path) ?></option>
          <?php endforeach; ?>
      </select>
         </label>
         <label class="an-compare">
      <input type="hidden" name="compare" value="0">
      <input type="checkbox" name="compare" value="1" <?= $f['compare'] ? 'checked' : '' ?> data-autosubmit>
      Comparer
         </label>
  <?php if (analyticsHasDimensionFilters($f)): ?>
      <a class="admin-clear-filters" href="/admin/analytics?<?= $e(analyticsFilterQuery(['campaign' => 0, 'source' => '', 'device' => '', 'country' => '', 'page' => ''] + $f)) ?>">Effacer</a>
         <?php endif; ?>
     </form>

     <p class="an-period-note">
         Période : <strong><?= $e(analyticsUiPeriodLabel($f)) ?></strong>
  <?php if ($f['compare']): ?> · comparée à <strong><?= $e(analyticsUiPrevLabel($f)) ?></strong><?php endif; ?>
         <?= analyticsUiInfo($e($periodInfo)) ?>
     </p>

            <div class="an-lazy" data-lazy="/admin/analytics/part/dashboard-top?<?= $e($partQuery . $refresh) ?>"><?= analyticsUiSkeleton('top') ?></div>
     <?php foreach (['contenus', 'acquisition', 'plateforme', 'parcours'] as $block): ?>
     <div class="an-lazy" data-lazy="/admin/analytics/part/dashboard-main?section=<?= $block ?>&amp;<?= $e($partQuery . $refresh) ?>"><?= analyticsUiSkeleton('section', 1) ?></div>
     <?php endforeach; ?>
     <div class="an-lazy is-quiet" data-lazy="/admin/analytics/part/dashboard-main?section=cookies&amp;<?= $e($partQuery . $refresh) ?>"></div>
     <noscript><div class="admin-notice admin-notice-warning">JavaScript est nécessaire pour afficher les statistiques.</div></noscript>
     </div>
        <?php endif; ?>
    </main>
</div>

<script src="/assets/js/admin-analytics.js?v=<?= @filemtime(__DIR__ . '/../../../assets/js/admin-analytics.js') ?: 1 ?>" defer></script>
