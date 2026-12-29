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

$sectionsJson = json_encode($item['sections'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sectionsJson = (string) ($_POST['sections'] ?? '');
    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La session du formulaire a expiré. Rechargez la page et recommencez.';
    } else {
        $postedId = trim((string) ($_POST['id'] ?? ''));
        $title = trim((string) ($_POST['title'] ?? ''));
        $period = trim((string) ($_POST['period'] ?? ''));
        $sections = json_decode($sectionsJson);
        $sectionsError = '';
        if (json_last_error() !== JSON_ERROR_NONE) {
            $sectionsError = 'Le JSON des sections est invalide.';
        } elseif (!is_array($sections)) {
            $sectionsError = 'Les sections doivent être un tableau JSON (commençant par [ et se terminant par ]).';
        } else {
            foreach ($sections as $section) {
                if (!($section instanceof stdClass)) {
                    $sectionsError = 'Chaque section doit être un objet JSON.';
                    break;
                }
                $type = $section->type ?? 'text';
                if (!is_string($type)) {
                    $sectionsError = 'Le type de chaque section doit être un texte.';
                    break;
                }
                if (property_exists($section, 'title') && !is_string($section->title)) {
                    $sectionsError = 'Le titre de chaque section doit être un texte.';
                    break;
                }
                if ($type === 'text' && property_exists($section, 'description') && !is_string($section->description)) {
                    $sectionsError = 'La description des sections de type « text » doit être un texte.';
                    break;
                }
                if ($type === 'list') {
                    if (property_exists($section, 'description') && !is_string($section->description)) {
                        $sectionsError = 'L’introduction des sections de type « list » doit être un texte.';
                        break;
                    }
                    if (property_exists($section, 'elements') && !is_array($section->elements)) {
                        $sectionsError = 'Les éléments des sections de type « list » doivent être un tableau.';
                        break;
                    }
                    foreach ($section->elements ?? [] as $element) {
                        if (!is_string($element)) {
                            $sectionsError = 'Chaque élément de liste doit être un texte.';
                            break 2;
                        }
                    }
                } elseif ($type === 'document') {
                    foreach (['description', 'path'] as $field) {
                        if (property_exists($section, $field) && !is_string($section->{$field})) {
                            $sectionsError = 'Les champs des sections de type « document » doivent être des textes.';
                            break 2;
                        }
                    }
                } elseif ($type === 'block' && property_exists($section, 'block')) {
                    if (!($section->block instanceof stdClass)) {
                        $sectionsError = 'Le contenu d’une section de type « block » doit être un objet JSON.';
                        break;
                    }
                    foreach (['title', 'description'] as $field) {
                        if (property_exists($section->block, $field) && !is_string($section->block->{$field})) {
                            $sectionsError = 'Les champs du bloc doivent être des textes.';
                            break 2;
                        }
                    }
                    if (property_exists($section->block, 'link')) {
                        if (!($section->block->link instanceof stdClass)) {
                            $sectionsError = 'Le lien du bloc doit être un objet JSON.';
                            break;
                        }
                        foreach (['url', 'label'] as $field) {
                            if (property_exists($section->block->link, $field) && !is_string($section->block->link->{$field})) {
                                $sectionsError = 'Les champs du lien doivent être des textes.';
                                break 2;
                            }
                        }
                    }
                }
            }
        }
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

            <section class="admin-card admin-editor-card">
                <div class="admin-editor-section-heading">
                    <span class="admin-editor-section-icon"><i class="fas fa-code" aria-hidden="true"></i></span>
                    <div>
                        <h2>Sections de la veille</h2>
                        <p>Composez le contenu section par section. Le gras et les liens sont disponibles dans les champs de texte.</p>
                    </div>
                </div>
                <p class="admin-editor-hint"><i class="fas fa-lightbulb" aria-hidden="true"></i> Choisissez un type, remplissez les champs puis réorganisez les sections avec les flèches. Les boutons de mise en forme appliquent ou retirent le gras, l’italique, le soulignement, le barré et les liens. L’aperçu reflète les textes et listes publiés ; la vue JSON reste disponible pour les modifications avancées.</p>
                <div class="admin-section-editor" data-admin-section-editor>
                    <div data-section-editor-ui hidden></div>
                    <div data-section-editor-fallback>
                        <label class="admin-json-field">Code JSON des sections <span>Mode avancé · le contenu doit être un tableau JSON valide</span><textarea class="admin-json-editor" name="sections" data-section-editor-source rows="22" spellcheck="false" required><?= htmlspecialchars($sectionsJson !== false ? $sectionsJson : '[]', ENT_QUOTES, 'UTF-8') ?></textarea></label>
                    </div>
                </div>
            </section>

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
