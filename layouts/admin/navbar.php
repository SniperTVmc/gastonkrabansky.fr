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
        <?php $realisationsActive = str_starts_with(trim(parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '', '/'), 'admin/realisations'); ?>
        <li>
            <a href="/admin/realisations" data-nav="admin-realisations" class="<?= $realisationsActive ? 'active' : '' ?>">
                <i class="fas fa-briefcase"></i> Réalisations
            </a>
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
                <a href="/admin/logout" class="admin-account-logout"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> Déconnexion</a>
            </section>
        <?php endif; ?>
    </div>
</aside>
