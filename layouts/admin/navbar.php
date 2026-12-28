<aside class="admin-sidebar">
    <div class="admin-sidebar-brand">
        <a href="/admin/dashboard">Administration</a>
    </div>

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
    </ul>

    <div class="admin-sidebar-footer">
        <?php if (isset($_SESSION['admin_user'])): ?>
            <div class="admin-user-tag">
                <i class="fas fa-user-shield"></i> <?= htmlspecialchars($_SESSION['admin_user']) ?>
            </div>
        <?php endif; ?>
        <a href="/admin/logout" class="admin-logout-btn">
            <i class="fas fa-power-off"></i> Déconnexion
        </a>
    </div>
</aside>
