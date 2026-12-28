<?php

function renderPage(string $page, string $scope, array $context = []): void
{
    $allowedScopes = ['public', 'bts-sio', 'admin'];
    $pageFile = APP_ROOT . '/pages/' . $page;
    if (
        !in_array($scope, $allowedScopes, true)
        || !preg_match('#^[a-zA-Z0-9/_-]+\.php$#', $page)
        || !is_file($pageFile)
    ) {
        http_response_code(404);
        $pageFile = APP_ROOT . '/pages/404.php';
        $scope = 'public';
        $context = ['seo' => '404', 'body_page' => '404'];
    }

    $routeParams = $context['params'] ?? [];
    $bodyPage = $context['body_page'] ?? ($scope === 'bts-sio' ? 'bts-sio' : '');
    $page_seo_key = $context['seo'] ?? 'accueil';
    $page_seo_custom = [];
    $page_not_found = false;

    ob_start();
    require $pageFile;
    $content = (string) ob_get_clean();

    if ($page_not_found) {
        http_response_code(404);
        $page_seo_key = '404';
        $page_seo_custom = [];
        $bodyPage = '404';
        ob_start();
        require APP_ROOT . '/pages/404.php';
        $content = (string) ob_get_clean();
    }

    require APP_ROOT . '/layouts/' . $scope . '/header.php';
    if (($context['navigation'] ?? true) === true) {
        require APP_ROOT . '/layouts/' . $scope . '/navbar.php';
    }
    echo $content;
    if (($context['footer'] ?? true) === true) {
        require APP_ROOT . '/layouts/' . $scope . '/footer.php';
    } else {
        echo '</body>' . PHP_EOL . '</html>';
    }
}
