<?php
declare(strict_types=1);

require_once __DIR__ . '/../Controllers/LegacyPageController.php';
require_once __DIR__ . '/../Controllers/PublicPagesController.php';
require_once __DIR__ . '/../Controllers/ContentPagesController.php';
require_once __DIR__ . '/../Controllers/AdminPagesController.php';

final class FrontController
{
    private const ID_ROUTES = [
        'projects.detail',
        'experiences.detail',
        'bts.realisations.detail',
        'bts.veilles.detail',
        'admin.realisation.edit',
    ];

    public function dispatch(array $query): void
    {
        $route = $query['route'] ?? 'home';
        if (!is_string($route)) {
            $this->notFound();
            return;
        }

        if (PublicPagesController::supports($route)) {
            (new PublicPagesController())->dispatch($route);
            return;
        }

        if (in_array($route, self::ID_ROUTES, true)) {
            $id = $query['id'] ?? null;
            if (!is_string($id) || !preg_match('/^[a-z0-9][a-z0-9-]*$/D', $id)) {
                $this->notFound();
                return;
            }
        }

        if ($route === 'experiences.detail') {
            $type = $query['type'] ?? null;
            if (!is_string($type) || !in_array($type, ['scolaire', 'professionnel'], true)) {
                $this->notFound();
                return;
            }
        }

        if (AdminPagesController::supports($route)) {
            (new AdminPagesController())->dispatch($route, $query);
            return;
        }

        if (ContentPagesController::supports($route)) {
            (new ContentPagesController())->dispatch($route, $query);
            return;
        }

        if ($route === 'analytics.collect') {
            (new LegacyPageController())->show('api/track.php');
            return;
        }

        $this->notFound();
    }

    private function notFound(): void
    {
        (new PublicPagesController())->dispatch('not-found');
    }
}
