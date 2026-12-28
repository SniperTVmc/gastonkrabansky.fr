<?php
declare(strict_types=1);

require_once __DIR__ . '/../Core/ViewRenderer.php';
require_once __DIR__ . '/../Models/JsonContentRepository.php';

final class ContentPagesController
{
    private const COLLECTIONS = [
        'projects.index' => [
            'loader' => 'projets.php',
            'renderer' => 'renderProjetsGridHtml',
            'content_type' => 'projects',
            'seo' => 'projets',
            'body' => 'projets',
            'breadcrumbs' => [['label' => 'Accueil', 'url' => '/'], ['label' => 'Projets']],
            'heading' => ['before' => 'Mes ', 'highlight' => 'Projets'],
            'description' => 'Découvrez mes différents projets réalisés dans un cadre professionnel ou personnel. Chaque projet est accompagné d’une description détaillée, des technologies utilisées et des liens vers les dépôts ou les démonstrations en ligne. Pour replacer ces réalisations dans mon parcours, consultez également mes <a href="/competences">compétences techniques</a> et mes <a href="/experiences">expériences</a>.',
        ],
        'experiences.index' => [
            'loader' => 'experiences.php',
            'renderer' => 'renderParcoursTimelineHtml',
            'content_type' => 'experiences',
            'seo' => 'experiences',
            'body' => 'experiences',
            'breadcrumbs' => [['label' => 'Accueil', 'url' => '/'], ['label' => 'Expériences']],
            'heading' => ['before' => 'Mes ', 'highlight' => 'Expériences'],
            'description' => 'Découvrez mon parcours scolaire, ainsi que mes expériences professionnelles, qui m’ont permis de développer mes <a href="/competences">compétences</a> et d’acquérir de nouvelles connaissances. Vous pouvez aussi consulter mon <a href="/cv">CV</a> pour une synthèse de mon parcours.',
        ],
        'bts.realisations.index' => [
            'loader' => 'realisations.php',
            'renderer' => 'renderRealisationsPageHtml',
            'content_type' => 'realizations',
            'seo' => 'bts_realisations',
            'body' => 'bts-sio',
            'breadcrumbs' => [['label' => 'Accueil', 'url' => '/'], ['label' => 'BTS SIO', 'url' => '/bts-sio'], ['label' => 'Réalisations & Compétences']],
            'heading' => ['before' => 'Réalisations ', 'highlight' => '& Compétences'],
            'description' => 'Les différentes compétences par réalisation faite que j’ai pu acquérir au cours de ma formation. Ces travaux complètent la <a href="/bts-sio">présentation du BTS SIO</a> et mes <a href="/bts-sio/veilles">veilles technologiques</a>.',
        ],
        'bts.veilles.index' => [
            'loader' => 'veilles.php',
            'renderer' => 'renderVeilleGridHtml',
            'content_type' => 'veille',
            'seo' => 'veilles',
            'body' => 'bts-sio',
            'breadcrumbs' => [['label' => 'Accueil', 'url' => '/'], ['label' => 'BTS SIO', 'url' => '/bts-sio'], ['label' => 'Veilles technologiques']],
            'heading' => ['before' => 'Veilles ', 'highlight' => 'technologiques'],
            'description' => 'Les veilles technologiques que j’ai réalisées au cours de ma formation. Elles complètent la <a href="/bts-sio">présentation du BTS SIO</a> et mes <a href="/bts-sio/realisations">réalisations</a>.',
        ],
    ];

    private const DETAILS = [
        'projects.detail' => [
            'loader' => 'projets.php',
            'renderer' => 'renderProjetDetailHtml',
            'content_type' => 'projects',
            'seo' => 'projets',
            'body' => 'projets',
            'collection' => 'Projets',
            'collection_url' => '/projets',
            'canonical' => '/projets/',
            'schema_type' => 'SoftwareSourceCode',
        ],
        'experiences.detail' => [
            'loader' => 'experiences.php',
            'renderer' => 'renderParcoursDetailHtml',
            'content_type' => 'experiences',
            'seo' => 'experiences',
            'body' => 'experiences',
            'collection' => 'Expériences',
            'collection_url' => '/experiences',
            'canonical' => '/experiences/',
            'schema_type' => 'WebPage',
        ],
        'bts.realisations.detail' => [
            'loader' => 'realisations.php',
            'renderer' => 'renderRealisationsDetailHtml',
            'content_type' => 'realizations',
            'seo' => 'bts_realisations',
            'body' => 'bts-sio',
            'collection' => 'Réalisations',
            'collection_url' => '/bts-sio/realisations',
            'canonical' => '/bts-sio/realisations/',
            'schema_type' => 'WebPage',
        ],
        'bts.veilles.detail' => [
            'loader' => 'veilles.php',
            'renderer' => 'renderVeilleDetailHtml',
            'content_type' => 'veille',
            'seo' => 'veilles',
            'body' => 'bts-sio',
            'collection' => 'Veilles technologiques',
            'collection_url' => '/bts-sio/veilles',
            'canonical' => '/bts-sio/veilles/',
            'schema_type' => 'Article',
        ],
    ];

    public static function supports(string $route): bool
    {
        return isset(self::COLLECTIONS[$route]) || isset(self::DETAILS[$route]);
    }

    public function dispatch(string $route, array $query): void
    {
        if (isset(self::COLLECTIONS[$route])) {
            $this->renderCollection($route, self::COLLECTIONS[$route]);
            return;
        }

        $definition = self::DETAILS[$route] ?? null;
        if ($definition === null) {
            http_response_code(404);
            (new PublicPagesController())->dispatch('not-found');
            return;
        }

        $projectRoot = dirname(__DIR__, 2);
        require_once $projectRoot . '/includes/loaders/' . $definition['loader'];
        $repository = new JsonContentRepository();
        $id = (string) ($query['id'] ?? '');
        $experienceType = null;
        if ($route === 'experiences.detail') {
            $experienceType = (string) ($query['type'] ?? '');
            $item = $repository->find($definition['content_type'], $id, $experienceType);
        } else {
            $item = $repository->find($definition['content_type'], $id);
        }

        if ($item === null) {
            http_response_code(404);
            (new ViewRenderer())->render('not-found', [
                'page_seo_key' => '404',
                'page_data_name' => $definition['body'],
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => '/'],
                    ['label' => $definition['collection'], 'url' => $definition['collection_url']],
                ],
                'page_heading' => null,
                'page_description' => '',
                'page_scripts' => [],
            ]);
            return;
        }

        $title = (string) ($item['title'] ?? $definition['collection']);
        $description = $item['short_description']
            ?? $item['description']
            ?? 'Découvrez les détails de ' . $title . '.';
        $canonical = 'https://gastonkrabansky.fr' . $definition['canonical'] . rawurlencode($id);
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => $definition['schema_type'],
            'name' => $title,
            'description' => $description,
            'author' => [
                '@type' => 'Person',
                'name' => 'Gaston Krabansky',
                'url' => 'https://gastonkrabansky.fr',
            ],
        ];
        if ($route === 'projects.detail') {
            $schema['codeRepository'] = $item['github_url'] ?? $item['repo'] ?? 'https://github.com/SniperTVmc/';
        }

        $pageSeoCustom = [
            'title' => $title . ' — Gaston Krabansky',
            'description' => $description,
            'canonical' => $canonical,
            'og_image' => $item['image'] ?? '/assets/images/profile/photo.webp',
            'og_type' => 'article',
            'schema' => $schema,
        ];
        $breadcrumbs = [
            ['label' => 'Accueil', 'url' => '/'],
            ['label' => $definition['collection'], 'url' => $definition['collection_url']],
            ['label' => $title],
        ];

        if ($route === 'experiences.detail') {
            $pageSeoCustom['canonical'] = 'https://gastonkrabansky.fr/experiences/'
                . rawurlencode((string) $experienceType) . '/' . rawurlencode($id);
        }

        $html = $route === 'bts.realisations.detail'
            ? $definition['renderer']($item, $repository->referentiel())
            : $definition['renderer']($item);
        (new ViewRenderer())->render('content', [
            'page_seo_key' => $definition['seo'],
            'page_seo_custom' => $pageSeoCustom,
            'page_data_name' => $definition['body'],
            'breadcrumbs' => $breadcrumbs,
            'page_heading' => null,
            'page_description' => '',
            'page_scripts' => [],
            'page_content_html' => $html,
        ]);
    }

    private function renderCollection(string $route, array $definition): void
    {
        $projectRoot = dirname(__DIR__, 2);
        require_once $projectRoot . '/includes/loaders/' . $definition['loader'];
        $repository = new JsonContentRepository();
        if ($route === 'experiences.index') {
            $html = $definition['renderer'](
                '/experiences/',
                $repository->all('experiences', 'professionnel'),
                $repository->all('experiences', 'scolaire')
            );
        } else {
            $linkBase = $route === 'projects.index'
                ? '/projets/'
                : ($route === 'bts.realisations.index'
                    ? '/bts-sio/realisations/'
                    : '/bts-sio/veilles/');
            $html = $definition['renderer'](
                $linkBase,
                $repository->all($definition['content_type']),
                $route === 'bts.realisations.index' ? $repository->referentiel() : null
            );
        }

        (new ViewRenderer())->render('content', [
            'page_seo_key' => $definition['seo'],
            'page_data_name' => $definition['body'],
            'breadcrumbs' => $definition['breadcrumbs'],
            'page_heading' => $definition['heading'],
            'page_description' => $definition['description'],
            'page_scripts' => [],
            'page_content_html' => $html,
        ]);
    }
}
