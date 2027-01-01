<?php
$page_seo_key = 'cv';
?>

<!-- Breadcrumb -->
<div class="breadcrumb">
    <a href="/">Accueil</a> / <span class="current">CV</span>
</div>

<!-- Page Header -->
<div class="page-header">
    <h1>Mon <span>CV</span></h1>
    <p>Consultez mon curriculum vitae directement ci-dessous, ou téléchargez-le au format PDF.
        Pour découvrir les détails, retrouvez également mes <a href="/competences">compétences</a>, mes
        <a href="/experiences">expériences</a> et mes <a href="/projets">projets</a>.
    </p>
</div>

<!-- Page Content -->
<section class="container">
    <div class="cv-wrapper">
        <div class="cv-preview">
            <iframe
                src="https://docs.google.com/viewer?url=https%3A%2F%2Fgastonkrabansky.fr%2Fassets%2Fdocuments%2Fcv%2Fcv.pdf&amp;embedded=true"
  loading="lazy"
                title="Aperçu du CV de Gaston Krabansky">
            </iframe>
        </div>
        <aside class="cv-side">
            <h3>Télécharger</h3>
            <p style="margin-bottom:20px; font-size:0.9rem;">
                Le fichier PDF ci-contre est un aperçu. Vous pouvez le télécharger pour le consulter hors-ligne ou l'imprimer.
            </p>
            <a href="/assets/documents/cv/cv.pdf" download class="btn btn-fill">
                <i class="fas fa-download"></i> Télécharger le CV
            </a>
            <a href="/assets/documents/cv/cv.pdf" target="_blank" rel="noopener" class="btn btn-outline">
                <i class="fas fa-up-right-from-square"></i> Ouvrir dans un nouvel onglet
            </a>
        </aside>
    </div>
    <p style="text-align:center; margin-top:25px; font-size:0.85rem;">
        L'aperçu ci-dessus ne s'affiche pas sur tous les navigateurs mobiles : dans ce cas, utilisez le bouton de téléchargement.
    </p>
</section>
