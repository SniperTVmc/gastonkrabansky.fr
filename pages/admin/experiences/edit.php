<?php

$categories = adminExperienceCategories();
$isNew = ($bodyPage ?? '') === 'admin-experience-new' || isset($_GET['new']);
$id = trim((string) ($routeParams['id'] ?? ($_GET['id'] ?? '')));
$requestedCategory = (string) ($_GET['type'] ?? 'work');
$item = $isNew ? [
    'id' => '',
    'category' => isset($categories[$requestedCategory]) ? $requestedCategory : 'work',
    'rank' => 0,
    'title' => '',
    'meta' => ['period' => '', 'location' => ''],
    'summary' => '',
    'sections' => [],
] : adminLoadExperience($id);
if (!$isNew && !$item) {
    $page_not_found = true;
    return;
}

$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$previousCategory = $isNew ? null : (string) $item['category'];
$form = [
    'id' => (string) ($item['id'] ?? $id),
    'category' => (string) ($item['category'] ?? 'work'),
    'title' => (string) ($item['title'] ?? ''),
    'period' => (string) ($item['meta']['period'] ?? ''),
    'location' => (string) ($item['meta']['location'] ?? ''),
    'summary' => (string) ($item['summary'] ?? ''),
    'rank' => (int) ($item['rank'] ?? 0),
];
$sectionsJson = adminSectionsToJson($item['sections'] ?? []);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['category', 'title', 'period', 'location', 'summary'] as $field) {
        $form[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $form['rank'] = max(0, (int) ($_POST['rank'] ?? 0));
    $postedId = trim((string) ($_POST['id'] ?? ''));
    if ($isNew) {
        $form['id'] = $postedId;
    }
    $sectionsJson = (string) ($_POST['sections'] ?? '');

    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La session du formulaire a expiré. Rechargez la page et recommencez.';
    } else {
        [$sections, $sectionsError] = adminParseSections($sectionsJson);

        if (!adminContentIsValidId($postedId) || (!$isNew && $postedId !== $id)) {
            $error = 'Identifiant d’expérience invalide.';
        } elseif ($isNew && adminLoadExperience($postedId) !== null) {
            $error = 'Cet identifiant est déjà utilisé.';
        } elseif (!isset($categories[$form['category']])) {
            $error = 'Le type d’expérience est invalide.';
        } elseif ($form['title'] === '') {
            $error = 'Le titre de l’expérience est obligatoire.';
        } elseif ($sectionsError !== '') {
            $error = $sectionsError;
        } else {
            $item['id'] = $postedId;
            $item['category'] = $form['category'];
            $item['rank'] = $form['rank'];
            $item['title'] = $form['title'];
            $item['meta'] = is_array($item['meta'] ?? null) ? $item['meta'] : [];
            $item['meta']['period'] = $form['period'];
            $item['meta']['location'] = $form['location'];
            $item['summary'] = $form['summary'];
            $item['sections'] = $sections;
            $item['updated_at'] = date('c');

            if (adminSaveExperience($postedId, $form['category'], $item, $previousCategory)) {
                header('Location: /admin/experiences?saved=1');
                exit;
            }
            $error = 'Impossible d’écrire le fichier JSON de cette expérience.';
        }
    }
}
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper admin-section-editor-page">
        <div class="admin-page-heading admin-realisation-heading">
            <div>
                <a href="/admin/experiences" class="admin-back-link"><i class="fas fa-arrow-left" aria-hidden="true"></i> Toutes les expériences</a>
                <span class="admin-eyebrow"><?= $isNew ? 'Nouvelle fiche' : 'Édition de la fiche · ' . $e($id) ?></span>
                <h1><?= $isNew ? 'Ajouter une expérience' : 'Modifier l’expérience' ?></h1>
                <p>Modifiez les informations générales et le contenu structuré de cette expérience.</p>
            </div>
            <span class="admin-realisation-mode"><i class="fas <?= $isNew ? 'fa-circle-plus' : 'fa-pen-to-square' ?>" aria-hidden="true"></i> <?= $isNew ? 'Création' : 'Modification' ?></span>
        </div>

        <?php if ($error): ?><div class="admin-notice admin-notice-warning" role="alert"><?= $e($error) ?></div><?php endif; ?>

        <form method="post" action="<?= $e($isNew ? '/admin/experiences/new' : '/admin/experiences/' . rawurlencode($id)) ?>" class="admin-realisation-form">
            <input type="hidden" name="csrf_token" value="<?= $e(adminCsrfToken()) ?>">
            <section class="admin-card admin-editor-card">
                <div class="admin-editor-section-heading">
                    <span class="admin-editor-section-icon"><i class="fas fa-circle-info" aria-hidden="true"></i></span>
                    <div>
                        <h2>Informations générales</h2>
                        <p>Les informations principales affichées sur la frise et en tête de la fiche.</p>
                    </div>
                </div>
                <div class="admin-form-grid">
                    <label class="admin-id-field">Identifiant unique <span><?= $isNew ? 'Obligatoire · minuscules, chiffres et tirets' : 'Identifiant permanent · non modifiable' ?></span><input type="text" name="id" required pattern="[a-z0-9][a-z0-9-]*" value="<?= $e($form['id']) ?>" <?= $isNew ? '' : 'readonly' ?>></label>
                    <label class="admin-title-field">Titre <span>Obligatoire · nom affiché sur le site</span><input type="text" name="title" required value="<?= $e($form['title']) ?>"></label>
                    <label>Type d’expérience <span>Détermine l’onglet où elle est affichée</span>
                        <select name="category">
                            <?php foreach ($categories as $value => $label): ?>
                                <option value="<?= $e($value) ?>"<?= $form['category'] === $value ? ' selected' : '' ?>><?= $e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Ordre d’affichage <span>Un rang plus élevé apparaît en premier</span><input type="number" name="rank" min="0" value="<?= (int) $form['rank'] ?>"></label>
                    <label>Période <span>Facultatif · exemple : Septembre 2025 - Présent</span><input type="text" name="period" value="<?= $e($form['period']) ?>"></label>
                    <label>Lieu <span>Facultatif · exemple : Lycée Gaston Berger, Lille</span><input type="text" name="location" value="<?= $e($form['location']) ?>"></label>
                    <label class="admin-title-field">Résumé <span>Facultatif · affiché sur la frise et en introduction de la fiche</span><textarea name="summary" rows="3"><?= $e($form['summary']) ?></textarea></label>
                </div>
            </section>

            <?php
                $sectionEditorTitle = 'Sections de l’expérience';
                $sectionEditorJson = $sectionsJson;
                require APP_ROOT . '/layouts/admin/section-editor.php';
            ?>

            <div class="admin-form-actions admin-realisation-actions">
                <span><i class="fas fa-circle-info" aria-hidden="true"></i> Les changements remplacent la fiche affichée sur le site.</span>
                <div>
                    <a href="/admin/experiences" class="btn btn-outline">Annuler</a>
                    <button type="submit" class="btn btn-fill"><i class="fas fa-save" aria-hidden="true"></i> <?= $isNew ? 'Créer l’expérience' : 'Enregistrer les modifications' ?></button>
                </div>
            </div>
        </form>
    </main>
</div>
