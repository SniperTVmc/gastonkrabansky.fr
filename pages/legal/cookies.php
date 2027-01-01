<?php
    $page_seo_key = 'politique_cookies';

    $gkPending = 'collect';
    if (function_exists('analyticsSettings')) {
        $gkSettings = analyticsSettings();
        $gkPending = (string) ($gkSettings['pending_mode'] ?? 'collect');
    }
?>

<!-- Breadcrumb -->
<div class="breadcrumb">
    <a href="/">Accueil</a> / <span class="current">Cookies</span>
</div>

<!-- Page Header -->
<div class="page-header">
    <h1>Politique des <span>cookies</span></h1>
    <p>Quels cookies et traceurs sont utilisés sur ce site, pourquoi, et comment les gérer.</p>
</div>

<!-- Page Content -->
<main class="container detail-content">
    <section class="info-block">
        <h3>Votre choix</h3>
        <p>La mesure d’audience de ce site est exemptée de consentement selon les critères de la CNIL : elle est donc active par défaut. Au premier passage, un bandeau vous en informe et vous permet de la désactiver. Vous pouvez vous y opposer ou changer d’avis à tout moment :</p>
 <p><button type="button" class="btn btn-fill" data-consent-open><i class="fas fa-cookie-bite" aria-hidden="true"></i> Gérer mes cookies</button></p>
        <p>S’opposer se fait en un clic et ne limite en rien l’accès au site. Une petite icône de cookie reste disponible en bas à gauche de chaque page pour modifier votre choix.</p>
 <p><strong>Aucune revente de données, aucune publicité, aucun profilage</strong> : ces statistiques servent uniquement à l’éditeur du site pour l’améliorer, et elles sont anonymes.</p>
    </section>

    <section class="info-block">
        <h3>Cookies nécessaires</h3>
 <p>Ils servent au bon fonctionnement et à la sécurité du site et ne nécessitent pas de consentement.</p>
        <ul>
     <li><strong>PHPSESSID</strong> : session technique (sécurité des formulaires, protection contre les requêtes frauduleuses, espace d’administration). Supprimé à la fermeture du navigateur.</li>
     <li><strong>gk_consent</strong> : mémorise votre choix concernant la mesure d’audience. Conservé 6 mois.</li>
     <li><strong>gk_analytics_ignore</strong> : posé uniquement sur le navigateur de l’éditeur pour exclure ses propres visites des statistiques. Vous n’êtes pas concerné.</li>
     <li><strong>admin_nav_groups</strong> : mémorise l’état du menu de l’espace d’administration, uniquement pour l’éditeur. Vous n’êtes pas concerné.</li>
     <li><strong>__cf_bm</strong>, <strong>cf_clearance</strong> (Cloudflare) : déposés uniquement lorsque c’est nécessaire pour distinguer les visiteurs humains des robots et protéger le site contre les attaques. Durée : 30 minutes pour __cf_bm, jusqu’à quelques jours pour cf_clearance selon la configuration de sécurité.</li>
     <li><strong>contact-form-draft</strong> (stockage de session de l’onglet) : brouillon du formulaire de contact, conservé uniquement dans votre navigateur pour éviter de perdre votre saisie. Effacé après l’envoi ou à la fermeture de l’onglet.</li>
        </ul>
    </section>

    <section class="info-block">
        <h3>Mesure d’audience (exemptée de consentement, active par défaut)</h3>
        <p>Le site mesure de façon statistique sa fréquentation, pour comprendre quelles pages sont utiles et améliorer le contenu. Cette mesure est limitée au seul compte de l’éditeur, produit uniquement des statistiques anonymes, n’est recoupée avec aucun autre traitement et ne vous suit pas sur d’autres sites : elle remplit ainsi les conditions d’exemption de consentement fixées par la CNIL. Elle repose sur :</p>
        <ul>
     <li><strong>gk_vid</strong> : un identifiant aléatoire sans lien avec votre identité, conservé 13 mois au maximum (sans prolongation à chaque visite), qui permet de reconnaître un visiteur qui revient.</li>
     <li><strong>gk_sid</strong> (stockage de session de l’onglet) : identifie votre visite en cours ; il disparaît à la fermeture de l’onglet.</li>
        </ul>
        <p>Données mesurées : pages consultées, provenance (site référent, éventuels paramètres de campagne), temps passé, profondeur de défilement, clics sur les éléments suivis (CV, contact, projets…), type d’appareil, système, navigateur, langue, et localisation approximative (pays, région, ville) déduite de l’adresse IP. <strong>L’adresse IP n’est jamais enregistrée.</strong> Elle sert uniquement à la localisation, puis à produire une empreinte quotidienne (hachage avec un sel aléatoire renouvelé chaque jour et jamais conservé) pour limiter les doublons et les abus. Les robots connus sont écartés.</p>
        <p>Les données détaillées sont conservées 13 mois au maximum ; seuls des totaux agrégés, non rattachés à une personne, sont gardés ensuite. Aucune donnée n’est cédée ni utilisée à des fins publicitaires, et aucun outil de mesure tiers n’est chargé : tout est hébergé sur ce site.</p>
    </section>

    <section class="info-block">
        <h3>Si vous vous opposez</h3>
        <p>L’opposition prend effet immédiatement : les identifiants <em>gk_vid</em> et <em>gk_sid</em> sont supprimés de votre navigateur, la mesure s’arrête, et les données de mesure liées à votre visite en cours et à votre identifiant sont effacées du serveur.</p>
        <?php if ($gkPending === 'anonymous'): ?>
     <p>Un simple comptage anonyme reste réalisé (page consultée, type d’appareil, pays), sans identifiant, sans cookie et sans pouvoir relier deux visites. Votre décision est elle aussi comptée de façon anonyme, pour connaître la part de visiteurs qui acceptent.</p>
        <?php elseif ($gkPending === 'none'): ?>
     <p>Plus aucune mesure n’est réalisée à votre sujet. Seule votre décision est comptée de façon anonyme, pour connaître la part de visiteurs qui acceptent.</p>
        <?php else: ?>
            <p>Un simple comptage anonyme reste réalisé (page consultée, type d’appareil, pays), sans identifiant, sans cookie et sans pouvoir relier deux visites. Votre décision est elle aussi comptée de façon anonyme, pour connaître la part de visiteurs qui acceptent.</p>
        <?php endif; ?>
        <?php if ($gkPending === 'collect'): ?>
            <p><strong>Sans action de votre part</strong>, la mesure d’audience exemptée décrite ci-dessus est active. Vous pouvez vous y opposer à tout moment : elle s’arrête alors et ses données sont effacées.</p>
        <?php elseif ($gkPending === 'anonymous'): ?>
     <p><strong>Avant que vous ayez fait un choix</strong>, seul le comptage anonyme décrit ci-dessus est réalisé.</p>
        <?php else: ?>
     <p><strong>Avant que vous ayez fait un choix</strong>, aucune mesure n’est réalisée.</p>
        <?php endif; ?>
    </section>

    <section class="info-block">
 <h3>Services externes</h3>
 <p>Certaines fonctions chargent des services tiers qui reçoivent votre adresse IP et peuvent utiliser leurs propres cookies ou mécanismes similaires :</p>
        <ul>
     <li><strong>hCaptcha</strong> : protection anti-spam du formulaire de contact.</li>
     <li><strong>Google Docs Viewer</strong> : aperçu du CV, uniquement sur la page concernée.</li>
        </ul>
 <p>Consultez leurs politiques respectives pour connaître leurs pratiques.</p>
    </section>

    <section class="info-block">
 <h3>Gérer les cookies depuis votre navigateur</h3>
        <p>Vous pouvez aussi bloquer ou supprimer les cookies depuis les réglages de votre navigateur. Cela peut affecter certaines fonctionnalités, et votre choix sera à refaire si le cookie <strong>gk_consent</strong> est supprimé.</p>
        <p>Pour toute question, contactez <a href="mailto:contact@gastonkrabansky.fr">contact@gastonkrabansky.fr</a>. Pour en savoir plus sur vos droits, consultez <a href="https://www.cnil.fr/fr/cookies-et-autres-traceurs" target="_blank" rel="noopener noreferrer">cnil.fr</a>.</p>
    </section>

    <p><small>Dernière mise à jour : 1er janvier 2027.</small></p>
</main>
