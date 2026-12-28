<?php

    $page_seo_key = 'projets';
?>

<!-- Breadcrumb -->
<div class="breadcrumb">
    <a href="/">Accueil</a> / <span class="current">Projets</span>
</div>

<!-- Page Header -->
<div class="page-header">
    <h1>Mes <span>Projets</span></h1>
    <p>
        Découvrez mes différents projets réalisés dans un cadre professionnel ou personnel.
        Chaque projet est accompagné d'une description détaillée, des technologies utilisées et des liens vers les dépôts ou les démonstrations en ligne.
        Pour replacer ces réalisations dans mon parcours, consultez également mes <a href="/competences">compétences techniques</a> et mes <a href="/experiences">expériences</a>.
    </p>
</div>

<!-- Page Content -->
<?= renderProjetsGridHtml(); ?>
