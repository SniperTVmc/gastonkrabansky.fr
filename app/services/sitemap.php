<?php

/**
 * Dynamic sitemap: built from the routes and the JSON content, so new projects,
 * experiences, réalisations and veilles are listed automatically.
 */
function sitemapLastmod(array $files): string
{
    $latest = 0;
    foreach ($files as $file) {
        if (!is_file($file)) {
            continue;
        }
 $time = (int) @filemtime($file);
 if (str_ends_with($file, '.json')) {
     $data = json_decode((string) @file_get_contents($file), true);
     $updated = is_array($data) ? strtotime((string) ($data['updated_at'] ?? '')) : false;
     if ($updated) {
  $time = $updated;
     }
 }
        $latest = max($latest, $time);
    }
    return gmdate('Y-m-d\TH:i:s\Z', $latest ?: time());
}

function sitemapEntries(): array
{
    $base = 'https://gastonkrabansky.fr';
    $pages = APP_ROOT . '/pages/';
    $content = APP_ROOT . '/content/';

    $entries = [
        ['/', 1.0, [$pages . 'home.php']],
        ['/competences', 0.8, [$pages . 'skills.php']],
 ['/experiences', 0.8, array_merge([$pages . 'experiences/list.php'], glob($content . 'experiences/*/*.json') ?: [])],
 ['/projets', 0.8, array_merge([$pages . 'projets/list.php'], glob($content . 'projets/*.json') ?: [])],
        ['/bts-sio', 0.8, [$pages . 'bts-sio/presentation.php']],
        ['/bts-sio/realisations', 0.8, array_merge([$pages . 'bts-sio/realisations/list.php'], glob($content . 'bts-sio/realisations/*.json') ?: [])],
        ['/bts-sio/veilles', 0.8, array_merge([$pages . 'bts-sio/veilles/list.php'], glob($content . 'bts-sio/veilles/*.json') ?: [])],
 ['/cv', 0.8, [$pages . 'cv.php', APP_ROOT . '/assets/documents/cv/cv.pdf']],
        ['/contact', 0.7, [$pages . 'contact.php']],
 ['/assets/documents/cv/cv.pdf', 0.7, [APP_ROOT . '/assets/documents/cv/cv.pdf']],
 ['/mentions-legales', 0.3, [$pages . 'legal/mentions-legales.php']],
        ['/politique-de-confidentialite', 0.3, [$pages . 'legal/privacy.php']],
        ['/politique-cookies', 0.3, [$pages . 'legal/cookies.php']],
    ];

    foreach (glob($content . 'projets/*.json') ?: [] as $file) {
        $entries[] = ['/projets/' . basename($file, '.json'), 0.7, [$file]];
    }
    foreach (['work' => 'professionnel', 'school' => 'scolaire'] as $folder => $urlType) {
 foreach (glob($content . 'experiences/' . $folder . '/*.json') ?: [] as $file) {
     $entries[] = ['/experiences/' . $urlType . '/' . basename($file, '.json'), 0.6, [$file]];
        }
    }
    foreach (glob($content . 'bts-sio/realisations/*.json') ?: [] as $file) {
        $entries[] = ['/bts-sio/realisations/' . basename($file, '.json'), 0.7, [$file]];
    }
    foreach (glob($content . 'bts-sio/veilles/*.json') ?: [] as $file) {
 $entries[] = ['/bts-sio/veilles/' . basename($file, '.json'), 0.7, [$file]];
    }

    $result = [];
    foreach ($entries as [$path, $priority, $files]) {
        if (!preg_match('#^/[a-z0-9/._-]*$#', $path)) {
     continue;
        }
        $result[] = [
     'loc' => $base . $path,
     'lastmod' => sitemapLastmod($files),
     'priority' => number_format($priority, 1, '.', ''),
        ];
    }
    return $result;
}

function seoEndpointSitemap(array $params = []): void
{
    header('Content-Type: application/xml; charset=UTF-8');
    header('Cache-Control: public, max-age=3600');
    header('X-Robots-Tag: noindex');

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (sitemapEntries() as $entry) {
        $xml .= "\t<url>\n";
        $xml .= "\t\t<loc>" . htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
 $xml .= "\t\t<lastmod>" . $entry['lastmod'] . "</lastmod>\n";
 $xml .= "\t\t<priority>" . $entry['priority'] . "</priority>\n";
        $xml .= "\t</url>\n";
    }
    $xml .= '</urlset>' . "\n";

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
        echo $xml;
    }
}
