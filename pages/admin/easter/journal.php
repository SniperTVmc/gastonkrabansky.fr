<?php

$page_styles = ['/assets/css/admin-easter.css'];
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$types = easterPageTypes();
$journal = easterLoadJournal();
$saved = isset($_GET['saved']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted = [
        'title' => $_POST['title'] ?? '',
        'pages' => is_array($_POST['pages'] ?? null) ? $_POST['pages'] : [],
    ];

    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
 $error = 'La session du formulaire a expiré. Rechargez la page et recommencez.';
        $journal = easterNormalizeJournal($posted);
    } elseif (easterSaveJournal($posted)) {
        header('Location: /admin/easter-egg/journal?saved=1');
 exit;
    } else {
 $error = 'Impossible d’écrire le fichier du journal.';
        $journal = easterNormalizeJournal($posted);
    }
}

$tools = static function (array $buttons): void {
    ?>
    <div class="admin-section-markdown-tools">
 <?php foreach ($buttons as [$attribute, $value, $label, $title]): ?>
            <button type="button" data-<?= $attribute ?>="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></button>
        <?php endforeach; ?>
    </div>
    <?php
};

$wrapTools = [['wrap', '~~', 'Barrer', 'Rature à la main : le texte reste lisible dessous'], ['wrap', '**', 'Souligner', 'Soulignement']];
$listTools = array_merge([['prefix', '[x] ', 'Cochée', 'Case cochée'], ['prefix', '[ ] ', 'À faire', 'Case vide']], $wrapTools);

$renderPage = static function ($index, array $page) use ($e, $types, $tools, $wrapTools, $listTools): void {
    $type = (string) ($page['type'] ?? 'entry');
    ?>
    <article class="admin-section-editor-card admin-journal-page" data-journal-page data-type="<?= $e($type) ?>">
 <div class="admin-section-editor-card-header">
     <h3><span data-journal-num>Page</span><small data-journal-side></small></h3>
            <div class="admin-section-editor-actions">
         <select name="pages[<?= $e($index) ?>][type]" data-key="type" aria-label="Type de page">
      <?php foreach ($types as $value => $label): ?>
          <option value="<?= $e($value) ?>"<?= $value === $type ? ' selected' : '' ?>><?= $e($label) ?></option>
      <?php endforeach; ?>
  </select>
         <button type="button" class="btn btn-outline sm" data-journal-action="up" title="Monter" aria-label="Monter la page"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>
         <button type="button" class="btn btn-outline sm" data-journal-action="down" title="Descendre" aria-label="Descendre la page"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>
         <button type="button" class="btn btn-outline sm" data-journal-action="duplicate" title="Dupliquer" aria-label="Dupliquer la page"><i class="fas fa-copy" aria-hidden="true"></i></button>
         <button type="button" class="btn btn-danger sm" data-journal-action="delete" title="Supprimer" aria-label="Supprimer la page"><i class="fas fa-trash" aria-hidden="true"></i></button>
     </div>
 </div>

        <div class="admin-section-editor-fields">
     <label class="admin-section-field" data-field="date">Date ou repère
         <input type="text" name="pages[<?= $e($index) ?>][date]" data-key="date" maxlength="60" placeholder="Jour 1" value="<?= $e($page['date'] ?? '') ?>">
     </label>
     <label class="admin-section-field" data-field="title">Titre
  <input type="text" name="pages[<?= $e($index) ?>][title]" data-key="title" maxlength="80" placeholder="SERVEUR MINECRAFT" value="<?= $e($page['title'] ?? '') ?>">
            </label>
     <label class="admin-section-field admin-section-field-wide" data-field="body">Texte
  <?php $tools($wrapTools); ?>
         <textarea name="pages[<?= $e($index) ?>][body]" data-key="body" rows="6"><?= $e(implode("\n", $page['body'] ?? [])) ?></textarea>
         <small class="admin-field-help">Une ligne = un paragraphe. Une ligne vide = une ligne blanche dans le carnet.</small>
            </label>
     <label class="admin-section-field admin-section-field-wide" data-field="list">Liste
  <?php $tools($listTools); ?>
         <textarea name="pages[<?= $e($index) ?>][list]" data-key="list" rows="5"><?= $e(implode("\n", $page['list'] ?? [])) ?></textarea>
         <small class="admin-field-help">Une ligne = un élément. Commencez par [x] pour une case cochée ou [ ] pour une case vide.</small>
     </label>
     <label class="admin-section-field admin-section-field-wide" data-field="note">Note au stylo bleu
         <?php $tools($wrapTools); ?>
  <input type="text" name="pages[<?= $e($index) ?>][note]" data-key="note" maxlength="200" placeholder="(j’étais petit, pas de jugement)" value="<?= $e($page['note'] ?? '') ?>">
            </label>
        </div>

 <p class="admin-journal-info admin-journal-info-empty"><i class="fas fa-file" aria-hidden="true"></i> Cette page restera blanche dans le carnet.</p>
        <p class="admin-journal-info admin-journal-info-tattoo"><i class="fas fa-circle-info" aria-hidden="true"></i> Le tatouage est dessiné sur cette page. Le texte (facultatif) s’écrit en dessous.</p>

        <div class="admin-journal-page-foot">
     <span data-journal-words></span>
        </div>
    </article>
    <?php
};
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper admin-section-editor-page">
 <div class="admin-page-heading admin-realisation-heading">
     <div>
  <span class="admin-eyebrow">Easter egg</span>
  <h1>Journal</h1>
  <p>Le texte du carnet de la page cachée : couverture, pages, listes et notes.</p>
     </div>
     <a class="btn btn-outline" href="/firefly" target="_blank" rel="noopener"><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i> Voir la page cachée</a>
        </div>

 <?php if ($saved): ?>
     <div class="admin-notice admin-notice-success" role="status">Le journal a été enregistré.</div>
        <?php endif; ?>
 <?php if ($error): ?>
     <div class="admin-notice admin-notice-warning" role="alert"><?= $e($error) ?></div>
 <?php endif; ?>
        <?php if (!easterEnabled()): ?>
     <div class="admin-notice admin-notice-warning" role="status">L’easter egg est actuellement désactivé : le journal n’est pas visible sur le site. <a href="/admin/easter-egg">Ouvrir les réglages</a></div>
 <?php endif; ?>

 <form method="post" action="/admin/easter-egg/journal" class="admin-journal-form" data-journal-form>
     <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>">

     <section class="admin-card admin-editor-card">
         <div class="admin-editor-section-heading">
      <span class="admin-editor-section-icon"><i class="fas fa-book" aria-hidden="true"></i></span>
      <div>
          <h2>Couverture</h2>
   <p>Le titre s’affiche en blanc, à la main, sur la couverture. La quatrième de couverture ne contient que le logo doré.</p>
      </div>
  </div>
         <div class="admin-form-grid">
      <label class="admin-title-field">Titre du journal <span>Obligatoire · 60 caractères maximum</span>
   <input type="text" name="title" required maxlength="60" value="<?= $e($journal['title']) ?>">
      </label>
  </div>
     </section>

            <section class="admin-card admin-editor-card">
  <div class="admin-editor-section-heading">
      <span class="admin-editor-section-icon"><i class="fas fa-pen-nib" aria-hidden="true"></i></span>
      <div>
          <h2>Pages</h2>
          <p>Les pages s’affichent deux par deux, comme dans un vrai carnet : page 1 à gauche, page 2 à droite, et ainsi de suite.</p>
      </div>
         </div>
  <p class="admin-editor-hint"><i class="fas fa-lightbulb" aria-hidden="true"></i> Pour barrer un mot, entourez-le de ~~ (par exemple ~~touche pas~~) : il reste lisible sous le trait. Pour souligner, entourez-le de ** (par exemple **important**). Les boutons « Barrer » et « Souligner » le font à votre place sur le texte sélectionné. Visez environ 60 mots par page, sinon la fin risque d’être coupée. Les types « Page vide » et « Page avec le tatouage » permettent d’aérer le carnet.</p>

         <div class="admin-journal-toolbar">
      <span class="admin-journal-summary" data-journal-summary></span>
      <button type="button" class="btn btn-outline sm" data-journal-add><i class="fas fa-plus" aria-hidden="true"></i> Ajouter une page</button>
         </div>

         <div class="admin-journal-pages" data-journal-pages data-max="<?= easterMaxPages() ?>">
      <?php foreach ($journal['pages'] as $index => $page): ?>
   <?php $renderPage($index, $page); ?>
      <?php endforeach; ?>
  </div>
         <p class="admin-section-editor-empty" data-journal-none hidden>Aucune page pour le moment. Le carnet n’aura que sa couverture.</p>

  <div class="admin-journal-toolbar admin-journal-toolbar-bottom">
      <button type="button" class="btn btn-outline sm" data-journal-add><i class="fas fa-plus" aria-hidden="true"></i> Ajouter une page</button>
  </div>
     </section>

            <template id="journal-page-template">
  <?php $renderPage('__i__', ['type' => 'entry']); ?>
     </template>

     <div class="admin-form-actions admin-realisation-actions">
  <span><i class="fas fa-circle-info" aria-hidden="true"></i> Les changements remplacent le journal affiché sur le site.</span>
  <div>
      <a href="/admin/easter-egg" class="btn btn-outline">Réglages</a>
      <button type="submit" class="btn btn-fill"><i class="fas fa-save" aria-hidden="true"></i> Enregistrer le journal</button>
  </div>
            </div>
 </form>
    </main>
</div>

<script src="/assets/js/admin-easter.js?v=<?= @filemtime(__DIR__ . '/../../../assets/js/admin-easter.js') ?: 1 ?>" defer></script>
