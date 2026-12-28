<?php
declare(strict_types=1);

require_once __DIR__ . '/../Core/ViewRenderer.php';
require_once __DIR__ . '/../Core/SessionManager.php';
require_once __DIR__ . '/../Core/CsrfTokenManager.php';
require_once __DIR__ . '/../Models/AdminAchievementRepository.php';
require_once __DIR__ . '/../Models/AnalyticsReportRepository.php';

final class AdminPagesController
{
    private const ROUTES = [
        'admin.login' => 'login',
        'admin.logout' => 'logout',
        'admin.dashboard' => 'dashboard',
        'admin.realisations.index' => 'achievements',
        'admin.realisation.new' => 'achievement',
        'admin.realisation.edit' => 'achievement',
        'admin.stats' => 'statistics',
    ];

    private const STATS_SECTIONS = ['summary', 'acquisition', 'audience', 'content', 'interactions', 'technology', 'geography'];

    public static function supports(string $route): bool
    {
        return isset(self::ROUTES[$route]);
    }

    public function dispatch(string $route, array $routeQuery): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        $loggedIn = ($_SESSION['admin_logged'] ?? false) === true;
        if (!$loggedIn && $route !== 'admin.login') {
            $this->redirect('/admin');
        }
        if ($loggedIn && $route === 'admin.login') {
            $this->redirect('/admin/dashboard');
        }

        $action = self::ROUTES[$route];
        $this->$action($route, $routeQuery);
    }

    private function login(): void
    {
        $error = '';
        if ($this->isPost()) {
            $username = $this->postText('username');
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            if (!$this->hasValidToken()) {
                $error = 'La session du formulaire a expiré. Rechargez la page et recommencez.';
            } elseif ($username === '' || $password === '') {
                $error = 'Veuillez remplir tous les champs.';
            } else {
                require __DIR__ . '/../../includes/database.php';
                $statement = $pdo->prepare('SELECT * FROM users WHERE username = ?');
                $statement->execute([$username]);
                $user = $statement->fetch();
                if ($user && password_verify($password, $user['password'])) {
                    if (password_needs_rehash($user['password'], PASSWORD_ARGON2ID)) {
                        $newHash = password_hash($password, PASSWORD_ARGON2ID);
                        $update = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                        $update->execute([$newHash, $user['id']]);
                    }
                    SessionManager::regenerate();
                    unset($_SESSION['admin_csrf']);
                    $_SESSION['admin_logged'] = true;
                    $_SESSION['admin_user'] = $user['username'];
                    $this->redirect('/admin/dashboard');
                }
                $error = 'Identifiant ou mot de passe incorrect.';
            }
        }
        $this->render('admin-login', 'admin-login', compact('error'));
    }

    private function logout(): void
    {
        if (!$this->isPost() || !$this->hasValidToken()) {
            http_response_code(403);
            echo 'Requête refusée.';
            return;
        }
        SessionManager::destroy();
        $this->redirect('/admin');
    }

    private function dashboard(): void
    {
        $this->render('admin-dashboard', 'admin-dashboard');
    }

    private function achievements(string $route, array $routeQuery): void
    {
        $error = '';
        if ($this->isPost()) {
            if (!$this->hasValidToken()) {
                $error = 'La session a expiré. Rechargez la page et recommencez.';
            } elseif (deleteAchievement($this->postText('id'))) {
                $this->redirect('/admin/realisations?deleted=1');
            } else {
                $error = 'Impossible de supprimer cette réalisation.';
            }
        }
        $items = loadAchievements();
        $saved = isset($routeQuery['saved']);
        $deleted = isset($routeQuery['deleted']);
        $this->render('admin-achievements', 'admin-realisations', compact('items', 'saved', 'deleted', 'error'));
    }

    private function achievement(string $route, array $routeQuery): void
    {
        $isNew = $route === 'admin.realisation.new';
        $id = $isNew ? '' : ($routeQuery['id'] ?? '');
        $item = $isNew ? [
            'id' => '', 'rank' => 0, 'title' => '', 'description' => '',
            'icon' => 'fas fa-laptop-code', 'period' => '', 'link' => [],
            'blocs_mobilises' => [], 'realisation_details' => [],
        ] : (is_string($id) ? loadAchievement($id) : null);
        if ($item === null) {
            http_response_code(404);
            echo 'Réalisation introuvable.';
            return;
        }

        $framework = loadSkillsFramework();
        $dateValues = achievementPeriodDates((string) ($item['period'] ?? ''));
        $error = '';
        if ($this->isPost()) {
            $error = $this->hasValidToken()
                ? $this->saveEditor($item, $isNew, $id, $framework)
                : 'La session du formulaire a expiré. Rechargez la page et recommencez.';
        }
        $this->render('admin-achievement-editor', 'admin-realisations', compact('item', 'isNew', 'id', 'framework', 'dateValues', 'error'));
    }

    private function saveEditor(array &$item, bool $isNew, string $id, array $framework): string
    {
        $postedId = $this->postText('id');
        $title = $this->postText('title');
        $icon = $this->postText('icon');
        $startDate = $this->postText('period_start');
        $endDate = $this->postText('period_end') ?: date('Y-12-31');
        if (!isAchievementId($postedId) || (!$isNew && $postedId !== $id)) {
            return 'Identifiant de réalisation invalide.';
        }
        if ($isNew && loadAchievement($postedId)) {
            return 'Cet identifiant est déjà utilisé.';
        }
        if ($title === '' || $icon === '' || $startDate === '') {
            return 'Les champs identifiant, titre, icône et début de période sont obligatoires.';
        }
        $period = formatAchievementPeriod($startDate, $endDate);
        if ($period === '' || $endDate < $startDate) {
            return 'Les dates de période sont invalides.';
        }

        $item['id'] = $postedId;
        $item['title'] = $title;
        $item['description'] = $this->postText('description');
        $item['rank'] = max(0, (int) $this->postText('rank'));
        $item['icon'] = $icon;
        $item['updated_at'] = date('c');
        $item['period'] = $period;
        $linkUrl = $this->postText('link_url');
        $linkLabel = $this->postText('link_label');
        if ($linkUrl !== '' || $linkLabel !== '') {
            $item['link'] = ['url' => $linkUrl, 'label' => $linkLabel];
        } else {
            unset($item['link']);
        }

        $frameworkBlocks = array_values($framework);
        $item['blocs_mobilises'] = array_values(array_unique(array_filter(
            (array) ($_POST['blocs_mobilises'] ?? []),
            static fn($value): bool => is_string($value) && ctype_digit($value) && array_key_exists((int) $value, $frameworkBlocks)
        )));
        $item['realisation_details'] = [];
        $selected = (array) ($_POST['skills'] ?? []);
        $descriptions = (array) ($_POST['descriptions'] ?? []);
        foreach ($framework as $blockKey => $block) {
            foreach (array_values((array) ($block['competences'] ?? [])) as $skillIndex => $subSkills) {
                foreach (array_keys((array) $subSkills) as $subIndex) {
                    if (isset($selected[$blockKey][$skillIndex][$subIndex])) {
                        $value = $descriptions[$blockKey][$skillIndex][$subIndex] ?? '';
                        $item['realisation_details'][$blockKey][(string) $skillIndex][(string) $subIndex] = is_string($value) ? trim($value) : '';
                    }
                }
            }
        }

        if (saveAchievement($postedId, $item)) {
            $this->redirect('/admin/realisations?saved=1');
        }
        return 'Impossible d’écrire le fichier JSON de cette réalisation.';
    }

    private function statistics(string $route, array $routeQuery): void
    {
        $section = $routeQuery['section'] ?? 'summary';
        if (!in_array($section, self::STATS_SECTIONS, true)) {
            http_response_code(404);
            echo 'Section statistique introuvable.';
            return;
        }
        try {
            require __DIR__ . '/../../includes/database.php';
        } catch (Throwable) {
            $pdo = null;
        }
        $report = (new AnalyticsReportRepository($pdo))->report($section, $routeQuery['period'] ?? null);
        $this->render('admin-statistics', 'admin-stats-' . $section, $report + ['pageKey' => $section, 'statsSection' => $section]);
    }

    private function render(string $view, string $pageName, array $data = []): void
    {
        (new ViewRenderer())->render($view, $data + [
            'pageName' => $pageName,
            'statsSection' => null,
            'username' => (string) ($_SESSION['admin_user'] ?? ''),
            'csrfToken' => CsrfTokenManager::token(),
        ], 'admin');
    }

    private function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    private function hasValidToken(): bool
    {
        $token = $_POST['csrf_token'] ?? null;
        return is_string($token) && CsrfTokenManager::isValid($token);
    }

    private function postText(string $key): string
    {
        $value = $_POST[$key] ?? null;
        return is_string($value) ? trim($value) : '';
    }

    private function redirect(string $target): never
    {
        header('Location: ' . $target, true, $this->isPost() ? 303 : 302);
        exit;
    }
}
