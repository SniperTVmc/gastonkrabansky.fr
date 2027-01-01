<aside class="admin-sidebar">
    <div class="admin-sidebar-brand">
        <a href="/admin/dashboard">
            <span class="admin-brand-mark"><i class="fas fa-layer-group" aria-hidden="true"></i></span>
            <span class="admin-brand-copy"><strong>Administration</strong><small>Gaston Krabansky</small></span>
        </a>
    </div>

    <span class="admin-nav-caption">Espace de travail</span>
    <ul class="admin-nav-links">
        <li>
            <a href="/admin/dashboard" data-nav="admin-dashboard">
                <i class="fas fa-chart-line"></i> Tableau de bord
            </a>
        </li>
        <?php
            $adminPath = trim(parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '', '/');
            $realisationsActive = str_starts_with($adminPath, 'admin/realisations');
            $veillesActive = str_starts_with($adminPath, 'admin/veilles');
            $btsSioActive = $realisationsActive || $veillesActive;
            $projetsActive = str_starts_with($adminPath, 'admin/projets');
            $experiencesActive = str_starts_with($adminPath, 'admin/experiences');
            $portfolioActive = $projetsActive || $experiencesActive;
            $openGroups = array_filter(explode(',', (string) ($_COOKIE['admin_nav_groups'] ?? '')));
            $btsSioOpen = $btsSioActive || in_array('bts-sio', $openGroups, true);
            $portfolioOpen = $portfolioActive || in_array('portfolio', $openGroups, true);
     $easterActive = str_starts_with($adminPath, 'admin/easter-egg');
     $easterJournalActive = str_starts_with($adminPath, 'admin/easter-egg/journal');
     $easterOpen = $easterActive || in_array('easter-egg', $openGroups, true);
        ?>
        <li class="admin-nav-group<?= $btsSioOpen ? ' is-open' : '' ?>" data-nav-group="bts-sio">
            <button type="button" class="admin-nav-toggle<?= $btsSioActive ? ' active' : '' ?>" aria-controls="admin-bts-sio-submenu" aria-expanded="<?= $btsSioOpen ? 'true' : 'false' ?>">
                <i class="fas fa-graduation-cap" aria-hidden="true"></i> BTS SIO
                <i class="fas fa-chevron-down admin-nav-chevron" aria-hidden="true"></i>
            </button>
            <div class="admin-nav-submenu" id="admin-bts-sio-submenu">
                <a href="/admin/realisations" data-nav="admin-realisations" class="<?= $realisationsActive ? 'active' : '' ?>">
                    <i class="fas fa-briefcase" aria-hidden="true"></i> Réalisations
                </a>
                <a href="/admin/veilles" data-nav="admin-veilles" class="<?= $veillesActive ? 'active' : '' ?>">
                    <i class="fas fa-lightbulb" aria-hidden="true"></i> Veilles technologiques
                </a>
            </div>
        </li>
        <li class="admin-nav-group<?= $portfolioOpen ? ' is-open' : '' ?>" data-nav-group="portfolio">
            <button type="button" class="admin-nav-toggle<?= $portfolioActive ? ' active' : '' ?>" aria-controls="admin-portfolio-submenu" aria-expanded="<?= $portfolioOpen ? 'true' : 'false' ?>">
                <i class="fas fa-address-card" aria-hidden="true"></i> Portfolio
                <i class="fas fa-chevron-down admin-nav-chevron" aria-hidden="true"></i>
            </button>
            <div class="admin-nav-submenu" id="admin-portfolio-submenu">
                <a href="/admin/projets" data-nav="admin-projets" class="<?= $projetsActive ? 'active' : '' ?>">
                    <i class="fas fa-diagram-project" aria-hidden="true"></i> Projets
                </a>
                <a href="/admin/experiences" data-nav="admin-experiences" class="<?= $experiencesActive ? 'active' : '' ?>">
                    <i class="fas fa-route" aria-hidden="true"></i> Expériences
                </a>
            </div>
        </li>
        <li class="admin-nav-group<?= $easterOpen ? ' is-open' : '' ?>" data-nav-group="easter-egg">
     <button type="button" class="admin-nav-toggle<?= $easterActive ? ' active' : '' ?>" aria-controls="admin-easter-submenu" aria-expanded="<?= $easterOpen ? 'true' : 'false' ?>">
         <i class="fas fa-egg" aria-hidden="true"></i> Easter egg
         <i class="fas fa-chevron-down admin-nav-chevron" aria-hidden="true"></i>
     </button>
     <div class="admin-nav-submenu" id="admin-easter-submenu">
  <a href="/admin/easter-egg" data-nav="admin-easter" class="<?= $easterActive && !$easterJournalActive && !str_starts_with($adminPath, 'admin/easter-egg/stats') ? 'active' : '' ?>">
      <i class="fas fa-sliders" aria-hidden="true"></i> Réglages
  </a>
  <a href="/admin/easter-egg/stats" data-nav="admin-easter-stats" class="<?= str_starts_with($adminPath, 'admin/easter-egg/stats') ? 'active' : '' ?>">
      <i class="fas fa-chart-simple" aria-hidden="true"></i> Statistiques
  </a>
  <a href="/admin/easter-egg/journal" data-nav="admin-easter-journal" class="<?= $easterJournalActive ? 'active' : '' ?>">
      <i class="fas fa-book-open" aria-hidden="true"></i> Journal
  </a>
     </div>
        </li>
        <?php
     $analyticsActive = str_starts_with($adminPath, 'admin/analytics');
     $analyticsCampaignsActive = str_starts_with($adminPath, 'admin/analytics/campaigns');
     $analyticsSettingsActive = str_starts_with($adminPath, 'admin/analytics/settings');
     $analyticsOverviewActive = $analyticsActive && !$analyticsCampaignsActive && !$analyticsSettingsActive;
     $analyticsOpen = $analyticsActive || in_array('analytics', $openGroups, true);
        ?>
        <li class="admin-nav-group<?= $analyticsOpen ? ' is-open' : '' ?>" data-nav-group="analytics">
     <button type="button" class="admin-nav-toggle<?= $analyticsActive ? ' active' : '' ?>" aria-controls="admin-analytics-submenu" aria-expanded="<?= $analyticsOpen ? 'true' : 'false' ?>">
         <i class="fas fa-chart-pie" aria-hidden="true"></i> Statistiques
         <i class="fas fa-chevron-down admin-nav-chevron" aria-hidden="true"></i>
     </button>
            <div class="admin-nav-submenu" id="admin-analytics-submenu">
         <a href="/admin/analytics" data-nav="admin-analytics" class="<?= $analyticsOverviewActive ? 'active' : '' ?>">
      <i class="fas fa-chart-area" aria-hidden="true"></i> Audience
  </a>
  <a href="/admin/analytics/campaigns" data-nav="admin-analytics-campaigns" class="<?= $analyticsCampaignsActive ? 'active' : '' ?>">
      <i class="fas fa-bullhorn" aria-hidden="true"></i> Campagnes
         </a>
         <a href="/admin/analytics/settings" data-nav="admin-analytics-settings" class="<?= $analyticsSettingsActive ? 'active' : '' ?>">
      <i class="fas fa-user-shield" aria-hidden="true"></i> Mesure &amp; vie privée
  </a>
            </div>
 </li>
 <?php $messagesActive = str_starts_with(trim(parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '', '/'), 'admin/messages'); ?>
        <li>
            <a href="/admin/messages" class="<?= $messagesActive ? 'active' : '' ?>">
                <i class="fas fa-inbox"></i> Messages de contact
            </a>
        </li>
    </ul>

    <div class="admin-sidebar-footer">
        <a href="/" class="admin-site-btn" target="_blank" rel="noopener noreferrer">
            <i class="fas fa-arrow-up-right-from-square"></i> Voir le site
        </a>
        <?php if (isset($_SESSION['admin_user'])): ?>
            <section class="admin-account-card" aria-label="Compte administrateur">
                <div class="admin-account-card-heading">
                    <span class="admin-account-avatar"><i class="fas fa-user-shield" aria-hidden="true"></i></span>
                    <span class="admin-account-copy">
                        <small>Compte administrateur</small>
                        <strong><?= htmlspecialchars((string) $_SESSION['admin_user'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </span>
                    <?php
                        $notificationWidgetClass = 'notification-widget--account';
                        $notificationWidgetId = 'admin-notification-widget';
                        require APP_ROOT . '/layouts/shared/notification-widget.php';
                    ?>
                </div>
                <form method="post" action="/admin/logout" class="admin-logout-form">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
      <button type="submit" class="admin-account-logout"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Déconnexion</button>
         </form>
            </section>
        <?php endif; ?>
    </div>
</aside>
