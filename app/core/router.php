<?php

function dispatchRequest(array $routes): void
{
    $requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $requestPath = is_string($requestPath) ? rawurldecode($requestPath) : '/';

    if (str_contains($requestPath, "\0") || str_contains($requestPath, '\\')) {
        renderNotFound();
        return;
    }

    $segments = explode('/', trim($requestPath, '/'));
    if (in_array('.', $segments, true) || in_array('..', $segments, true)) {
        renderNotFound();
        return;
    }

    $path = $requestPath === '/' ? '/' : '/' . trim($requestPath, '/');
    foreach ($routes as $scope => $scopeRoutes) {
        foreach ($scopeRoutes as $routePath => $route) {
            $params = [];
            if (!matchRoute($routePath, $path, $route['constraints'] ?? [], $params)) {
                continue;
            }

            if ($scope === 'admin' && ($route['auth'] ?? true)) {
                requireAdmin();
            }

     if (isset($route['handler'])) {
  runRouteHandler($route, $params);
         return;
     }

     renderPage($route['page'], $scope, [
                'params' => $params,
                'seo' => $route['seo'] ?? 'accueil',
                'body_page' => $route['body_page'] ?? (
                    $scope === 'bts-sio'
                        ? 'bts-sio'
                        : ($scope === 'admin' ? 'admin' : (explode('/', trim($path, '/'))[0] ?: 'accueil'))
                ),
                'navigation' => $route['navigation'] ?? true,
                'footer' => $route['footer'] ?? true,
            ]);
            return;
        }
    }

    renderNotFound();
}

function matchRoute(string $routePath, string $requestPath, array $constraints, array &$params): bool
{
    $pattern = '';
    $offset = 0;
    preg_match_all('/\{([a-zA-Z][a-zA-Z0-9_]*)\}/', $routePath, $tokens, PREG_OFFSET_CAPTURE);
    foreach ($tokens[0] as $index => $token) {
        $pattern .= preg_quote(substr($routePath, $offset, $token[1] - $offset), '#');
        $name = $tokens[1][$index][0];
        $constraint = $constraints[$name] ?? '[a-z0-9][a-z0-9-]*';
        $pattern .= '(?P<' . $name . '>' . $constraint . ')';
        $offset = $token[1] + strlen($token[0]);
    }
    $pattern .= preg_quote(substr($routePath, $offset), '#');

    if (!preg_match('#^' . $pattern . '/?$#D', $requestPath, $matches)) {
        return false;
    }

    foreach ($matches as $key => $value) {
        if (is_string($key)) {
            $params[$key] = $value;
        }
    }

    return true;
}

function runRouteHandler(array $route, array $params): void
{
    $methods = $route['methods'] ?? ['GET', 'HEAD'];
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, $methods, true)) {
        http_response_code(405);
        header('Allow: ' . implode(', ', $methods));
 return;
    }

    $handler = $route['handler'];
    if (!is_string($handler) || !function_exists($handler)) {
        renderNotFound();
        return;
    }
    $handler($params);
}

function renderNotFound(): void
{
    http_response_code(404);
    renderPage('404.php', 'public', ['seo' => '404', 'body_page' => '404']);
}
