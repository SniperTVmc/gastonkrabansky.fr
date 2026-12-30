<?php

$isNew = ($bodyPage ?? '') === 'admin-projet-new' || isset($_GET['new']);
$id = trim((string) ($routeParams['id'] ?? ($_GET['id'] ?? '')));
$item = $isNew ? [
    'id' => '',
    'rank' => 0,
    'title' => '',
    'image' => '',
    'image_alt' => '',
    'tech_tags' => [],
    'stat_tags' => [],
    'summary' => '',
    'sections' => [],
] : adminLoadProjet($id);
if (!$isNew && !$item) {
    $page_not_found = true;
    return;
}

$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$jsonFlags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
$form = [
    'id' => (string) ($item['id'] ?? $id),
    'title' => (string) ($item['title'] ?? ''),
    'image' => (string) ($item['image'] ?? ''),
    'image_alt' => (string) ($item['image_alt'] ?? ''),
    'tech_tags' => implode(', ', (array) ($item['tech_tags'] ?? [])),
    'stat_tags' => implode("\n", (array) ($item['stat_tags'] ?? [])),
    'summary' => (string) ($item['summary'] ?? ''),
    'rank' => (int) ($item['rank'] ?? 0),
];
$sectionsJson = adminSectionsToJson($item['sections'] ?? []);
$linksJson = json_encode($item['links'] ?? [], $jsonFlags) ?: '[]';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['title', 'image', 'image_alt', 'tech_tags', 'stat_tags', 'summary'] as $field) {
        $form[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $form['rank'] = max(0, (int) ($_POST['rank'] ?? 0));
    $postedId = trim((string) ($_POST['id'] ?? ''));
    if ($isNew) {
        $form['id'] = $postedId;
    }
    $sectionsJson = (string) ($_POST['sections'] ?? '');
    $linksJson = (string) ($_POST['links'] ?? '');

    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La session du formulaire a expiré. Rechargez la page et recommencez.';
    } else {
        [$sections, $sectionsError] = adminParseSections($sectionsJson);
        [$links, $linksError] = adminParseProjetLinks($linksJson);
        $imageIsValid = $form['image'] === '' || preg_match('#^(/|https?://)\S+$#i', $form['image']);

        if (!adminContentIsValidId($postedId) || (!$isNew && $postedId !== $id)) {
            $error = 'Identifiant de projet invalide.';
        } elseif ($isNew && adminLoadProjet($postedId) !== null) {
            $error = 'Cet identifiant est déjà utilisé.';
        } elseif ($form['title'] === '') {
            $error = 'Le titre du projet est obligatoire.';
        } elseif (!$imageIsValid) {
            $error = 'L’image doit être un chemin commençant par / ou une URL http(s).';
        } elseif ($sectionsError !== '') {
            $error = $sectionsError;
        } elseif ($linksError !== '') {
            $error = $linksError;
        } else {
            $item['id'] = $postedId;
            $item['rank'] = $form['rank'];
            $item['title'] = $form['title'];
            $item['image'] = $form['image'];
            $item['image_alt'] = $form['image_alt'];
            $item['tech_tags'] = adminParseTagList($form['tech_tags'], true);
            $item['stat_tags'] = adminParseTagList($form['stat_tags']);
            $item['summary'] = $form['summary'];
            $item['sections'] = $sections;
            if ($links) {
                $item['links'] = $links;
            } else {
                unset($item['links']);
            }
            $item['updated_at'] = date('c');

            if (adminSaveProjet($postedId, $item)) {
                header('Location: /admin/projets?saved=1');
                exit;
            }
            $error = 'Impossible d’écrire le fichier JSON de ce projet.';
        }
    }
}
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper admin-section-editor-page">
        <div class="admin-page-heading admin-realisation-heading">
            <div>
                <a href="/admin/projets" class="admin-back-link"><i class="fas fa-arrow-left" aria-hidden="true"></i> Tous les projets</a>
                <span class="admin-eyebrow"><?= $isNew ? 'Nouvelle fiche' : 'Édition de la fiche · ' . $e($id) ?></span>
                <h1><?= $isNew ? 'Ajouter un projet' : 'Modifier le projet' ?></h1>
                <p>Modifiez les informations générales, les boutons et le contenu structuré de ce projet.</p>
            </div>
            <span class="admin-realisation-mode"><i class="fas <?= $isNew ? 'fa-circle-plus' : 'fa-pen-to-square' ?>" aria-hidden="true"></i> <?= $isNew ? 'Création' : 'Modification' ?></span>
        </div>

        <?php if ($error): ?><div class="admin-notice admin-notice-warning" role="alert"><?= $e($error) ?></div><?php endif; ?>

        <form method="post" action="<?= $e($isNew ? '/admin/projets/new' : '/admin/projets/' . rawurlencode($id)) ?>" class="admin-realisation-form">
            <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>">
            <section class="admin-card admin-editor-card">
                <div class="admin-editor-section-heading">
                    <span class="admin-editor-section-icon"><i class="fas fa-circle-info" aria-hidden="true"></i></span>
                    <div>
                        <h2>Informations générales</h2>
                        <p>Les informations principales affichées sur la carte et en tête de la fiche.</p>
                    </div>
                </div>
                <div class="admin-form-grid">
                    <label class="admin-id-field">Identifiant unique <span><?= $isNew ? 'Obligatoire · minuscules, chiffres et tirets' : 'Identifiant permanent · non modifiable' ?></span><input type="text" name="id" required pattern="[a-z0-9][a-z0-9-]*" value="<?= $e($form['id']) ?>" <?= $isNew ? '' : 'readonly' ?>></label>
                    <label class="admin-title-field">Titre <span>Obligatoire · nom affiché sur le site</span><input type="text" name="title" required value="<?= $e($form['title']) ?>"></label>
                    <label>Image <span>Facultatif · chemin commençant par /, exemple : /assets/images/projects/mon-projet.webp</span><input type="text" name="image" value="<?= $e($form['image']) ?>"></label>
                    <label>Texte alternatif de l’image <span>Facultatif · description pour l’accessibilité</span><input type="text" name="image_alt" value="<?= $e($form['image_alt']) ?>"></label>
                    <label>Technologies <span>Séparées par des virgules, exemple : PHP, HTML, CSS</span><input type="text" name="tech_tags" value="<?= $e($form['tech_tags']) ?>"></label>
                    <label>Ordre d’affichage <span>Un rang plus élevé apparaît en premier</span><input type="number" name="rank" min="0" value="<?= (int) $form['rank'] ?>"></label>
                    <label class="admin-title-field">Informations clés <span>Une par ligne · la première sert de date sur la carte (exemple : 2025 - 2026)</span><textarea name="stat_tags" rows="3"><?= $e($form['stat_tags']) ?></textarea></label>
                    <label class="admin-title-field">Résumé <span>Affiché sur la carte et en introduction · les liens s’écrivent &lt;a href='/page'&gt;texte&lt;/a&gt;</span><textarea name="summary" rows="4"><?= $e($form['summary']) ?></textarea></label>
                </div>
            </section>

            <?php
                $sectionEditorTitle = 'Sections du projet';
                $sectionEditorJson = $sectionsJson;
                require APP_ROOT . '/layouts/admin/section-editor.php';
            ?>

            <section class="admin-card admin-editor-card">
                <div class="admin-editor-section-heading">
                    <span class="admin-editor-section-icon"><i class="fas fa-link" aria-hidden="true"></i></span>
                    <div>
                        <h2>Boutons de lien</h2>
                        <p>Facultatif · boutons affichés en bas de la fiche (site, code source…).</p>
                    </div>
                </div>
                <p class="admin-editor-hint"><i class="fas fa-lightbulb" aria-hidden="true"></i> Tableau JSON d’objets avec « url » et « label » obligatoires, puis « class » (exemple : btn btn-fill), « external » (true pour ouvrir dans un nouvel onglet) et « disabled » (true pour désactiver le bouton). Laissez [] pour n’afficher aucun bouton.</p>
                <label class="admin-json-field">Code JSON des liens <span>Mode avancé</span><textarea class="admin-json-editor" name="links" rows="10" spellcheck="false"><?= $e($linksJson) ?></textarea></label>
            </section>

            <div class="admin-form-actions admin-realisation-actions">
                <span><i class="fas fa-circle-info" aria-hidden="true"></i> Les changements remplacent la fiche affichée sur le site.</span>
                <div>
                    <a href="/admin/projets" class="btn btn-outline">Annuler</a>
                    <button type="submit" class="btn btn-fill"><i class="fas fa-save" aria-hidden="true"></i> <?= $isNew ? 'Créer le projet' : 'Enregistrer les modifications' ?></button>
                </div>
            </div>
        </form>
    </main>
</div>
