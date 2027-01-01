<?php

require_once APP_ROOT . '/layouts/admin/analytics-ui.php';

$page_styles = ['/assets/css/admin-easter.css', '/assets/css/admin-analytics.css'];
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$settings = analyticsSettings();
$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save');
    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La session du formulaire a expiré. Rechargez la page et recommencez.';
    } else {
        try {
     switch ($action) {
         case 'rebuild':
      $days = analyticsRebuildAll();
      $notice = 'Agrégats recalculés pour ' . $days . ' jour(s).';
      break;
         case 'purge':
      $removed = analyticsPurge();
      $notice = 'Purge effectuée : ' . $removed['events'] . ' événement(s), ' . $removed['sessions'] . ' session(s), ' . $removed['clicks'] . ' clic(s) supprimés.';
      break;
         default:
      $posted = [];
      foreach (['enabled', 'exclude_admin', 'honor_dnt', 'consent_banner', 'anon_on_refusal', 'auto_purge', 'cloudflare'] as $key) {
          $posted[$key] = isset($_POST[$key]);
      }
      $posted['geo_precision'] = (string) ($_POST['geo_precision'] ?? 'city');
      $posted['pending_mode'] = (string) ($_POST['pending_mode'] ?? 'collect');
      $posted['retention_days'] = (int) ($_POST['retention_days'] ?? 395);
      if (analyticsSaveSettings($posted)) {
   header('Location: /admin/analytics/settings?saved=1');
          exit;
      }
      $error = 'Impossible d’écrire content/analytics/settings.json (droits d’écriture ?).';
      $settings = analyticsNormalizeSettings(array_merge($settings, $posted));
     }
 } catch (Throwable $exception) {
     error_log('Analytics settings action failed: ' . $exception->getMessage());
     $error = 'L’opération a échoué : ' . $exception->getMessage();
        }
    }
}

$ready = analyticsSchemaReady(true);
$missing = $ready ? [] : analyticsMissingTables();
$storage = null;
if ($ready) {
    try {
 $storage = analyticsStorageStats();
    } catch (Throwable $exception) {
        error_log('Analytics storage stats failed: ' . $exception->getMessage());
    }
}
$ignored = analyticsIgnoredBrowser();
$geo = analyticsGeoStatus();
$diag = analyticsGeoDiagnostics();

$switch = static function (string $name, string $title, string $description, bool $checked, bool $master = false) use ($e): void {
    ?>
    <label class="admin-switch-row<?= $master ? ' is-master' : '' ?>">
 <input type="checkbox" name="<?= $e($name) ?>" value="1" role="switch"<?= $checked ? ' checked' : '' ?>>
        <span class="admin-switch-ui" aria-hidden="true"></span>
        <strong><?= $e($title) ?></strong>
        <span class="admin-switch-desc"><?= $e($description) ?></span>
    </label>
    <?php
};
$geoLabels = ['none' => 'Aucune', 'country' => 'Pays', 'region' => 'Pays + région', 'city' => 'Pays + région + ville'];
$pendingLabels = [
    'collect' => 'Mesure complète, sans cookie persistant',
    'anonymous' => 'Comptage anonyme des pages seulement',
    'none' => 'Aucune mesure',
];
$geoPill = match ($geo['source']) {
    'local' => ['is-read', 'Base locale'],
    'headers' => ['is-read', 'Cloudflare / proxy'],
    'error' => ['is-off', 'Base illisible'],
    default => ['is-off', 'Aucune source'],
};

$checks = [];
$checks[] = $diag['cloudflare']
    ? ['ok', 'Cloudflare détecté', 'Le site est bien servi via Cloudflare.']
    : ['ko', 'Cloudflare non détecté', 'Le domaine doit passer par Cloudflare (nuage orange dans la zone DNS).'];
$checks[] = $diag['country']
    ? ['ok', 'Pays reçu : ' . $e(analyticsCountryName($diag['country'])), 'En-tête <code>CF-IPCountry</code> présent.']
    : ['ko', 'Pays non reçu', 'Cloudflare › Réseau › « Géolocalisation IP » : activer.'];
$place = trim(implode(', ', array_filter([$diag['city'], $diag['region']])));
$checks[] = $place !== ''
    ? ['ok', 'Ville / région reçues : ' . $e($place), 'En-têtes <code>CF-IPCity</code> / <code>CF-Region</code> présents.']
    : ['ko', 'Ville et région non reçues', 'Cloudflare › Règles › Transformations › Managed Transforms : activer « Add visitor location headers ».'];
$checks[] = $diag['database']
    ? ['ok', 'Base locale : ' . $e((string) $geo['file']) . ($geo['built'] ? ' (' . $e($geo['built']) . ')' : ''), 'Prend le relais si Cloudflare ne fournit pas la ville.']
    : ['na', 'Base locale (facultatif)', 'Déposez un fichier <code>.mmdb</code> dans <code>content/analytics/geo/</code> pour une ville même sans Cloudflare.'];

if (!$diag['enabled']) {
    $checks = array_merge(
        [['na', 'Mode Cloudflare désactivé', 'Les en-têtes Cloudflare sont ignorés. Activez « Site derrière Cloudflare » dans les réglages une fois le site en ligne.']],
 array_slice($checks, 3)
    );
}
$geoInfo = '<strong>Comment activer la localisation</strong>'
    . '<ul><li>Réglages : activer « Site derrière Cloudflare » (en production uniquement).</li>'
    . '<li>Cloudflare › Réseau : activer <em>Géolocalisation IP</em> (pays).</li>'
    . '<li>Cloudflare › Règles › Transformations › Managed Transforms : activer <em>Add visitor location headers</em> (ville, région).</li></ul>'
    . '<p>L’adresse IP sert uniquement à déduire le lieu, puis est oubliée. Le diagnostic reflète votre requête actuelle : rechargez la page après un changement (jusqu’à quelques minutes).</p>';
$pendingInfo = '<strong>Avant que le visiteur choisisse</strong>'
    . '<ul><li><strong>Mesure complète</strong> : tout est collecté dès l’arrivée, sans cookie persistant (l’identifiant visiteur n’est posé qu’après « Tout accepter »).</li>'
    . '<li><strong>Comptage anonyme</strong> : seulement page, appareil et pays, sans identifiant.</li>'
    . '<li><strong>Aucune mesure</strong> : rien tant qu’il n’a pas accepté.</li></ul>'
    . '<p>En France, la CNIL attend un accord préalable pour les traceurs non exemptés ; les modes prudents sont les deux derniers. Un refus efface toujours la session en cours.</p>';
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper an-page">
 <div class="admin-page-heading admin-realisation-heading">
     <div>
  <a href="/admin/analytics" class="admin-back-link"><i class="fas fa-arrow-left" aria-hidden="true"></i> Audience</a>
  <span class="admin-eyebrow">Statistiques</span>
         <h1>Mesure &amp; vie privée</h1>
     </div>
        </div>

        <?php if (isset($_GET['saved'])): ?><div class="admin-notice admin-notice-success" role="status">Les réglages ont été enregistrés.</div><?php endif; ?>
        <?php if ($notice): ?><div class="admin-notice admin-notice-success" role="status"><?= $e($notice) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="admin-notice admin-notice-warning" role="alert"><?= $e($error) ?></div><?php endif; ?>

        <div class="an-settings-grid">
     <form method="post" action="/admin/analytics/settings" class="admin-realisation-form" style="max-width:none">
         <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>">
         <input type="hidden" name="action" value="save">

  <section class="admin-card admin-editor-card" aria-labelledby="set-measure">
      <div class="admin-editor-section-heading">
          <span class="admin-editor-section-icon"><i class="fas fa-power-off" aria-hidden="true"></i></span>
   <div><h2 id="set-measure">Mesure d’audience</h2><p>Active ou coupe toute la collecte.</p></div>
      </div>
      <div class="admin-switch-list">
          <?php $switch('enabled', 'Mesure activée', 'Pages vues, temps passé, scroll, clics, téléchargements, contact, 404, easter eggs.', $settings['enabled'], true); ?>
   <?php $switch('exclude_admin', 'Ignorer mon compte administrateur', 'Aucune mesure tant que vous êtes connecté à l’administration.', $settings['exclude_admin']); ?>
          <?php $switch('honor_dnt', 'Respecter « Do Not Track » / GPC', 'Les navigateurs qui envoient ce signal ne sont pas mesurés.', $settings['honor_dnt']); ?>
      </div>
  </section>

  <section class="admin-card admin-editor-card" aria-labelledby="set-cookies">
      <div class="admin-editor-section-heading">
          <span class="admin-editor-section-icon"><i class="fas fa-cookie-bite" aria-hidden="true"></i></span>
          <div><h2 id="set-cookies">Cookies <?= analyticsUiInfo($pendingInfo) ?></h2><p>Bandeau de choix et comportement avant la décision.</p></div>
      </div>
      <div class="admin-switch-list">
   <?php $switch('consent_banner', 'Bandeau de choix', 'Affiche le bandeau discret : « Tout accepter » mis en avant, refus possible.', $settings['consent_banner']); ?>
          <?php $switch('anon_on_refusal', 'Comptage anonyme après un refus', 'Page, appareil et pays comptés sans identifiant ni stockage.', $settings['anon_on_refusal']); ?>
      </div>
      <div class="admin-form-grid" style="margin-top:18px">
   <label style="grid-column:1/-1">Avant le choix du visiteur
<select name="pending_mode">
    <?php foreach ($pendingLabels as $value => $label): ?>
        <option value="<?= $e($value) ?>" <?= $settings['pending_mode'] === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
           <?php endforeach; ?>
</select>
   </label>
      </div>
         </section>

  <section class="admin-card admin-editor-card" aria-labelledby="set-geo">
      <div class="admin-editor-section-heading">
   <span class="admin-editor-section-icon"><i class="fas fa-earth-europe" aria-hidden="true"></i></span>
   <div><h2 id="set-geo">Localisation &amp; conservation</h2><p>Précision du lieu enregistré et durée de conservation.</p></div>
      </div>
      <div class="admin-form-grid">
   <label>Précision géographique
       <select name="geo_precision">
    <?php foreach ($geoLabels as $value => $label): ?>
        <option value="<?= $e($value) ?>" <?= $settings['geo_precision'] === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
    <?php endforeach; ?>
       </select>
          </label>
   <label>Conservation des données brutes (jours)
       <input type="number" name="retention_days" min="30" max="800" value="<?= (int) $settings['retention_days'] ?>">
   </label>
      </div>
      <div class="admin-switch-list" style="margin-top:18px">
          <?php $switch('cloudflare', 'Site derrière Cloudflare', 'Lit l’IP réelle et la localisation envoyées par Cloudflare. À activer en production, laisser coupé en local.', $settings['cloudflare']); ?>
   <?php $switch('auto_purge', 'Purge automatique quotidienne', 'Supprime les données brutes au-delà de la durée de conservation. Les agrégats restent.', $settings['auto_purge']); ?>
      </div>
         </section>

  <div class="admin-form-actions admin-realisation-actions">
      <span>Appliqué immédiatement.</span>
      <div><button type="submit" class="btn btn-fill"><i class="fas fa-save" aria-hidden="true"></i> Enregistrer</button></div>
  </div>
     </form>

     <div class="an-side">
  <section class="admin-card an-card" aria-labelledby="side-geo">
      <div class="an-card-head">
          <div><span class="admin-eyebrow">Diagnostic</span>
       <h2 id="side-geo">Localisation <?= analyticsUiInfo($geoInfo, 'end') ?></h2></div>
          <span class="admin-status-pill <?= $e($geoPill[0]) ?>"><?= $e($geoPill[1]) ?></span>
      </div>
      <ul class="an-check-list">
   <?php foreach ($checks as [$state, $title, $detail]): ?>
       <li class="is-<?= $state ?>">
    <i class="fas <?= $state === 'ok' ? 'fa-circle-check' : ($state === 'ko' ? 'fa-triangle-exclamation' : 'fa-minus') ?>" aria-hidden="true"></i>
    <span><strong><?= $title ?></strong><?= $detail ?></span>
       </li>
   <?php endforeach; ?>
      </ul>
         </section>

         <section class="admin-card an-card" aria-labelledby="side-browser">
      <div class="an-card-head">
          <div><span class="admin-eyebrow">Ce navigateur</span>
       <h2 id="side-browser">Exclusion <?= analyticsUiInfo('Pose un cookie technique (<code>gk_analytics_ignore</code>, 1 an) qui exclut ce navigateur des statistiques, même hors connexion admin.', 'end') ?></h2></div>
   <span class="admin-status-pill <?= $ignored ? 'is-off' : 'is-read' ?>"><?= $ignored ? 'Ignoré' : 'Mesuré' ?></span>
      </div>
      <form method="post" action="/admin/analytics/ignore-browser" class="an-actions-row" style="margin-top:0">
          <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>">
   <input type="hidden" name="return" value="/admin/analytics/settings">
   <input type="hidden" name="ignore" value="<?= $ignored ? '0' : '1' ?>">
   <button type="submit" class="btn <?= $ignored ? 'btn-fill' : 'btn-outline' ?> sm"><i class="fas <?= $ignored ? 'fa-eye' : 'fa-eye-slash' ?>" aria-hidden="true"></i> <?= $ignored ? 'Re-mesurer ce navigateur' : 'Ignorer ce navigateur' ?></button>
      </form>
         </section>

  <section class="admin-card an-card" aria-labelledby="side-db">
      <div class="an-card-head">
   <div><span class="admin-eyebrow">Base de données</span><h2 id="side-db">Stockage</h2></div>
          <span class="admin-status-pill <?= $ready ? 'is-read' : 'is-off' ?>"><?= $ready ? 'Connectée' : 'Mal configurée' ?></span>
      </div>
      <?php if (!$ready): ?>
   <p class="an-sub" style="margin:0 0 12px">Tables manquantes<?= $missing ? ' : ' . $e(implode(', ', $missing)) : '' ?>.</p>
   <p class="an-code-note">Importez <code>database.sql</code> : <code>mysql -u UTILISATEUR -p NOM_DE_LA_BASE &lt; database.sql</code></p>
      <?php else: ?>
   <?php if ($storage): ?>
<ul class="an-stat-list">
           <li>Sessions<strong><?= $e(analyticsFormatNumber($storage['analytics_sessions'])) ?></strong></li>
    <li>Événements bruts<strong><?= $e(analyticsFormatNumber($storage['analytics_events'])) ?></strong></li>
    <li>Clics de liens courts<strong><?= $e(analyticsFormatNumber($storage['analytics_campaign_clicks'])) ?></strong></li>
    <li>Plus ancienne donnée<strong><?= $storage['first_day'] ? $e(date('d/m/Y', strtotime($storage['first_day']))) : '—' ?></strong></li>
       </ul>
          <?php endif; ?>
          <div class="an-actions-row">
       <form method="post" action="/admin/analytics/settings" class="an-inline-form">
    <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>"><input type="hidden" name="action" value="rebuild">
           <button class="btn btn-outline sm" type="submit"><i class="fas fa-rotate" aria-hidden="true"></i> Recalculer les agrégats</button>
       </form>
<form method="post" action="/admin/analytics/settings" class="an-inline-form admin-delete-form" data-confirm="Supprimer maintenant les données brutes plus anciennes que <?= (int) $settings['retention_days'] ?> jours ?">
    <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>"><input type="hidden" name="action" value="purge">
    <button class="btn btn-danger sm" type="submit"><i class="fas fa-broom" aria-hidden="true"></i> Purger maintenant</button>
       </form>
   </div>
      <?php endif; ?>
         </section>
     </div>
        </div>
    </main>
</div>

<script src="/assets/js/admin-analytics.js?v=<?= @filemtime(__DIR__ . '/../../../assets/js/admin-analytics.js') ?: 1 ?>" defer></script>
