<?php

$page_styles = ['/assets/css/admin-easter.css'];
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$settings = easterSettings();
$saved = isset($_GET['saved']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted = ['volume' => $_POST['volume'] ?? $settings['volume']];
    foreach (easterBooleanSettings() as $key) {
        $posted[$key] = isset($_POST[$key]);
    }

    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La session du formulaire a expiré. Rechargez la page et recommencez.';
 $settings = array_merge($settings, easterNormalizeSettings($posted));
    } elseif (easterSaveSettings($posted)) {
 header('Location: /admin/easter-egg?saved=1');
 exit;
    } else {
 $error = 'Impossible d’écrire le fichier de réglages.';
        $settings = array_merge($settings, easterNormalizeSettings($posted));
    }
}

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
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper">
        <div class="admin-page-heading admin-realisation-heading">
     <div>
         <span class="admin-eyebrow">Easter egg</span>
         <h1>Réglages</h1>
         <p>Activez, désactivez ou personnalisez les éléments cachés du site.</p>
     </div>
     <span class="admin-status-pill admin-easter-status <?= $settings['enabled'] ? 'is-read' : 'is-off' ?>" data-easter-status>
  <i class="fas <?= $settings['enabled'] ? 'fa-circle-check' : 'fa-circle-xmark' ?>" aria-hidden="true"></i>
         <?= $settings['enabled'] ? 'Actif' : 'Désactivé' ?>
            </span>
        </div>

        <?php if ($saved): ?>
            <div class="admin-notice admin-notice-success" role="status">Les réglages ont été enregistrés.</div>
 <?php endif; ?>
        <?php if ($error): ?>
     <div class="admin-notice admin-notice-warning" role="alert"><?= $e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="/admin/easter-egg" class="admin-realisation-form" data-easter-settings>
     <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>">

     <section class="admin-card admin-editor-card">
         <div class="admin-editor-section-heading">
      <span class="admin-editor-section-icon"><i class="fas fa-power-off" aria-hidden="true"></i></span>
      <div>
          <h2>Interrupteur général</h2>
   <p>Coupe tout d’un coup, sans perdre vos autres réglages.</p>
      </div>
         </div>
  <div class="admin-switch-list">
      <?php $switch('enabled', 'Easter egg activé', 'Désactivé : la page /firefly renvoie une erreur 404, et la luciole dorée, le papillon de défilement et le message de la console disparaissent.', $settings['enabled'], true); ?>
         </div>
     </section>

     <div class="admin-easter-dependent" data-easter-dependent>
  <section class="admin-card admin-editor-card">
      <div class="admin-editor-section-heading">
   <span class="admin-editor-section-icon"><i class="fas fa-house" aria-hidden="true"></i></span>
   <div>
       <h2>Page d’accueil</h2>
       <p>Ce que les visiteurs peuvent remarquer sans le savoir.</p>
   </div>
      </div>
      <div class="admin-switch-list">
          <?php $switch('hero_firefly', 'Luciole dorée cachée', 'La luciole qui se promène autour du texte principal. Un clic dessus ouvre la page secrète.', $settings['hero_firefly']); ?>
          <?php $switch('scroll_trail', 'Papillon de défilement', 'Le tracé et le papillon (le tatouage) qui font office de barre de défilement sur les écrans larges.', $settings['scroll_trail']); ?>
   <?php $switch('console_message', 'Message dans la console', 'Les deux phrases dorées affichées dans la console du navigateur (touche F12).', $settings['console_message']); ?>
      </div>
         </section>

  <section class="admin-card admin-editor-card">
      <div class="admin-editor-section-heading">
   <span class="admin-editor-section-icon"><i class="fas fa-book-open" aria-hidden="true"></i></span>
          <div>
       <h2>Page cachée</h2>
       <p>Le décor, le son et les lucioles de la page /firefly. Le texte du journal se modifie dans l’onglet « Journal ».</p>
   </div>
      </div>
      <div class="admin-switch-list">
          <?php $switch('sound', 'Ambiance sonore', 'La musique d’ambiance, lancée quand le visiteur ouvre le journal. Un bouton lui permet de la couper.', $settings['sound']); ?>
          <label class="admin-range-row" data-volume-row>
<div class="admin-range-head">
    <strong>Volume</strong>
    <span class="admin-range-value" data-volume-value><?= (int) $settings['volume'] ?> %</span>
       </div>
       <input type="range" name="volume" min="0" max="100" step="5" value="<?= (int) $settings['volume'] ?>">
   </label>
   <?php $switch('ambient_fireflies', 'Lucioles qui suivent le curseur', 'Les petites lumières dorées qui flottent devant le décor.', $settings['ambient_fireflies']); ?>
          <?php $switch('parallax', 'Décor animé', 'Les trois couches du décor bougent doucement avec la souris.', $settings['parallax']); ?>
      </div>
         </section>
     </div>

     <div class="admin-form-actions admin-realisation-actions">
         <span><i class="fas fa-circle-info" aria-hidden="true"></i> Les changements s’appliquent immédiatement sur le site.</span>
  <div>
      <a href="/firefly" class="btn btn-outline" target="_blank" rel="noopener"><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i> Voir la page cachée</a>
      <button type="submit" class="btn btn-fill"><i class="fas fa-save" aria-hidden="true"></i> Enregistrer les réglages</button>
         </div>
     </div>
 </form>
    </main>
</div>

<script src="/assets/js/admin-easter.js?v=<?= @filemtime(__DIR__ . '/../../../assets/js/admin-easter.js') ?: 1 ?>" defer></script>
