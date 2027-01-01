<?php
    $page_seo_key = 'accueil';
?>

<!-- Hero -->
<header id="hero"<?= easterEnabled('hero_firefly') ? ' data-secret="/firefly"' : '' ?>>
    <div class="hero-grid" aria-hidden="true"></div>
    <canvas id="hero-canvas" aria-hidden="true"></canvas>
    <div class="hero-overlay" aria-hidden="true"></div>
    <div class="hero-fade" aria-hidden="true"></div>
    <div class="hero-wave" aria-hidden="true">
 <svg class="wave wave-back" viewBox="0 0 2880 120" preserveAspectRatio="none"><path d="M0,70 Q360,10 720,70 T1440,70 T2160,70 T2880,70 V120 H0 Z"/></svg>
        <svg class="wave wave-front" viewBox="0 0 2880 120" preserveAspectRatio="none"><path d="M0,88 Q180,44 360,88 T720,88 T1080,88 T1440,88 T1800,88 T2160,88 T2520,88 T2880,88 V120 H0 Z"/></svg>
    </div>
    <div class="hero-content">
        <div class="hero-terminal" aria-hidden="true">
     <span class="prompt">~/gaston $</span>
     <span id="hero-typed" data-phrases="Développeur Java|Créateur de plugins Minecraft|Passionné de storytelling|Étudiant en BTS SIO SLAM">Développeur Java</span><span class="caret"></span>
        </div>
 <h1>Bonjour, je suis <span class="highlight">Gaston Krabansky</span></h1>
        <p>Étudiant en BTS SIO (option SLAM) / Développeur Java</p>
        <div class="hero-btns">
            <a href="/projets" class="btn btn-fill">Voir mes projets <i class="fas fa-arrow-right"></i></a>
            <a href="/assets/documents/cv/cv.pdf" download class="btn btn-outline">Télécharger mon CV <i class="fas fa-download"></i></a>
        </div>
    </div>
    <a href="#about" class="hero-scroll" aria-label="Défiler vers la présentation"><i class="fas fa-chevron-down"></i></a>
</header>

<?php if (easterEnabled('scroll_trail')): ?>
<div class="scroll-trail" data-scroll-trail aria-hidden="true">
    <svg xmlns="http://www.w3.org/2000/svg"><path class="trail-guide"/><path class="trail-drawn"/><path class="trail-hit"/></svg>
    <span class="trail-moth"></span>
</div>
<script src="/assets/js/scroll-trail.js?v=<?= @filemtime(__DIR__ . '/../assets/js/scroll-trail.js') ?: 1 ?>" defer></script>
<?php endif; ?>
<script src="/assets/js/hero.js?v=<?= @filemtime(__DIR__ . '/../assets/js/hero.js') ?: 1 ?>" defer></script>

<!--About Me Section -->
<section id="about" class="container">
    <h2 class="section-title">À propos de <span>moi</span></h2>
    <div class="about-grid">
        <div class="about-img">
            <img src="/assets/images/profile/photo.webp"
            alt="Portrait de Gaston Krabansky, développeur Java"
            width="512" height="512" loading="eager" fetchpriority="high">
        </div>
        <div class="about-text">
            <p>
                Je m'appelle Gaston Krabansky, j'ai 19 ans et je suis passionné par la programmation informatique.
                Actuellement étudiant en <a href="/bts-sio">BTS SIO, option SLAM</a> au lycée Gaston Berger à Lille,
                je me spécialise dans le développement backend / logiciel et l'administration système.<br><br>

                Ma passion a commencé très jeune, portée notamment par mon intérêt pour le
                jeu vidéo Minecraft. J'ai d'abord commencé à créer de petits scripts pour mon propre serveur, avant de
                développer des plugins en Java que je partage aujourd'hui publiquement, à l'image de mon projet
                <a href="/projets/essentialsx-gui">EssentialsX GUI</a>, qui cumule plus de 30.000 téléchargements en octobre 2026.<br><br>

                En dehors du code, les jeux vidéo et le cinéma constituent mes principaux centres d'intérêt.
                J'ai un faible pour les œuvres dotées d'un scénario profond et immersif.
                Qu'il s'agisse de blockbusters ou de créations indépendantes, certains récits m'ont profondément
                marqué et continuent de m'inspirer au quotidien, tant sur le plan personnel que professionnel.
            </p>

            <div class="about-footer-row">
                <span></span>
                <span class="text-icons-inline has-tooltip-subtle" data-tooltip="Mes coups de cœur">
                    <i class="favorite-icon icon-tlou" aria-hidden="true"></i><span class="sr-only">The Last of Us</span>
                    <i class="favorite-icon icon-lis" aria-hidden="true"></i><span class="sr-only">Life is Strange</span>
                    <i class="favorite-icon icon-dbh" aria-hidden="true"></i><span class="sr-only">Detroit: Become Human</span>
                    <i class="favorite-icon icon-br-ba" aria-hidden="true"></i><span class="sr-only">Breaking Bad</span>
                    <i class="favorite-icon icon-bcs" aria-hidden="true"></i><span class="sr-only">Better Call Saul</span>
                </span>
            </div>

            <div class="social-icons">
                <a href="https://www.linkedin.com/in/gaston-krabansky/" target="_blank" rel="noopener noreferrer me" aria-label="Profil LinkedIn de Gaston Krabansky"><i class="fab fa-linkedin-in"></i></a>
                <a href="https://github.com/SniperTVmc/" target="_blank" rel="noopener noreferrer me" aria-label="Profil GitHub de Gaston Krabansky"><i class="fab fa-github"></i></a>
                <a href="mailto:contact@gastonkrabansky.fr" aria-label="E-Mail de Gaston Krabansky"><i class="fas fa-envelope"></i></a>
                <a href="tel:+33648545504" aria-label="Téléphone de Gaston Krabansky"><i class="fas fa-phone"></i></a>
            </div>
        </div>
    </div>
</section>

<!-- Discover the site Section -->
<section class="bg-dark">
    <div class="container">
        <h2 class="section-title">Découvrir le <span>site</span></h2>
        <p class="section-lead">
            Ce site a été conçu pour présenter mon parcours, mes compétences et mes projets.
            Il est structuré de manière à faciliter la navigation et l'accès aux informations pertinentes.
        </p>
        <div class="overview-grid">
            <a href="/competences" class="overview-card">
                <i class="fas fa-code"></i>
                <h3>Compétences</h3>
                <p>Découvrez mes compétences techniques, mes outils et mes méthodes de travail.</p>
            </a>
            <a href="/experiences" class="overview-card">
                <i class="fas fa-graduation-cap"></i>
                <h3>Parcours</h3>
                <p>Mon parcours scolaire et mes expériences professionnelles.</p>
            </a>
            <a href="/projets" class="overview-card">
                <i class="fas fa-diagram-project"></i>
                <h3>Projets</h3>
                <p>Découvrez mes projets personnels et professionnels, ainsi que mes contributions open-source.</p>
            </a>
            <a href="/bts-sio" class="overview-card">
                <i class="fas fa-school"></i>
                <h3>BTS SIO</h3>
                <p>Épreuve E5 : présentation, compétences acquises et veilles technologiques.</p>
            </a>
            <a href="/cv" class="overview-card">
                <i class="fas fa-file-lines"></i>
                <h3>Mon CV</h3>
                <p>Consultez et téléchargez mon curriculum vitae au format PDF.</p>
            </a>
            <a href="/contact" class="overview-card">
                <i class="fas fa-paper-plane"></i>
                <h3>Contact</h3>
                <p>Une question, une opportunité ? Envoyez-moi un message.</p>
            </a>
        </div>
    </div>
</section>

<!-- Featured Project Section : EssentialsX-GUI -->
<section id="featured-project" class="container">
    <h2 class="section-title">Mon principal <span>Projet</span></h2>
    <p class="section-lead">
        Découvrez mon projet open-source <b>EssentialsX-GUI</b>, un plugin Minecraft qui simplifie la gestion des serveurs Spigot/Paper grâce à des interfaces graphiques intuitives.
    </p>

    <div class="featured-project-card-landscape">
        <div class="featured-header-row">
            <div>
                <h3>EssentialsX-GUI</h3>
                <p class="featured-subtitle">Plugin Minecraft open-source développé en Java</p>
            </div>
            <div class="featured-badges">
                <span class="tech-tag">Java</span>
                <span class="tech-tag">Spigot API</span>
                <span class="tech-tag">Gradle</span>
                <span class="stat-tag">+32 000 téléchargements</span>
            </div>
        </div>

        <div class="featured-image-landscape">
            <img src="/assets/images/projects/essentialsx-gui.webp"
            alt="Aperçu du plugin EssentialsX-GUI"
            width="1024" height="576" loading="lazy" decoding="async">
        </div>

        <div class="featured-grid-bottom">
            <div class="featured-block">
                <h4><i class="fas fa-info-circle"></i> De quoi s'agit-il ?</h4>
                <p>
                    Conçu pour améliorer l'expérience des administrateurs de serveurs Spigot/Paper, il fournit une interface graphique conviviale pour gérer les commandes et fonctionnalités d'EssentialsX sans passer par la ligne de commande.
                </p>
            </div>

            <div class="featured-block">
                <h4><i class="fas fa-cogs"></i> Fonctionnalités clés</h4>
                <ul class="featured-list">
                    <li>Gestion fluide des homes, kits et warps.</li>
                    <li>Affichage des balances et gestion de l'économie.</li>
                    <li>Support de la vente d'items et de la commande /whois.</li>
                </ul>
            </div>

            <div class="featured-metrics-col">
                <div class="metric-item">
                    <i class="fas fa-server"></i>
                    <div>
                        <strong>~550</strong>
                        <span>Serveurs actifs</span>
                    </div>
                </div>
                <div class="metric-item">
                    <i class="fas fa-users"></i>
                    <div>
                        <strong>~700</strong>
                        <span>Joueurs en moyenne</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="featured-actions-row">
            <a href="/projets/essentialsx-gui" class="btn btn-fill">Découvrir les détails <i class="fas fa-arrow-right"></i></a>
            <a href="https://github.com/SniperTVmc/" target="_blank" rel="noopener noreferrer" class="btn btn-outline" aria-label="Voir sur GitHub"><i class="fab fa-github"></i> Code source</a>
            <a href="https://modrinth.com/project/essentialsx-gui" target="_blank" rel="noopener noreferrer" class="btn btn-outline" aria-label="Télécharger sur Modrinth">
                <i class="favorite-icon icon-modrinth" aria-hidden="true"></i> Télécharger sur Modrinth
            </a>
        </div>
    </div>
</section>
