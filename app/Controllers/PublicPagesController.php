<?php
declare(strict_types=1);

require_once __DIR__ . '/../Core/ViewRenderer.php';

final class PublicPagesController
{
    private const PAGES = [
        'home' => [
            'view' => 'home',
            'seo' => 'accueil',
            'body' => 'accueil',
        ],
        'bts.presentation' => [
            'view' => 'bts-presentation',
            'seo' => 'bts_presentation',
            'body' => 'bts-sio',
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'BTS SIO', 'url' => '/bts-sio'],
                ['label' => 'Présentation'],
            ],
            'heading' => ['before' => 'Le ', 'highlight' => 'BTS SIO', 'after' => ' - Option SLAM'],
            'description' => 'Une présentation rapide du diplôme, pensée pour un recruteur qui découvre le BTS SIO pour la première fois. Retrouvez aussi mes <a href="/bts-sio/realisations">réalisations</a> et mes <a href="/bts-sio/veilles">veilles technologiques</a> réalisées dans ce cadre.',
        ],
        'skills' => [
            'view' => 'skills',
            'seo' => 'competences',
            'body' => 'competences',
            'breadcrumbs' => [['label' => 'Accueil', 'url' => '/'], ['label' => 'Compétences']],
            'heading' => ['before' => 'Mes ', 'highlight' => 'Compétences'],
            'description' => 'Découvrez mes compétences techniques et professionnelles, acquises à travers mes études, mes projets personnels et mes expériences professionnelles.',
        ],
        'contact' => [
            'view' => 'contact',
            'seo' => 'contact',
            'body' => 'contact',
            'breadcrumbs' => [['label' => 'Accueil', 'url' => '/'], ['label' => 'Contact']],
            'heading' => ['before' => 'Me ', 'highlight' => 'Contacter'],
            'description' => 'Vous avez un projet, une question ou une suggestion ? N’hésitez pas à me contacter via le formulaire ci-dessous ou via un des liens de contact alternatifs. Vous pouvez consulter mes <a href="/projets">projets</a> et mes <a href="/competences">compétences</a> avant de me contacter.',
            'scripts' => ['web3forms'],
        ],
        'cv' => [
            'view' => 'cv',
            'seo' => 'cv',
            'body' => 'cv',
            'breadcrumbs' => [['label' => 'Accueil', 'url' => '/'], ['label' => 'CV']],
            'heading' => ['before' => 'Mon ', 'highlight' => 'CV'],
            'description' => 'Consultez mon curriculum vitae directement ci-dessous, ou téléchargez-le au format PDF. Pour découvrir les détails, retrouvez également mes <a href="/competences">compétences</a>, mes <a href="/experiences">expériences</a> et mes <a href="/projets">projets</a>.',
        ],
        'legal-notice' => [
            'view' => 'legal-notice',
            'seo' => 'mentions_legales',
            'body' => 'mentions-legales',
            'breadcrumbs' => [['label' => 'Accueil', 'url' => '/'], ['label' => 'Mentions légales']],
            'heading' => ['before' => 'Mentions ', 'highlight' => 'légales'],
            'description' => 'Informations relatives à l’éditeur et à l’utilisation du site gastonkrabansky.fr.',
        ],
        'cookie-policy' => [
            'view' => 'cookie-policy',
            'seo' => 'politique_cookies',
            'body' => 'politique-cookies',
            'breadcrumbs' => [['label' => 'Accueil', 'url' => '/'], ['label' => 'Cookies']],
            'heading' => ['before' => 'Politique des ', 'highlight' => 'cookies'],
            'description' => 'Informations sur les cookies et traceurs susceptibles d’être utilisés sur ce site.',
        ],
        'privacy-policy' => [
            'view' => 'privacy-policy',
            'seo' => 'politique_confidentialite',
            'body' => 'politique-de-confidentialite',
            'breadcrumbs' => [['label' => 'Accueil', 'url' => '/'], ['label' => 'Confidentialité']],
            'heading' => ['before' => 'Politique de ', 'highlight' => 'confidentialité'],
            'description' => 'Cette page explique quelles données peuvent être traitées lors de votre visite ou d’une prise de contact.',
        ],
        'not-found' => [
            'view' => 'not-found',
            'seo' => '404',
            'body' => '404',
            'status' => 404,
        ],
    ];

    public static function supports(string $route): bool
    {
        return isset(self::PAGES[$route]);
    }

    public function dispatch(string $route): void
    {
        $page = self::PAGES[$route] ?? null;
        if ($page === null) {
            http_response_code(404);
            $page = self::PAGES['not-found'];
        }
        if (isset($page['status'])) {
            http_response_code($page['status']);
        }

        (new ViewRenderer())->render($page['view'], [
            'page_seo_key' => $page['seo'],
            'page_data_name' => $page['body'],
            'breadcrumbs' => $page['breadcrumbs'] ?? [],
            'page_heading' => $page['heading'] ?? null,
            'page_description' => $page['description'] ?? '',
            'page_scripts' => $page['scripts'] ?? [],
        ]);
    }
}
