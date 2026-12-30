<?php

$isNew = ($bodyPage ?? '') === 'admin-veille-new' || isset($_GET['new']);
$id = trim((string) ($routeParams['id'] ?? ($_GET['id'] ?? '')));
$item = $isNew ? [
    'id' => '',
    'rank' => 0,
    'title' => '',
    'meta' => ['period' => ''],
    'sections' => [],
] : adminLoadVeille($id);
if (!$isNew && !$item) {
    $page_not_found = true;
    return;
}

$sectionsJson = adminSectionsToJson($item['sections'] ?? []);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sectionsJson = (string) ($_POST['sections'] ?? '');
    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La session du formulaire a expiré. Rechargez la page et recommencez.';
    } else {
        $postedId = trim((string) ($_POST['id'] ?? ''));
        $title = trim((string) ($_POST['title'] ?? ''));
        $period = trim((string) ($_POST['period'] ?? ''));
        [$sections, $sectionsError] = adminParseSections($sectionsJson);

        if (!adminVeilleIsValidId($postedId) || (!$isNew && $postedId !== $id)) {
            $error = 'Identifiant de veille invalide.';
        } elseif ($isNew && is_file(adminVeilleDirectory() . $postedId . '.json')) {
            $error = 'Cet identifiant est déjà utilisé.';
        } elseif ($title === '') {
            $error = 'Le titre de la veille est obligatoire.';
        } elseif ($sectionsError !== '') {
            $error = $sectionsError;
        } else {
            $item['id'] = $postedId;
            $item['title'] = $title;
            $item['rank'] = max(0, (int) ($_POST['rank'] ?? 0));
            $item['meta'] = is_array($item['meta'] ?? null) ? $item['meta'] : [];
            $item['meta']['period'] = $period;
            $item['sections'] = $sections;
            $item['updated_at'] = date('c');

            if (adminSaveVeille($postedId, $item)) {
                header('Location: /admin/veilles?saved=1');
                exit;
            }
            $error = 'Impossible d’écrire le fichier JSON de cette veille.';
        }
    }
}
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper admin-section-editor-page">
        <div class="admin-page-heading admin-realisation-heading">
            <div>
                <a href="/admin/veilles" class="admin-back-link"><i class="fas fa-arrow-left" aria-hidden="true"></i> Toutes les veilles</a>
                <span class="admin-eyebrow"><?= $isNew ? 'Nouvelle fiche' : 'Édition de la fiche · ' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?></span>
                <h1><?= $isNew ? 'Ajouter une veille' : 'Modifier la veille' ?></h1>
                <p>Modifiez les informations générales et le contenu structuré de cette veille.</p>
            </div>
            <span class="admin-realisation-mode"><i class="fas <?= $isNew ? 'fa-circle-plus' : 'fa-pen-to-square' ?>" aria-hidden="true"></i> <?= $isNew ? 'Création' : 'Modification' ?></span>
        </div>

        <?php if ($error): ?><div class="admin-notice admin-notice-warning" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

        <form method="post" action="<?= htmlspecialchars($isNew ? '/admin/veilles/new' : '/admin/veilles/' . rawurlencode($id), ENT_QUOTES, 'UTF-8') ?>" class="admin-realisation-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <section class="admin-card admin-editor-card">
                <div class="admin-editor-section-heading">
                    <span class="admin-editor-section-icon"><i class="fas fa-circle-info" aria-hidden="true"></i></span>
                    <div>
                        <h2>Informations générales</h2>
                        <p>Les informations principales affichées sur la fiche.</p>
                    </div>
                </div>
                <div class="admin-form-grid">
                    <label class="admin-id-field">Identifiant unique <span><?= $isNew ? 'Obligatoire · minuscules, chiffres et tirets' : 'Identifiant permanent · non modifiable' ?></span><input type="text" name="id" required pattern="[a-z0-9][a-z0-9-]*" value="<?= htmlspecialchars((string) ($item['id'] ?? $id), ENT_QUOTES, 'UTF-8') ?>" <?= $isNew ? '' : 'readonly' ?>></label>
                    <?php if (!$isNew): ?><input type="hidden" name="id" value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                    <label class="admin-title-field">Titre <span>Obligatoire · nom affiché sur le site</span><input type="text" name="title" required value="<?= htmlspecialchars((string) ($item['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>Période <span>Facultatif · exemple : Mars 2026</span><input type="text" name="period" value="<?= htmlspecialchars((string) ($item['meta']['period'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>Ordre d’affichage <span>Un rang plus élevé apparaît en premier</span><input type="number" name="rank" min="0" value="<?= (int) ($item['rank'] ?? 0) ?>"></label>
                </div>
            </section>

            <?php
                $sectionEditorTitle = 'Sections de la veille';
                $sectionEditorJson = $sectionsJson;
                require APP_ROOT . '/layouts/admin/section-editor.php';
            ?>

            <div class="admin-form-actions admin-realisation-actions">
                <span><i class="fas fa-circle-info" aria-hidden="true"></i> Les changements remplacent la fiche affichée sur le site.</span>
                <div>
                    <a href="/admin/veilles" class="btn btn-outline">Annuler</a>
                    <button type="submit" class="btn btn-fill"><i class="fas fa-save" aria-hidden="true"></i> <?= $isNew ? 'Créer la veille' : 'Enregistrer les modifications' ?></button>
                </div>
            </div>
        </form>
    </main>
</div>
