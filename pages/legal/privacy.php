<?php
    $page_seo_key = 'politique_confidentialite';
?>

<!-- Breadcrumb -->
<div class="breadcrumb">
    <a href="/">Accueil</a> / <span class="current">Confidentialité</span>
</div>

<!-- Page Header -->
<div class="page-header">
    <h1>Politique de <span>confidentialité</span></h1>
    <p>Quelles données sont traitées lors de votre visite ou d’une prise de contact, et quels sont vos droits.</p>
</div>

<!-- Page Content -->
<main class="container detail-content">
    <section class="info-block">
        <h3>Responsable du traitement</h3>
 <p>Le responsable du traitement est Gaston Krabansky. Pour toute question ou demande relative à vos données, écrivez à <a href="mailto:contact@gastonkrabansky.fr">contact@gastonkrabansky.fr</a>.</p>
    </section>

    <section class="info-block">
        <h3>Formulaire de contact</h3>
        <p>Lorsque vous utilisez le formulaire, les données saisies (nom ou entreprise, adresse e-mail, objet et message) sont enregistrées dans la base de données du site, hébergée chez OVH en France, afin que l’éditeur puisse vous répondre.</p>
 <p>Ces données servent uniquement à répondre à votre demande et ne sont pas destinées à la prospection. Ne transmettez pas de données sensibles ou sans rapport avec votre demande. Le formulaire est protégé par hCaptcha, qui reçoit votre adresse IP pour vérifier que vous n’êtes pas un robot.</p>
        <p>Base légale : votre demande (mesures précontractuelles ou intérêt légitime à répondre). Les messages sont conservés le temps nécessaire au suivi de l’échange, et au maximum 3 ans après le dernier contact, puis supprimés définitivement.</p>
 <p>Pendant la saisie, un brouillon du formulaire est gardé uniquement dans votre navigateur (stockage de session de l’onglet), pour ne pas perdre votre message en cas de rechargement. Il n’est pas transmis tant que vous n’envoyez pas le formulaire et disparaît à la fermeture de l’onglet ou après l’envoi.</p>
    </section>

    <section class="info-block">
        <h3>Mesure d’audience</h3>
        <p>Le site mesure sa fréquentation avec un outil développé en interne, hébergé sur le même serveur : aucune donnée n’est envoyée à un service d’analyse tiers. Aucune revente, aucune publicité, aucun profilage : ces statistiques servent uniquement à l’éditeur du site et sont anonymes.</p>
 <p><strong>Données traitées :</strong> pages consultées, provenance (site référent, paramètres de campagne), temps passé, profondeur de défilement, clics sur les éléments suivis, type d’appareil, système, navigateur, langue, et localisation approximative (pays, région, ville). <strong>L’adresse IP n’est pas enregistrée</strong> : elle est utilisée en mémoire pour déduire la localisation et produire une empreinte quotidienne (hachage avec un sel aléatoire renouvelé chaque jour et jamais conservé), qui limite les doublons et les abus et ne peut plus être recalculée le lendemain.</p>
        <p><strong>Mesure exemptée de consentement, active par défaut.</strong> Cette mesure d’audience respecte les conditions fixées par la CNIL pour être dispensée de consentement (article 82 de la loi Informatique et Libertés) : finalité limitée à la mesure de fréquentation et de performance du site, pour le seul compte de l’éditeur ; statistiques anonymes uniquement ; aucun recoupement avec d’autres traitements (notamment les messages du formulaire de contact) ; aucun suivi sur d’autres sites ; aucune transmission à des tiers. Un identifiant aléatoire (cookie <em>gk_vid</em>, 13 mois, non prolongé à chaque visite) permet de reconnaître un visiteur qui revient, et un identifiant de visite (<em>gk_sid</em>) est gardé dans l’onglet le temps de la visite.</p>
        <p><strong>Droit d’opposition :</strong> vous pouvez désactiver cette mesure à tout moment, en un clic, depuis le bouton « Gérer mes cookies » (pied de page ou icône en bas de l’écran). L’opposition est immédiate : les identifiants sont supprimés de votre navigateur, les données de mesure liées à votre visite et à votre identifiant sont effacées du serveur, et votre choix est mémorisé 6 mois.
        <?php if (analyticsSettings()['anon_on_refusal']): ?>Après opposition, seul un comptage totalement anonyme (page, type d’appareil, pays) peut subsister, sans cookie, sans identifiant et sans possibilité de relier deux visites.<?php else: ?>Après opposition, plus aucune mesure n’est réalisée.<?php endif; ?> Votre décision est comptée de façon anonyme (total quotidien).</p>
        <p><strong>Finalité :</strong> comprendre quelles pages sont utiles et améliorer le site. <strong>Base légale :</strong> l’intérêt légitime de l’éditeur à mesurer la fréquentation de son site (article 6.1.f du RGPD), le dépôt des traceurs étant dispensé de consentement au titre de l’exemption « mesure d’audience » de la CNIL. Vous disposez d’un droit d’opposition, exerçable en un clic comme indiqué ci-dessus.</p>
        <p><strong>Conservation :</strong> cookie <em>gk_vid</em> 13 mois au maximum, sans prolongation ; données détaillées <?= (int) round(analyticsSettings()['retention_days'] / 30.4) ?> mois au maximum, purgées automatiquement chaque jour ; ensuite seuls des totaux agrégés non personnels sont gardés. Les détails des cookies et le moyen de modifier votre choix se trouvent dans la <a href="/politique-cookies">politique des cookies</a>.</p>
        <p>La localisation peut s’appuyer sur la base « IP to City Lite » de <a href="https://db-ip.com" target="_blank" rel="noopener noreferrer">DB-IP.com</a>, utilisée localement.</p>
    </section>

    <section class="info-block">
        <h3>Destinataires et hébergement</h3>
 <p>Les données ne sont ni vendues ni cédées. Elles sont accessibles à l’éditeur et hébergées par OVH SAS (France) en tant que sous-traitant technique.</p>
        <p>Le site utilise également <strong>Cloudflare, Inc.</strong> (101 Townsend St, San Francisco, CA 94107, États-Unis) comme réseau de diffusion de contenu (CDN) et service de protection contre les attaques. Toutes les requêtes transitent par Cloudflare, qui traite à cette fin des données techniques de connexion (adresse IP, en-têtes de la requête, date et heure). Ce traitement repose sur l’intérêt légitime de l’éditeur à sécuriser le site et à garantir sa disponibilité. Cloudflare pouvant traiter ces données hors de l’Union européenne, les transferts sont encadrés par le Data Privacy Framework UE–États-Unis, auquel Cloudflare est certifié, ainsi que par des clauses contractuelles types. Plus d’informations : <a href="https://www.cloudflare.com/fr-fr/privacypolicy/" target="_blank" rel="noopener noreferrer">politique de confidentialité de Cloudflare</a>.</p>
 <p>Comme tout serveur web, l’hébergeur enregistre des journaux techniques (adresse IP, date, page demandée, navigateur) pour assurer la sécurité et le bon fonctionnement du service. Ils sont conservés pour une durée limitée, conformément à ses obligations. Les tentatives de connexion à l’espace d’administration sont par ailleurs limitées à l’aide d’une empreinte non réversible de l’adresse IP, effacée après 15 minutes.</p>
    </section>

    <section class="info-block">
 <h3>Vos droits</h3>
        <p>Vous pouvez demander l’accès, la rectification, l’effacement, la limitation ou l’opposition au traitement de vos données, ainsi que retirer votre consentement à tout moment, lorsque ces droits s’appliquent. Adressez votre demande à <a href="mailto:contact@gastonkrabansky.fr">contact@gastonkrabansky.fr</a> en précisant les informations nécessaires à son traitement.</p>
        <p>Vous pouvez également introduire une réclamation auprès de la CNIL (<a href="https://www.cnil.fr/" target="_blank" rel="noopener noreferrer">cnil.fr</a>).</p>
    </section>

    <section class="info-block">
        <h3>Services tiers</h3>
        <p>Les polices et les icônes sont hébergées directement sur ce site : leur chargement ne transmet donc pas votre adresse IP à Google Fonts ou à un CDN tiers. Seuls hCaptcha (protection anti-spam du formulaire de contact) et Google Docs Viewer (aperçu du CV) sont chargés depuis des services tiers ; ils peuvent recevoir votre adresse IP lorsqu’ils sont utilisés et appliquent leurs propres règles de confidentialité, y compris d’éventuels transferts de données hors de l’Union européenne.</p>
    </section>

    <p><small>Dernière mise à jour : 1er janvier 2027.</small></p>
</main>
