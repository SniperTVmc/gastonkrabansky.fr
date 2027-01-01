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

$duplicateSource = null;
if ($isNew && $_SERVER['REQUEST_METHOD'] !== 'POST' && (int) ($_GET['duplicate'] ?? 0) > 0) {
    $duplicateSource = campaignLoad((int) $_GET['duplicate']);
    if ($duplicateSource !== null) {
 $form = campaignDuplicateForm($duplicateSource);
    }
}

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
$groups = campaignChannelGroups();
[$activeGroup, $activeChannel] = campaignFindChannel((string) $form['utm_source'], (string) $form['utm_medium']) ?? [array_key_first($groups), ''];
$hasAdvanced = ($form['utm_term'] ?? '') !== '' || ($form['utm_content'] ?? '') !== ''
    || (($form['utm_campaign'] ?? '') !== '' && $form['utm_campaign'] !== $form['slug']);
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper admin-section-editor-page">
 <div class="admin-page-heading admin-realisation-heading">
     <div>
         <a href="<?= $isNew ? '/admin/analytics/campaigns' : '/admin/analytics/campaigns/' . $id ?>" class="admin-back-link"><i class="fas fa-arrow-left" aria-hidden="true"></i> <?= $isNew ? 'Toutes les campagnes' : 'Résultats de la campagne' ?></a>
  <span class="admin-eyebrow"><?= $duplicateSource ? 'Duplication' : ($isNew ? 'Nouvelle campagne' : 'Édition · ' . $e($form['slug'])) ?></span>
  <h1><?= $duplicateSource ? 'Dupliquer une campagne' : ($isNew ? 'Créer une campagne' : 'Modifier la campagne') ?></h1>
  <p>Une campagne, c’est un lien que vous partagez à un endroit précis (un post, un CV, une carte de visite…) pour savoir combien de visiteurs il vous amène et ce qu’ils font ensuite.</p>
     </div>
     <span class="admin-realisation-mode"><i class="fas <?= $duplicateSource ? 'fa-clone' : ($isNew ? 'fa-circle-plus' : 'fa-pen-to-square') ?>" aria-hidden="true"></i> <?= $duplicateSource ? 'Copie' : ($isNew ? 'Création' : 'Modification') ?></span>
 </div>

        <?php if ($duplicateSource): ?>
     <div class="admin-notice admin-notice-success" role="status">
  Copie de « <?= $e($duplicateSource['name']) ?> ». Le lien court a été renommé en <code>/go/<?= $e($form['slug']) ?></code> (chaque lien doit être unique) et la campagne est en brouillon : vérifiez le nom, le canal et le statut avant d’enregistrer.
     </div>
        <?php endif; ?>

        <?php foreach ($errors as $message): ?>
     <div class="admin-notice admin-notice-warning" role="alert"><?= $e($message) ?></div>
 <?php endforeach; ?>

 <form method="post" action="<?= $isNew ? '/admin/analytics/campaigns/new' : '/admin/analytics/campaigns/' . $id . '/edit' ?>"
       class="admin-realisation-form" data-utm-builder data-base="<?= $e(analyticsBaseUrl()) ?>">
     <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>">

     <!-- 1. Identité et destination -->
     <section class="admin-card admin-editor-card">
  <div class="admin-editor-section-heading">
      <span class="admin-editor-section-icon"><i class="fas fa-circle-info" aria-hidden="true"></i></span>
      <div>
   <h2>Informations générales</h2>
   <p>Cette partie définit l’identité de la campagne : comment vous la retrouvez dans l’administration, l’adresse courte que vous partagez, la page du site sur laquelle arrive le visiteur et la période pendant laquelle le lien est actif.</p>
      </div>
  </div>
  <div class="admin-form-grid">
      <label class="admin-title-field">Nom de la campagne <span>Obligatoire · sert uniquement à la reconnaître dans l’administration, jamais affiché aux visiteurs</span>
   <input type="text" name="name" required maxlength="120" value="<?= $e($form['name']) ?>" placeholder="Candidature alternance — LinkedIn">
      </label>
      <label>Lien court <span>Obligatoire · l’adresse à partager, sous la forme /go/<em>slug</em> ; elle sert aussi au QR code</span>
          <input type="text" name="slug" required maxlength="80" pattern="[a-z0-9][a-z0-9-]*" value="<?= $e($form['slug']) ?>" placeholder="linkedin-cv">
      </label>
      <label>Destination <span>La page du site où le visiteur arrive après avoir cliqué (/cv, /projets/…)</span>
   <input type="text" name="target_url" required maxlength="512" value="<?= $e($form['target_url']) ?>" placeholder="/cv">
      </label>
      <label>Statut <span>Seule une campagne active redirige vers la destination et compte les clics</span>
   <select name="status">
       <?php foreach ($statuses as $value => $label): ?>
    <option value="<?= $e($value) ?>" <?= $form['status'] === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
       <?php endforeach; ?>
   </select>
      </label>
      <label>Début <span>Facultatif · avant cette date, le lien n’est pas encore actif</span><input type="date" name="starts_on" value="<?= $e($form['starts_on'] ?? '') ?>"></label>
      <label>Fin <span>Facultatif · après cette date, le lien renvoie vers l’accueil sans compter de clic</span><input type="date" name="ends_on" value="<?= $e($form['ends_on'] ?? '') ?>"></label>
  </div>
     </section>

     <!-- 2. Canal -->
     <section class="admin-card admin-editor-card">
  <div class="admin-editor-section-heading">
      <span class="admin-editor-section-icon"><i class="fas fa-tags" aria-hidden="true"></i></span>
      <div>
          <h2>Canal de diffusion</h2>
   <p>Indique où le lien sera publié. Ces informations (les paramètres UTM) sont ajoutées au lien et permettent aux statistiques de savoir d’où vient chaque visiteur, puis de comparer les canaux entre eux.</p>
      </div>
  </div>
         <div class="admin-form-grid">
      <div class="an-channel-picker" data-channel-picker>
   <div class="an-channel-groups" role="tablist" aria-label="Catégories de canaux">
<?php foreach ($groups as $groupKey => $group): ?>
    <button type="button" role="tab" class="an-channel-group<?= $groupKey === $activeGroup ? ' is-active' : '' ?>"
     id="channel-tab-<?= $e($groupKey) ?>" aria-controls="channel-panel-<?= $e($groupKey) ?>"
     aria-selected="<?= $groupKey === $activeGroup ? 'true' : 'false' ?>" data-channel-group="<?= $e($groupKey) ?>">
        <i class="fas <?= $e($group['icon']) ?>" aria-hidden="true"></i> <?= $e($group['label']) ?>
    </button>
       <?php endforeach; ?>
   </div>
          <?php foreach ($groups as $groupKey => $group): ?>
       <div class="an-channel-panel" role="tabpanel" id="channel-panel-<?= $e($groupKey) ?>" aria-labelledby="channel-tab-<?= $e($groupKey) ?>"
     data-channel-panel="<?= $e($groupKey) ?>" <?= $groupKey === $activeGroup ? '' : 'hidden' ?>>
    <p class="an-channel-hint"><?= $e($group['hint']) ?></p>
    <div class="an-presets" role="group" aria-label="<?= $e($group['label']) ?>">
        <?php foreach ($group['channels'] as $channelKey => [$label, $source, $medium, $suggestedName]): ?>
     <button type="button" class="an-preset<?= $channelKey === $activeChannel ? ' is-active' : '' ?><?= $source === '' ? ' is-free' : '' ?>"
      data-utm-preset="<?= $e($channelKey) ?>" data-source="<?= $e($source) ?>" data-medium="<?= $e($medium) ?>"
      data-name="<?= $e($suggestedName) ?>">
  <?php if ($source === ''): ?><i class="fas fa-pen" aria-hidden="true"></i> <?php endif; ?><?= $e($label) ?>
     </button>
        <?php endforeach; ?>
    </div>
       </div>
   <?php endforeach; ?>
      </div>

      <label>Source <small class="an-field-code">utm_source</small> <span>Obligatoire · le site ou le support précis (linkedin, cv, carte-visite…)</span><input type="text" name="utm_source" required maxlength="80" value="<?= $e($form['utm_source']) ?>"></label>
      <label>Média <small class="an-field-code">utm_medium</small> <span>Obligatoire · la famille du canal (social, email, print…), pour regrouper les sources similaires</span><input type="text" name="utm_medium" required maxlength="80" value="<?= $e($form['utm_medium']) ?>"></label>

      <details class="an-advanced"<?= $hasAdvanced ? ' open' : '' ?>>
          <summary>Paramètres avancés <span>facultatifs</span></summary>
   <div class="admin-form-grid">
       <label>Identifiant de campagne <small class="an-field-code">utm_campaign</small> <span>Regroupe plusieurs liens sous une même opération ; reprend le lien court par défaut</span><input type="text" name="utm_campaign" maxlength="120" value="<?= $e($form['utm_campaign']) ?>"></label>
<label>Variante <small class="an-field-code">utm_content</small> <span>Distingue deux versions d’un même lien (bouton vs image, post A vs post B)</span><input type="text" name="utm_content" maxlength="120" value="<?= $e($form['utm_content'] ?? '') ?>"></label>
       <label>Mot-clé <small class="an-field-code">utm_term</small> <span>Surtout utile pour la publicité payante ; rarement nécessaire ici</span><input type="text" name="utm_term" maxlength="120" value="<?= $e($form['utm_term'] ?? '') ?>"></label>
   </div>
      </details>

      <div class="an-utm-preview">
   <small>Aperçu · lien court (à partager, QR code)</small>
   <div class="an-copy">
       <output data-short-preview id="short-preview"></output>
<button type="button" class="btn btn-outline sm" data-copy="#short-preview"><i class="fas fa-copy" aria-hidden="true"></i> Copier</button>
          </div>
   <small style="margin-top:12px">Aperçu · lien complet avec paramètres UTM</small>
   <div class="an-copy">
       <output data-utm-preview id="utm-preview"></output>
       <button type="button" class="btn btn-outline sm" data-copy="#utm-preview"><i class="fas fa-copy" aria-hidden="true"></i> Copier</button>
   </div>
      </div>
  </div>
     </section>

     <!-- 3. Objectif -->
     <section class="admin-card admin-editor-card">
  <div class="admin-editor-section-heading">
      <span class="admin-editor-section-icon"><i class="fas fa-bullseye" aria-hidden="true"></i></span>
      <div>
          <h2>Objectif et notes</h2>
   <p>Facultatif. Un objectif chiffré permet de juger d’un coup d’œil si la campagne fonctionne : une jauge de progression s’affiche sur sa page de résultats. Les notes sont un pense-bête privé (contexte, personne contactée, idée à tester…).</p>
      </div>
         </div>
  <div class="admin-form-grid">
      <label>Objectif <span>Ce que vous cherchez à obtenir avec ce lien</span>
   <select name="goal_metric">
       <option value="">Aucun objectif</option>
       <?php foreach ($goals as $value => $label): ?>
    <option value="<?= $e($value) ?>" <?= ($form['goal_metric'] ?? '') === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
<?php endforeach; ?>
          </select>
      </label>
      <label>Cible <span>Le nombre à atteindre, comparé à la période affichée dans les résultats</span><input type="number" name="goal_target" min="1" max="10000000" value="<?= $e($form['goal_target'] ?? '') ?>"></label>
      <label class="admin-title-field">Notes <span>Facultatif · 500 caractères, visibles uniquement par vous</span><textarea name="notes" rows="3" maxlength="500"><?= $e($form['notes'] ?? '') ?></textarea></label>
  </div>
     </section>

     <div class="admin-form-actions admin-realisation-actions">
  <span><?= analyticsUiInfo('Modifier le lien court change l’adresse partagée et le QR code : les liens déjà diffusés ne fonctionneront plus.') ?></span>
         <div>
      <a class="btn btn-outline" href="<?= $isNew ? '/admin/analytics/campaigns' : '/admin/analytics/campaigns/' . $id ?>">Annuler</a>
      <button type="submit" class="btn btn-fill"><i class="fas fa-save" aria-hidden="true"></i> <?= $duplicateSource ? 'Créer la copie' : 'Enregistrer la campagne' ?></button>
  </div>
     </div>
 </form>
    </main>
</div>

<script src="/assets/js/admin-analytics.js?v=<?= @filemtime(__DIR__ . '/../../../../assets/js/admin-analytics.js') ?: 1 ?>" defer></script>
