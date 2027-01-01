<nav class="navbar" aria-label="Navigation principale">
    <a href="/" class="logo">Gaston <span class="highlight">Krabansky</span></a>
    <ul class="nav-links" id="main-menu">
        <li><a href="/" data-nav="accueil">Accueil</a></li>
        <li><a href="/competences" data-nav="competences">Compétences</a></li>
        <li><a href="/experiences" data-nav="experiences">Expériences</a></li>
        <li><a href="/projets" data-nav="projets">Projets</a></li>

        <li class="dropdown">
            <button type="button" class="dropdown-toggle" data-nav="bts-sio" aria-haspopup="true" aria-expanded="false" aria-controls="nav-bts-sio-menu">
                BTS SIO <i class="fas fa-chevron-down dropdown-arrow" aria-hidden="true"></i>
            </button>
            <ul class="dropdown-menu" id="nav-bts-sio-menu">
                <li><a href="/bts-sio">Présentation</a></li>
                <li><a href="/bts-sio/realisations">Réalisations</a></li>
                <li><a href="/bts-sio/veilles">Veilles</a></li>
            </ul>
        </li>

        <li><a href="/cv" data-nav="cv">CV</a></li>
        <li><a href="/contact" data-nav="contact">Contact</a></li>

        <?php if (isset($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true): ?>
            <li class="nav-admin-area">
                <a href="/admin/dashboard" class="nav-admin-profile" title="Ouvrir l’administration">
                    <span class="nav-admin-avatar"><i class="fas fa-user-shield" aria-hidden="true"></i></span>
                    <span class="nav-admin-copy">
                        <small>Espace admin</small>
                        <strong><?= htmlspecialchars((string) ($_SESSION['admin_user'] ?? 'Admin'), ENT_QUOTES, 'UTF-8') ?></strong>
                    </span>
                </a>
                <?php
                    $notificationWidgetClass = 'notification-widget--navbar';
                    $notificationWidgetId = 'public-notification-widget';
                    require APP_ROOT . '/layouts/shared/notification-widget.php';
                ?>
            </li>
        <?php endif; ?>

    </ul>
    <button type="button" class="burger" aria-label="Ouvrir le menu" aria-controls="main-menu" aria-expanded="false"><i class="fas fa-bars" aria-hidden="true"></i></button>
</nav>
