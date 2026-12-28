    <main class="admin-content-wrapper">
        <div class="admin-page-heading">
            <div>
                <a href="/admin/realisations" class="back-link"><i class="fas fa-arrow-left"></i> Retour aux réalisations</a>
                <span class="admin-eyebrow"><?= $isNew ? 'Nouvelle fiche JSON' : 'Édition JSON · ' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?></span>
                <h1><?= $isNew ? 'Créer une réalisation' : 'Modifier la réalisation' ?></h1>
            </div>
        </div>

        <?php if ($error): ?><div class="admin-notice admin-notice-warning" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

        <form method="post" action="<?= htmlspecialchars($isNew ? '/admin/realisations/new' : '/admin/realisations/' . rawurlencode($id), ENT_QUOTES, 'UTF-8') ?>" class="admin-realisation-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <section class="admin-card">
                <h2 class="admin-card-title"><i class="fas fa-circle-info"></i> Informations générales</h2>
                <div class="admin-form-grid">
                    <label class="admin-id-field">Identifiant unique <span>Obligatoire · non modifiable après création</span><input type="text" name="id" required pattern="[a-z0-9][a-z0-9-]*" value="<?= htmlspecialchars((string) ($item['id'] ?? $id), ENT_QUOTES, 'UTF-8') ?>" <?= $isNew ? '' : 'readonly' ?>></label>
                    <?php if (!$isNew): ?><input type="hidden" name="id" value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                    <label class="admin-title-field">Titre *<input type="text" name="title" required value="<?= htmlspecialchars((string) ($item['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label class="admin-description-field">Description <span>(contexte, objectifs, rôle dans le projet...)</span><textarea name="description" rows="5" placeholder="Présentez le contexte de la réalisation et les objectifs du projet..."><?= htmlspecialchars((string) ($item['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea><small class="admin-field-help">Les retours à la ligne sont conservés.</small></label>
                    <label>Rang<input type="number" name="rank" min="0" value="<?= (int) ($item['rank'] ?? 0) ?>"></label>
                    <label>Icône Font Awesome *<div class="admin-icon-input"><input id="realisation-icon" type="text" name="icon" required value="<?= htmlspecialchars((string) ($item['icon'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><span id="realisation-icon-preview" aria-hidden="true"></span></div><small id="realisation-icon-status" class="admin-field-help"></small></label>
                    <label>Début de période *<input type="date" name="period_start" required value="<?= htmlspecialchars($dateValues[0], ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>Fin de période <span>(par défaut : année actuelle)</span><input type="date" name="period_end" value="<?= htmlspecialchars($dateValues[1], ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>Lien <span>(optionnel, interne ou externe)</span><input type="text" name="link_url" placeholder="/projets/mon-projet ou https://exemple.fr" value="<?= htmlspecialchars((string) ($item['link']['url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>Libellé du lien <span>(optionnel)</span><input type="text" name="link_label" value="<?= htmlspecialchars((string) ($item['link']['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title"><i class="fas fa-layer-group"></i> Blocs mobilisés</h2>
                <div class="admin-checkbox-list">
                    <?php foreach (array_values($framework) as $blockIndex => $block): ?>
                        <?php $blockName = (string) ($block['nom'] ?? $blockIndex); ?>
                        <label><input type="checkbox" name="blocs_mobilises[]" value="<?= $blockIndex ?>" <?= in_array((string) $blockIndex, array_map('strval', $item['blocs_mobilises'] ?? []), true) ? 'checked' : '' ?>> <?= htmlspecialchars($blockName, ENT_QUOTES, 'UTF-8') ?></label>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title"><i class="fas fa-list-check"></i> Compétences et preuves</h2>
                <p class="stats-muted">Cochez une sous-compétence pour faire apparaître son champ de preuve ou d’explication.</p>
                <div class="tab-buttons admin-editor-tabs">
                    <?php $first = true; foreach ($framework as $blockKey => $block): ?>
                        <button type="button" class="tab-btn<?= $first ? ' active' : '' ?>" data-target="#editor-<?= htmlspecialchars($blockKey, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) ($block['nom'] ?? $blockKey), ENT_QUOTES, 'UTF-8') ?></button>
                        <?php $first = false; endforeach; ?>
                </div>
                <?php $first = true; foreach ($framework as $blockKey => $block): ?>
                    <div class="tab-content<?= $first ? ' active-content' : '' ?>" id="editor-<?= htmlspecialchars($blockKey, ENT_QUOTES, 'UTF-8') ?>">
                        <?php foreach ((array) ($block['competences'] ?? []) as $skillName => $subSkills): ?>
                            <?php $skillIndex = array_search($skillName, array_keys((array) ($block['competences'] ?? [])), true); ?>
                            <fieldset class="admin-skill-group">
                                <legend><?= htmlspecialchars((string) $skillName, ENT_QUOTES, 'UTF-8') ?></legend>
                                <?php foreach ($subSkills as $subIndex => $subSkill): ?>
                                    <?php $checked = array_key_exists((string) $subIndex, $item['realisation_details'][$blockKey][(string) $skillIndex] ?? []); ?>
                                    <div class="admin-skill-item">
                                        <label class="admin-skill-check"><input type="checkbox" name="skills[<?= htmlspecialchars($blockKey, ENT_QUOTES, 'UTF-8') ?>][<?= $skillIndex ?>][<?= $subIndex ?>]" value="1" <?= $checked ? 'checked' : '' ?>> <?= htmlspecialchars((string) $subSkill, ENT_QUOTES, 'UTF-8') ?></label>
                                        <textarea name="descriptions[<?= htmlspecialchars($blockKey, ENT_QUOTES, 'UTF-8') ?>][<?= $skillIndex ?>][<?= $subIndex ?>]" rows="2" placeholder="Comment cette compétence a-t-elle été validée ? Preuve, outil, livrable..."><?= $checked ? htmlspecialchars((string) ($item['realisation_details'][$blockKey][(string) $skillIndex][(string) $subIndex] ?? ''), ENT_QUOTES, 'UTF-8') : '' ?></textarea>
                                    </div>
                                <?php endforeach; ?>
                            </fieldset>
                        <?php endforeach; ?>
                    </div>
                    <?php $first = false; endforeach; ?>
            </section>
            <div class="admin-form-actions"><a href="/admin/realisations" class="btn btn-outline">Annuler</a><button type="submit" class="btn btn-fill"><i class="fas fa-save"></i> Enregistrer dans le JSON</button></div>
        </form>
    </main>
