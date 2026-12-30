<?php
/*
 * Bloc réutilisable de l'éditeur de sections (assets/js/admin-section-editor.js).
 *
 * Variable attendue avant le require :
 *   $sectionEditorJson  string  JSON des sections (voir adminSectionsToJson, ou la valeur postée)
 * Variables facultatives :
 *   $sectionEditorTitle string  Titre de la carte (défaut : « Sections du contenu »)
 *   $sectionEditorName  string  Nom du champ envoyé par le formulaire (défaut : « sections »)
 */
$sectionEditorTitle = (string) ($sectionEditorTitle ?? 'Sections du contenu');
$sectionEditorName = (string) ($sectionEditorName ?? 'sections');
$sectionEditorJson = (string) ($sectionEditorJson ?? '[]');
?>
<section class="admin-card admin-editor-card">
    <div class="admin-editor-section-heading">
        <span class="admin-editor-section-icon"><i class="fas fa-code" aria-hidden="true"></i></span>
        <div>
            <h2><?= htmlspecialchars($sectionEditorTitle, ENT_QUOTES, 'UTF-8') ?></h2>
            <p>Composez le contenu section par section. Le gras et les liens sont disponibles dans les champs de texte.</p>
        </div>
    </div>
    <p class="admin-editor-hint"><i class="fas fa-lightbulb" aria-hidden="true"></i> Choisissez un type, remplissez les champs puis réorganisez les sections avec les flèches. Les boutons de mise en forme appliquent ou retirent le gras, l’italique, le soulignement, le barré et les liens. L’aperçu reflète les textes et listes publiés ; la vue JSON reste disponible pour les modifications avancées. Cochez « Masquer » pour retirer une section du site et de l’aperçu sans la supprimer.</p>
    <div class="admin-section-editor" data-admin-section-editor>
        <div data-section-editor-ui hidden></div>
        <div data-section-editor-fallback>
            <label class="admin-json-field">Code JSON des sections <span>Mode avancé · le contenu doit être un tableau JSON valide</span><textarea class="admin-json-editor" name="<?= htmlspecialchars($sectionEditorName, ENT_QUOTES, 'UTF-8') ?>" data-section-editor-source rows="22" spellcheck="false" required><?= htmlspecialchars($sectionEditorJson, ENT_QUOTES, 'UTF-8') ?></textarea></label>
        </div>
    </div>
</section>
