<?php

function analyticsEmpty(int $status = 204): void
{
    http_response_code($status);
    header('Cache-Control: no-store');
}

function analyticsRequestClient(): array
{
    $userAgent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $ip = analyticsClientIp();
    return [
        'ip' => $ip,
 'ua' => $userAgent,
 'visitor' => analyticsVisitorHash($ip, $userAgent),
 'ua_info' => analyticsParseUserAgent($userAgent),
    ];
}

function analyticsEndpointCollect(array $params = []): void
{
    $adminLogged = adminIsAuthenticated();
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header('X-Content-Type-Options: nosniff');

    $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if (($origin !== '' && strtolower((string) parse_url($origin, PHP_URL_HOST)) !== $host)
        || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
 analyticsEmpty();
 return;
    }

    if (analyticsExclusionReason($adminLogged) !== '') {
 analyticsEmpty();
        return;
    }

    $limit = (int) analyticsConfig('max_body_bytes');
    $raw = (string) file_get_contents('php://input', false, null, 0, $limit + 1);
    if ($raw === '' || strlen($raw) > $limit) {
        analyticsEmpty(strlen($raw) > $limit ? 413 : 400);
        return;
    }
    $body = json_decode($raw, true);
    if (!is_array($body)) {
 analyticsEmpty(400);
 return;
    }

    $client = analyticsRequestClient();
    if (analyticsIsBot($client['ua']) || !empty($body['wd'])) {
 analyticsEmpty();
        return;
    }

    try {
 $pdo = analyticsDb();
        if (!analyticsSchemaReady()) {
     analyticsEmpty();
     return;
        }
        if (analyticsRateLimited($pdo, $client['visitor'], 'collect', analyticsSettings()['rate_limit'])) {
     analyticsEmpty(429);
     return;
        }
        analyticsDispatchCollect($pdo, $body, $client);
        if (analyticsSettings()['auto_purge'] && analyticsMeta('last_purge', '') !== date('Y-m-d')) {
            analyticsPurge();
        }
    } catch (Throwable $exception) {
        error_log('Analytics collect failed: ' . $exception->getMessage());
    }
    analyticsEmpty();
}

function analyticsEndpointShortLink(array $params): void
{
    $adminLogged = adminIsAuthenticated();
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    $campaign = null;
    try {
 if (analyticsSchemaReady()) {
     $campaign = campaignLoadBySlug((string) ($params['slug'] ?? ''));
 }
    } catch (Throwable $exception) {
 error_log('Short link lookup failed: ' . $exception->getMessage());
    }
    if ($campaign === null || ($campaign['status'] === 'draft' && !$adminLogged)) {
 renderNotFound();
 return;
    }

    $live = campaignIsLive($campaign);
    $isGet = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET';
    if ($live && $isGet && analyticsExclusionReason($adminLogged) === '') {
        try {
     $client = analyticsRequestClient();
     if (!analyticsIsBot($client['ua']) && !analyticsRateLimited(analyticsDb(), $client['visitor'], 'go', 60)) {
  $channel = ($_GET['via'] ?? '') === 'qr' ? 'qr' : 'link';
  $referrer = analyticsParseReferrer($_SERVER['HTTP_REFERER'] ?? null);
  campaignRecordClick(analyticsDb(), $campaign, $channel, $client, $referrer['host']);
     }
 } catch (Throwable $exception) {
     error_log('Short link click not recorded: ' . $exception->getMessage());
 }
    }

    $destination = ($live || $adminLogged) ? campaignTrackedUrl($campaign) : analyticsBaseUrl() . '/';
    header('Cache-Control: no-store, max-age=0');
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    header('Location: ' . $destination, true, 302);
}

function analyticsEndpointExport(array $params = []): void
{
    if (!analyticsSchemaReady()) {
        renderNotFound();
        return;
    }
    $filters = analyticsParseFilters($_GET);
    $dataset = (string) ($_GET['dataset'] ?? 'overview');
    if (!array_key_exists($dataset, analyticsCsvDatasets())) {
 $dataset = 'overview';
    }
    analyticsRefreshRollups();
    [$filename, $header, $rows] = analyticsCsvDataset($dataset, $filters);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9_.-]/i', '_', $filename) . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header, ';', '"', '');
    foreach ($rows as $row) {
        fputcsv($out, array_map('analyticsCsvCell', $row), ';', '"', '');
    }
    fclose($out);
}

function analyticsEndpointQr(array $params): void
{
    $campaign = analyticsSchemaReady() ? campaignLoad((int) ($params['id'] ?? 0)) : null;
    if ($campaign === null) {
        renderNotFound();
        return;
    }
    $svg = qrSvg(campaignShortUrl($campaign, 'qr'), 1024, 4);
    header('Content-Type: image/svg+xml; charset=UTF-8');
    header('Cache-Control: no-store');
    if (isset($_GET['download'])) {
 header('Content-Disposition: attachment; filename="qr-' . preg_replace('/[^a-z0-9-]/', '', (string) $campaign['slug']) . '.svg"');
    }
    echo $svg;
}

function analyticsEndpointPart(array $params = []): void
{
    $name = (string) ($params['name'] ?? '');
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=UTF-8');
    if (!in_array($name, ['dashboard-top', 'dashboard-main', 'easter-body', 'campaign-body'], true) || !analyticsSchemaReady()) {
        http_response_code(404);
 echo '<div class="admin-card an-card"><p class="an-empty">Bloc introuvable.</p></div>';
        return;
    }
    require_once APP_ROOT . '/layouts/admin/analytics-ui.php';
    $f = analyticsParseFilters($_GET);
    $e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    $query = $_GET;
    unset($query['refresh']);
    ksort($query);
    $cacheKey = sha1($name . '|' . http_build_query($query));
    $ttl = $f['to'] < date('Y-m-d') ? 3600 : 90;
    if (!isset($_GET['refresh'])) {
        $cached = analyticsCacheGet($cacheKey, $ttl);
        if ($cached !== null) {
     header('X-Analytics-Cache: hit');
     echo $cached;
     return;
 }
    }
    ob_start();
    try {
        include APP_ROOT . '/pages/admin/analytics/parts/' . $name . '.php';
        $html = (string) ob_get_clean();
        if (http_response_code() === 200) {
     analyticsCachePut($cacheKey, $html);
        }
        echo $html;
    } catch (Throwable $exception) {
        ob_end_clean();
 error_log('Analytics part ' . $name . ' failed: ' . $exception->getMessage());
        http_response_code(500);
        echo '<div class="admin-card an-card"><p class="an-empty">Impossible de lire ces statistiques pour le moment.</p></div>';
    }
}

function analyticsEndpointRefreshCache(array $params = []): void
{
    $return = analyticsSafeAdminReturn((string) ($_POST['return'] ?? '/admin/dashboard'));
    $separator = str_contains($return, '?') ? '&' : '?';
    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
 header('Location: ' . $return . $separator . 'error=csrf');
 return;
    }
    $ok = true;
    try {
 analyticsCacheClear();
 if (analyticsSchemaReady(true)) {
     analyticsRefreshRollups(true);
 }
 analyticsCacheClear();
    } catch (Throwable $exception) {
 error_log('Analytics refresh failed: ' . $exception->getMessage());
 $ok = false;
    }
    header('Location: ' . $return . $separator . 'refreshed=' . ($ok ? '1' : '0'));
}

function analyticsSafeAdminReturn(string $return): string
{
    $path = (string) parse_url($return, PHP_URL_PATH);
    if (!preg_match('#^/admin/[a-z0-9/_-]*$#', $path)) {
        return '/admin/dashboard';
    }
    parse_str((string) parse_url($return, PHP_URL_QUERY), $query);
    unset($query['refresh'], $query['refreshed'], $query['saved'], $query['deleted'], $query['error']);
    $query = array_filter($query, static fn($v): bool => is_string($v) && strlen($v) <= 200);
    return $path . ($query ? '?' . http_build_query($query) : '');
}

function analyticsEndpointIgnoreBrowser(array $params = []): void
{
    $return = (string) ($_POST['return'] ?? '/admin/analytics');
    if (!preg_match('#^/admin/analytics[a-z0-9/_-]*$#', $return)) {
        $return = '/admin/analytics';
    }
    if (!adminCheckCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        header('Location: ' . $return . '?error=csrf');
        return;
    }
    analyticsSetIgnoredBrowser(($_POST['ignore'] ?? '') === '1');
    header('Location: ' . $return . (str_contains($return, '?') ? '&' : '?') . 'saved=ignore');
}
