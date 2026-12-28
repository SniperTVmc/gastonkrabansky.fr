<?php

    $page_seo_key = 'experiences';
?>

<!-- Breadcrumb -->
<div class="breadcrumb">
    <a href="/">Accueil</a> / <span class="current">Expériences</span>
</div>

<!-- Page Header -->
<div class="page-header">
    <h1>Mes <span>Expériences</span></h1>
    <p>
        Découvrez mon parcours scolaire, ainsi que mes expériences professionnelles,
        qui m'ont permis de développer mes <a href="/competences">compétences</a> et d'acquérir de nouvelles connaissances.
        Vous pouvez aussi consulter mon <a href="/cv">CV</a> pour une synthèse de mon parcours.
    </p>
</div>

<!-- Page Content -->
<?= renderParcoursTimelineHtml(); ?>
