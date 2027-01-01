<?php

require_once APP_ROOT . '/layouts/admin/analytics-ui.php';

$page_styles = ['/assets/css/admin-analytics.css'];
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

if (!analyticsSchemaReady()) {
    echo '<div class="admin-main-content"><main class="admin-content-wrapper an-page">' . analyticsUiNotInstalled() . '</main></div>';
    return;
}

$id = (int) ($routeParams['id'] ?? 0);
$isNew = $id === 0;
$campaign = $isNew ? null : campaignLoad($id);
if (!$isNew && $campaign === null) {
    $page_not_found = true;
    return;
}

$form = $campaign ?? [
    'name' => '', 'slug' => '', 'target_url' => '/cv', 'utm_source' => '', 'utm_medium' => '', 'utm_campaign' => '',
    'utm_term' => '', 'utm_content' => '', 'status' => 'active', 'starts_on' => '', 'ends_on' => '',
    'goal_metric' => '', 'goal_target' => '', 'notes' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'La session du formulaire a expiré. Rechargez la page et recommencez.';
 $form = array_merge($form, array_map(static fn($v) => is_string($v) ? $v : '', $_POST));
    } else {
 [$data, $errors] = campaignNormalize($_POST, $campaign);
        $form = array_merge($form, array_map(static fn($v) => $v ?? '', $data));
        if (!$errors) {
     try {
         $savedId = campaignSave($data, $isNew ? null : $id);
         header('Location: /admin/analytics/campaigns/' . $savedId . '?saved=1');
         exit;
     } catch (Throwable $exception) {
         error_log('Campaign save failed: ' . $exception->getMessage());
  $errors[] = 'Impossible d’enregistrer la campagne.';
     }
 }
    }
}

$statuses = campaignStatuses();
$goals = (array) analyticsConfig('goal_metrics');
$presets = campaignChannelPresets();
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper admin-section-editor-page">
        <div class="admin-page-heading admin-realisation-heading">
     <div>
         <a href="<?= $isNew ? '/admin/analytics/campaigns' : '/admin/analytics/campaigns/' . $id ?>" class="admin-back-link"><i class="fas fa-arrow-left" aria-hidden="true"></i> <?= $isNew ? 'Toutes les campagnes' : 'Résultats de la campagne' ?></a>
         <span class="admin-eyebrow"><?= $isNew ? 'Nouvelle campagne' : 'Édition · ' . $e($form['slug']) ?></span>
         <h1><?= $isNew ? 'Créer une campagne' : 'Modifier la campagne' ?></h1>
  <p>Un lien court, des paramètres UTM et un QR code sont générés automatiquement à partir de ces informations.</p>
     </div>
     <span class="admin-realisation-mode"><i class="fas <?= $isNew ? 'fa-circle-plus' : 'fa-pen-to-square' ?>" aria-hidden="true"></i> <?= $isNew ? 'Création' : 'Modification' ?></span>
 </div>

        <?php foreach ($errors as $message): ?>
     <div class="admin-notice admin-notice-warning" role="alert"><?= $e($message) ?></div>
        <?php endforeach; ?>

 <form method="post" action="<?= $isNew ? '/admin/analytics/campaigns/new' : '/admin/analytics/campaigns/' . $id . '/edit' ?>"
       class="admin-realisation-form" data-utm-builder data-base="<?= $e(analyticsBaseUrl()) ?>">
     <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>">

     <section class="admin-card admin-editor-card">
         <div class="admin-editor-section-heading">
      <span class="admin-editor-section-icon"><i class="fas fa-circle-info" aria-hidden="true"></i></span>
      <div><h2>Informations générales</h2><p>Nom interne, destination et période de diffusion.</p></div>
         </div>
  <div class="admin-form-grid">
      <label class="admin-title-field">Nom de la campagne <span>Obligatoire · visible uniquement dans l’administration</span>
          <input type="text" name="name" required maxlength="120" value="<?= $e($form['name']) ?>" placeholder="Candidature alternance — LinkedIn">
      </label>
      <label>Slug du lien court <span>Obligatoire · le lien sera /go/<em>slug</em></span>
          <input type="text" name="slug" required maxlength="80" pattern="[a-z0-9][a-z0-9-]*" value="<?= $e($form['slug']) ?>" placeholder="linkedin-cv">
      </label>
      <label>Destination <span>Chemin du site (/cv, /projets/…) ou URL de ce domaine</span>
   <input type="text" name="target_url" required maxlength="512" value="<?= $e($form['target_url']) ?>" placeholder="/cv">
      </label>
      <label>Statut <span>Seules les campagnes « Active » redirigent et comptent les clics</span>
          <select name="status">
       <?php foreach ($statuses as $value => $label): ?>
    <option value="<?= $e($value) ?>" <?= $form['status'] === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
       <?php endforeach; ?>
   </select>
      </label>
      <label>Début <span>Facultatif</span><input type="date" name="starts_on" value="<?= $e($form['starts_on'] ?? '') ?>"></label>
      <label>Fin <span>Facultatif · ensuite, le lien renvoie vers l’accueil</span><input type="date" name="ends_on" value="<?= $e($form['ends_on'] ?? '') ?>"></label>
  </div>
     </section>

     <section class="admin-card admin-editor-card">
  <div class="admin-editor-section-heading">
      <span class="admin-editor-section-icon"><i class="fas fa-tags" aria-hidden="true"></i></span>
      <div><h2>Paramètres UTM</h2><p>Un clic sur un canal remplit source et média ; la campagne UTM suit le slug.</p></div>
  </div>
         <div class="admin-form-grid">
      <div class="an-presets" role="group" aria-label="Canaux prédéfinis">
   <?php foreach ($presets as $key => [$label, $source, $medium]): ?>
       <button type="button" class="an-preset" data-utm-preset="<?= $e($key) ?>" data-source="<?= $e($source) ?>" data-medium="<?= $e($medium) ?>"><?= $e($label) ?></button>
   <?php endforeach; ?>
      </div>
      <label>utm_source <span>Obligatoire · d’où vient le visiteur</span><input type="text" name="utm_source" required maxlength="80" value="<?= $e($form['utm_source']) ?>"></label>
      <label>utm_medium <span>Obligatoire · type de canal</span><input type="text" name="utm_medium" required maxlength="80" value="<?= $e($form['utm_medium']) ?>"></label>
      <label>utm_campaign <span>Identifiant unique de la campagne</span><input type="text" name="utm_campaign" maxlength="120" value="<?= $e($form['utm_campaign']) ?>"></label>
      <label>utm_content <span>Facultatif · variante (bouton, visuel…)</span><input type="text" name="utm_content" maxlength="120" value="<?= $e($form['utm_content'] ?? '') ?>"></label>
      <label>utm_term <span>Facultatif · mot-clé</span><input type="text" name="utm_term" maxlength="120" value="<?= $e($form['utm_term'] ?? '') ?>"></label>

      <div class="an-utm-preview">
          <small>Lien suivi (UTM)</small>
   <div class="an-copy">
       <output data-utm-preview id="utm-preview"></output>
       <button type="button" class="btn btn-outline sm" data-copy="#utm-preview"><i class="fas fa-copy" aria-hidden="true"></i> Copier</button>
   </div>
          <small style="margin-top:12px">Lien court (à partager, QR code)</small>
          <div class="an-copy">
       <output data-short-preview id="short-preview"></output>
       <button type="button" class="btn btn-outline sm" data-copy="#short-preview"><i class="fas fa-copy" aria-hidden="true"></i> Copier</button>
          </div>
      </div>
  </div>
     </section>

     <section class="admin-card admin-editor-card">
  <div class="admin-editor-section-heading">
      <span class="admin-editor-section-icon"><i class="fas fa-bullseye" aria-hidden="true"></i></span>
      <div><h2>Objectif et notes</h2><p>Facultatif : une jauge de progression apparaîtra sur la page de résultats.</p></div>
         </div>
  <div class="admin-form-grid">
      <label>Objectif <span>Métrique à atteindre</span>
   <select name="goal_metric">
       <option value="">Aucun objectif</option>
       <?php foreach ($goals as $value => $label): ?>
    <option value="<?= $e($value) ?>" <?= ($form['goal_metric'] ?? '') === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
<?php endforeach; ?>
          </select>
      </label>
      <label>Cible <span>Nombre à atteindre sur la période affichée</span><input type="number" name="goal_target" min="1" max="10000000" value="<?= $e($form['goal_target'] ?? '') ?>"></label>
      <label class="admin-title-field">Notes <span>Facultatif · 500 caractères</span><textarea name="notes" rows="3" maxlength="500"><?= $e($form['notes'] ?? '') ?></textarea></label>
  </div>
     </section>

     <div class="admin-form-actions admin-realisation-actions">
  <span><?= analyticsUiInfo('Modifier le slug change l’adresse du lien court et du QR code : les liens déjà diffusés ne fonctionneront plus.') ?></span>
         <div>
      <a class="btn btn-outline" href="/admin/analytics/campaigns">Annuler</a>
      <button type="submit" class="btn btn-fill"><i class="fas fa-save" aria-hidden="true"></i> Enregistrer la campagne</button>
         </div>
     </div>
 </form>
    </main>
</div>

<script src="/assets/js/admin-analytics.js?v=<?= @filemtime(__DIR__ . '/../../../../assets/js/admin-analytics.js') ?: 1 ?>" defer></script>
