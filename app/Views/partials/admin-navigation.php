<aside class="admin-sidebar">
    <div class="admin-sidebar-brand">
        <a href="/admin/dashboard">Administration</a>
    </div>

    <ul class="admin-nav-links">
        <li>
            <a href="/admin/dashboard" data-nav="admin-dashboard" class="<?= $pageName === 'admin-dashboard' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i> Tableau de bord
            </a>
        </li>
        <li>
            <a href="/admin/realisations" data-nav="admin-realisations" class="<?= ($pageName === 'admin-realisations') ? 'active' : '' ?>">
                <i class="fas fa-briefcase"></i> Réalisations
            </a>
        </li>
        <?php
            $statsActive = $statsSection !== null;
            $statsSections = [
                '' => ['Résumé', 'fa-chart-pie'],
                'acquisition' => ['Acquisition', 'fa-bullseye'],
                'audience' => ['Audience', 'fa-users'],
                'content' => ['Contenu', 'fa-file-lines'],
                'interactions' => ['Interactions', 'fa-hand-pointer'],
                'technology' => ['Technologie', 'fa-microchip'],
                'geography' => ['Géographie', 'fa-earth-europe'],
            ];
        ?>
        <li class="admin-nav-group <?= $statsActive ? 'is-open' : '' ?>">
            <a href="/admin/stats" data-nav="admin-stats" class="<?= $statsActive ? 'active' : '' ?>">
                <i class="fas fa-chart-pie"></i> Statistiques
            </a>
            <button type="button" class="admin-nav-toggle" aria-expanded="<?= $statsActive ? 'true' : 'false' ?>" aria-controls="stats-submenu"><i class="fas fa-chevron-down admin-nav-chevron" aria-hidden="true"></i><span class="sr-only">Afficher les catégories statistiques</span></button>
            <div class="admin-nav-submenu" id="stats-submenu">
                <?php foreach ($statsSections as $path => [$label, $icon]): ?>
                        <i class="fas <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"></i> <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </li>
    </ul>

    <div class="admin-sidebar-footer">
        <?php if ($username !== ''): ?>
            <div class="admin-user-tag">
                <i class="fas fa-user-shield"></i> <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <form method="post" action="/admin/logout" class="admin-logout-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="admin-logout-btn">
                <i class="fas fa-power-off"></i> Déconnexion
            </button>
        </form>
    </div>
</aside>
