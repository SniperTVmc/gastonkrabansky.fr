<?php

$isNew = ($bodyPage ?? '') === 'admin-realisation-new' || isset($_GET['new']);
$id = trim((string) ($routeParams['id'] ?? ($_GET['id'] ?? '')));
$item = $isNew ? [
    'id' => '',
    'rank' => 0,
    'title' => '',
    'description' => '',
    'icon' => 'fas fa-laptop-code',
    'period' => '',
    'link' => [],
    'blocs_mobilises' => [],
    'realisation_details' => [],
] : adminLoadRealisation($id);
if (!$isNew && !$item) {
    $page_not_found = true;
    return;
}

$referentiel = adminLoadReferentiel();
$referentielBlocks = array_values($referentiel);
$dateValues = adminPeriodDateValues((string) ($item['period'] ?? ''));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'La session du formulaire a expiré. Rechargez la page et recommencez.';
    } else {
        $postedId = trim((string) ($_POST['id'] ?? ''));
        $title = trim((string) ($_POST['title'] ?? ''));
        $icon = trim((string) ($_POST['icon'] ?? ''));
        $startDate = trim((string) ($_POST['period_start'] ?? ''));
        $endDate = trim((string) ($_POST['period_end'] ?? '')) ?: date('Y-12-31');
        if (!adminRealisationIsValidId($postedId) || (!$isNew && $postedId !== $id)) {
            $error = 'Identifiant de réalisation invalide.';
        } elseif ($isNew && adminLoadRealisation($postedId)) {
            $error = 'Cet identifiant est déjà utilisé.';
        } elseif ($title === '' || $icon === '' || $startDate === '') {
            $error = 'Les champs identifiant, titre, icône et début de période sont obligatoires.';
        } elseif (!adminFormatPeriod($startDate, $endDate) || $endDate < $startDate) {
            $error = 'Les dates de période sont invalides.';
        } else {
            $item['id'] = $postedId;
            $item['title'] = $title;
            $item['description'] = trim((string) ($_POST['description'] ?? ''));
            $item['rank'] = max(0, (int) ($_POST['rank'] ?? 0));
            $item['icon'] = $icon;
            $item['updated_at'] = date('c');
            $item['period'] = adminFormatPeriod($startDate, $endDate);
            $linkUrl = trim((string) ($_POST['link_url'] ?? ''));
            $linkLabel = trim((string) ($_POST['link_label'] ?? ''));
            if ($linkUrl !== '' || $linkLabel !== '') {
                $item['link'] = ['url' => $linkUrl, 'label' => $linkLabel];
            } else {
                unset($item['link']);
            }
            $item['blocs_mobilises'] = array_values(array_unique(array_filter(
                array_map('strval', (array) ($_POST['blocs_mobilises'] ?? [])),
                static fn(string $value): bool => ctype_digit($value) && array_key_exists((int) $value, $referentielBlocks)
            )));
            $item['realisation_details'] = [];
            $selected = (array) ($_POST['skills'] ?? []);
            $descriptions = (array) ($_POST['descriptions'] ?? []);

            foreach ($referentiel as $blocKey => $bloc) {
                foreach (array_keys((array) ($bloc['competences'] ?? [])) as $competenceIndex => $competenceName) {
                    foreach (array_keys((array) ($bloc['competences'][$competenceName] ?? [])) as $subIndex) {
                        if (isset($selected[$blocKey][$competenceIndex][$subIndex])) {
                            $item['realisation_details'][$blocKey][(string) $competenceIndex][(string) $subIndex] =
                                trim((string) ($descriptions[$blocKey][$competenceIndex][$subIndex] ?? ''));
                        }
                    }
                }
            }

            if (adminSaveRealisation($postedId, $item)) {
                header('Location: /admin/realisations?saved=1');
                exit;
            }
            $error = 'Impossible d’écrire le fichier JSON de cette réalisation.';
        }
    }
}
?>

<div class="admin-main-content">
    <main class="admin-content-wrapper">
        <div class="admin-page-heading admin-realisation-heading">
            <div>
                <a href="/admin/realisations" class="admin-back-link"><i class="fas fa-arrow-left" aria-hidden="true"></i> Toutes les réalisations</a>
                <span class="admin-eyebrow"><?= $isNew ? 'Nouvelle fiche' : 'Édition de la fiche · ' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?></span>
                <h1><?= $isNew ? 'Ajouter une réalisation' : 'Personnaliser la réalisation' ?></h1>
                <p><?= $isNew ? 'Renseignez les informations qui seront présentées sur le site.' : 'Mettez à jour les informations et les compétences de ce projet.' ?></p>
            </div>
            <span class="admin-realisation-mode"><i class="fas <?= $isNew ? 'fa-circle-plus' : 'fa-pen-to-square' ?>" aria-hidden="true"></i> <?= $isNew ? 'Création' : 'Modification' ?></span>
        </div>

        <?php if ($error): ?><div class="admin-notice admin-notice-warning" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

        <form method="post" action="<?= htmlspecialchars($isNew ? '/admin/realisations/new' : '/admin/realisations/' . rawurlencode($id), ENT_QUOTES, 'UTF-8') ?>" class="admin-realisation-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <section class="admin-card admin-editor-card">
                <div class="admin-editor-section-heading">
                    <span class="admin-editor-section-icon"><i class="fas fa-circle-info" aria-hidden="true"></i></span>
                    <div>
                        <h2>Informations générales</h2>
                        <p>Les éléments principaux visibles sur la fiche de réalisation.</p>
                    </div>
                </div>
                <div class="admin-form-grid">
                    <label class="admin-id-field">Identifiant unique <span><?= $isNew ? 'Obligatoire · minuscules, chiffres et tirets' : 'Identifiant permanent · non modifiable' ?></span><input type="text" name="id" required pattern="[a-z0-9][a-z0-9-]*" value="<?= htmlspecialchars((string) ($item['id'] ?? $id), ENT_QUOTES, 'UTF-8') ?>" <?= $isNew ? '' : 'readonly' ?>></label>
                    <?php if (!$isNew): ?><input type="hidden" name="id" value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                    <label class="admin-title-field">Titre <span>Obligatoire · nom affiché sur le site</span><input type="text" name="title" required value="<?= htmlspecialchars((string) ($item['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label class="admin-description-field">Présentation du projet <span>Contexte, objectifs et rôle dans le projet</span><textarea name="description" rows="5" placeholder="Décrivez le contexte, les objectifs et votre contribution..."><?= htmlspecialchars((string) ($item['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea><small class="admin-field-help">La mise en forme et les retours à la ligne seront conservés.</small></label>
                    <label>Ordre d’affichage <span>Un rang plus petit apparaît en premier</span><input type="number" name="rank" min="0" value="<?= (int) ($item['rank'] ?? 0) ?>"></label>
                    <label>Icône <span>Classe Font Awesome · exemple : fas fa-laptop-code</span><div class="admin-icon-input"><input id="realisation-icon" type="text" name="icon" required value="<?= htmlspecialchars((string) ($item['icon'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><span id="realisation-icon-preview" aria-hidden="true"></span></div><small id="realisation-icon-status" class="admin-field-help"></small></label>
                    <label>Début de période <span>Obligatoire</span><input type="date" name="period_start" required value="<?= htmlspecialchars($dateValues[0], ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>Fin de période <span>Facultatif · par défaut : fin de l’année en cours</span><input type="date" name="period_end" value="<?= htmlspecialchars($dateValues[1], ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>Lien vers le projet <span>Facultatif · lien interne ou externe</span><input type="text" name="link_url" placeholder="/projets/mon-projet ou https://exemple.fr" value="<?= htmlspecialchars((string) ($item['link']['url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>Texte du lien <span>Facultatif · libellé du bouton</span><input type="text" name="link_label" placeholder="Voir le projet" value="<?= htmlspecialchars((string) ($item['link']['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                </div>
            </section>

            <section class="admin-card admin-editor-card">
                <div class="admin-editor-section-heading">
                    <span class="admin-editor-section-icon"><i class="fas fa-layer-group" aria-hidden="true"></i></span>
                    <div>
                        <h2>Blocs mobilisés</h2>
                        <p>Sélectionnez les domaines du référentiel utilisés pendant le projet.</p>
                    </div>
                </div>
                <div class="admin-checkbox-list admin-block-checkboxes">
                    <?php foreach (array_values($referentiel) as $blocIndex => $bloc): ?>
                        <?php $blocName = (string) ($bloc['nom'] ?? $blocIndex); ?>
                        <label><input type="checkbox" name="blocs_mobilises[]" value="<?= $blocIndex ?>" <?= in_array((string) $blocIndex, array_map('strval', $item['blocs_mobilises'] ?? []), true) ? 'checked' : '' ?>> <span><?= htmlspecialchars($blocName, ENT_QUOTES, 'UTF-8') ?></span></label>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="admin-card admin-editor-card">
                <div class="admin-editor-section-heading">
                    <span class="admin-editor-section-icon"><i class="fas fa-list-check" aria-hidden="true"></i></span>
                    <div>
                        <h2>Compétences et preuves</h2>
                        <p>Choisissez les compétences démontrées et décrivez les éléments qui les justifient.</p>
                    </div>
                </div>
                <p class="admin-editor-hint"><i class="fas fa-lightbulb" aria-hidden="true"></i> Cochez une sous-compétence pour afficher son champ de preuve.</p>
                <div class="tab-buttons admin-editor-tabs">
                    <?php $first = true; foreach ($referentiel as $blocKey => $bloc): ?>
                        <button type="button" class="tab-btn<?= $first ? ' active' : '' ?>" data-target="#editor-<?= htmlspecialchars($blocKey, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) ($bloc['nom'] ?? $blocKey), ENT_QUOTES, 'UTF-8') ?></button>
                        <?php $first = false; endforeach; ?>
                </div>
                <?php $first = true; foreach ($referentiel as $blocKey => $bloc): ?>
                    <div class="tab-content admin-editor-panel<?= $first ? ' active-content' : '' ?>" id="editor-<?= htmlspecialchars($blocKey, ENT_QUOTES, 'UTF-8') ?>">
                        <?php foreach ((array) ($bloc['competences'] ?? []) as $competenceName => $subCompetences): ?>
                            <?php $competenceIndex = array_search($competenceName, array_keys((array) ($bloc['competences'] ?? [])), true); ?>
                            <fieldset class="admin-skill-group">
                                <legend><?= htmlspecialchars((string) $competenceName, ENT_QUOTES, 'UTF-8') ?></legend>
                                <?php foreach ($subCompetences as $subIndex => $subCompetence): ?>
                                    <?php $checked = array_key_exists((string) $subIndex, $item['realisation_details'][$blocKey][(string) $competenceIndex] ?? []); ?>
                                    <div class="admin-skill-item">
                                        <label class="admin-skill-check"><input type="checkbox" name="skills[<?= htmlspecialchars($blocKey, ENT_QUOTES, 'UTF-8') ?>][<?= $competenceIndex ?>][<?= $subIndex ?>]" value="1" <?= $checked ? 'checked' : '' ?>> <?= htmlspecialchars((string) $subCompetence, ENT_QUOTES, 'UTF-8') ?></label>
                                        <textarea name="descriptions[<?= htmlspecialchars($blocKey, ENT_QUOTES, 'UTF-8') ?>][<?= $competenceIndex ?>][<?= $subIndex ?>]" rows="2" placeholder="Comment cette compétence a-t-elle été validée ? Preuve, outil, livrable..."><?= $checked ? htmlspecialchars((string) ($item['realisation_details'][$blocKey][(string) $competenceIndex][(string) $subIndex] ?? ''), ENT_QUOTES, 'UTF-8') : '' ?></textarea>
                                    </div>
                                <?php endforeach; ?>
                            </fieldset>
                        <?php endforeach; ?>
                    </div>
                    <?php $first = false; endforeach; ?>
            </section>
            <div class="admin-form-actions admin-realisation-actions">
                <span><i class="fas fa-circle-info" aria-hidden="true"></i> Les changements remplacent la fiche affichée sur le site.</span>
                <div>
                    <a href="/admin/realisations" class="btn btn-outline">Annuler</a>
                    <button type="submit" class="btn btn-fill"><i class="fas fa-save" aria-hidden="true"></i> <?= $isNew ? 'Créer la réalisation' : 'Enregistrer les modifications' ?></button>
                </div>
            </div>
        </form>
    </main>
</div>
