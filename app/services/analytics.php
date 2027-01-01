<?php

function analyticsConfig(?string $key = null)
{
    static $config = null;
    $config ??= require APP_ROOT . '/app/config/analytics.php';
    return $key === null ? $config : ($config[$key] ?? null);
}

function analyticsDirectory(): string
{
    return APP_ROOT . '/content/analytics/';
}

function analyticsNormalizeSettings($input): array
{
    $defaults = analyticsConfig('defaults');
    $input = is_array($input) ? $input : [];
    $settings = $defaults;

    foreach (['enabled', 'exclude_admin', 'honor_dnt', 'consent_banner', 'anon_on_refusal', 'auto_purge', 'cloudflare'] as $key) {
        if (array_key_exists($key, $input)) {
     $settings[$key] = filter_var($input[$key], FILTER_VALIDATE_BOOLEAN);
        }
    }
    $geo = (string) ($input['geo_precision'] ?? $defaults['geo_precision']);
    $settings['geo_precision'] = in_array($geo, ['none', 'country', 'region', 'city'], true) ? $geo : $defaults['geo_precision'];
    $pending = (string) ($input['pending_mode'] ?? $defaults['pending_mode']);
    $settings['pending_mode'] = in_array($pending, ['collect', 'anonymous', 'none'], true) ? $pending : $defaults['pending_mode'];
    $settings['retention_days'] = max(30, min(760, (int) ($input['retention_days'] ?? $defaults['retention_days'])));
    $settings['rate_limit'] = max(30, min(1000, (int) ($input['rate_limit'] ?? $defaults['rate_limit'])));
    return $settings;
}

function analyticsSettings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }
    $file = analyticsDirectory() . 'settings.json';
    $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
    return $cache = analyticsNormalizeSettings($data);
}

function analyticsSaveSettings(array $input): bool
{
    $settings = analyticsNormalizeSettings(array_merge(analyticsSettings(), $input));
    if (!is_dir(analyticsDirectory()) && !@mkdir(analyticsDirectory(), 0755, true)) {
 return false;
    }
    $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents(analyticsDirectory() . 'settings.json', $json . PHP_EOL, LOCK_EX) === false) {
        return false;
    }
    analyticsSettings(true);
    analyticsCacheClear();
    return true;
}

function analyticsIgnoreCookieName(): string
{
    return 'gk_analytics_ignore';
}

function analyticsIgnoredBrowser(): bool
{
    return ($_COOKIE[analyticsIgnoreCookieName()] ?? '') === '1';
}

function analyticsSetIgnoredBrowser(bool $ignore): void
{
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    setcookie(analyticsIgnoreCookieName(), $ignore ? '1' : '', [
        'expires' => $ignore ? time() + 31536000 : time() - 3600,
 'path' => '/',
        'secure' => $secure,
        'httponly' => true,
 'samesite' => 'Lax',
    ]);
    if ($ignore) {
        $_COOKIE[analyticsIgnoreCookieName()] = '1';
    } else {
 unset($_COOKIE[analyticsIgnoreCookieName()]);
    }
}

function analyticsExclusionReason(bool $adminLogged): string
{
    $settings = analyticsSettings();
    if (!$settings['enabled']) {
 return 'disabled';
    }
    if (analyticsIgnoredBrowser()) {
        return 'ignored-browser';
    }
    if ($settings['exclude_admin'] && $adminLogged) {
        return 'admin';
    }
    if ($settings['honor_dnt'] && (($_SERVER['HTTP_DNT'] ?? '') === '1' || ($_SERVER['HTTP_SEC_GPC'] ?? '') === '1')) {
 return 'dnt';
    }
    return '';
}

function analyticsTrackerEnabled(): bool
{
    return analyticsExclusionReason(adminIsAuthenticated()) === '';
}

function analyticsConsentState(): string
{
    $value = (string) ($_COOKIE[(string) analyticsConfig('consent_cookie')] ?? '');
    if (preg_match('/^v1:([01])(?::\d+)?$/', $value, $match)) {
        return $match[1] === '1' ? 'granted' : 'denied';
    }
    return 'pending';
}

function analyticsSalt(): string
{
    static $salt = null;
    if ($salt === null) {
 $env = getenv('ANALYTICS_SALT');
 $salt = ($env !== false && $env !== '')
     ? $env
     : hash('sha256', 'gk-analytics|' . (getenv('DB_NAME') ?: '') . '|' . (getenv('DB_PASS') ?: '') . '|' . APP_ROOT);
    }
    return $salt;
}

function analyticsHash(string $value, int $length, string $scope): string
{
    return substr(hash_hmac('sha256', $scope . '|' . $value, analyticsSalt()), 0, $length);
}

function analyticsVisitorHash(string $ip, string $userAgent): string
{
    return substr(hash_hmac('sha256', 'visitor|' . $ip . '|' . $userAgent, analyticsDailySalt()), 0, 16);
}

function analyticsDailySalt(): string
{
    static $cache = [];
    $day = date('Y-m-d');
    if (isset($cache[$day])) {
        return $cache[$day];
    }
    $file = analyticsDirectory() . 'daily-salt.json';
    $data = is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;
    if (is_array($data) && ($data['day'] ?? '') === $day && is_string($data['salt'] ?? null) && strlen($data['salt']) === 64) {
        return $cache[$day] = $data['salt'];
    }
    $salt = bin2hex(random_bytes(32));
    if (is_dir(analyticsDirectory()) || @mkdir(analyticsDirectory(), 0755, true)) {
        @file_put_contents($file, json_encode(['day' => $day, 'salt' => $salt]), LOCK_EX);
    }
    return $cache[$day] = $salt;
}

function analyticsVisitorIdAllowed(): bool
{
    $state = analyticsConsentState();
    return $state === 'granted' || ($state === 'pending' && analyticsSettings()['pending_mode'] === 'collect');
}

function analyticsTrustsProxyHeaders(): bool
{
    if (filter_var(getenv('ANALYTICS_TRUST_PROXY'), FILTER_VALIDATE_BOOLEAN)) {
 return true;
    }
    return (bool) analyticsSettings()['cloudflare'];
}

function analyticsClientIp(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if (analyticsTrustsProxyHeaders()) {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP'] as $header) {
     $candidate = trim((string) ($_SERVER[$header] ?? ''));
     if (filter_var($candidate, FILTER_VALIDATE_IP)) {
  return $candidate;
     }
        }
 $forwarded = trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]);
        if (filter_var($forwarded, FILTER_VALIDATE_IP)) {
     return $forwarded;
        }
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
}

function analyticsIsBot(string $userAgent): bool
{
    $userAgent = trim($userAgent);
    if ($userAgent === '' || strlen($userAgent) < 20) {
        return true;
    }
    return (bool) preg_match((string) analyticsConfig('bot_pattern'), $userAgent);
}

function analyticsParseUserAgent(string $ua): array
{
    $device = 'desktop';
    if (preg_match('/iPad|Tablet|PlayBook|Silk/i', $ua) || (stripos($ua, 'Android') !== false && stripos($ua, 'Mobile') === false)) {
        $device = 'tablet';
    } elseif (preg_match('/Mobi|iPhone|iPod|Android|Windows Phone/i', $ua)) {
        $device = 'mobile';
    } elseif (preg_match('/SmartTV|Smart-TV|HbbTV|AppleTV|CrKey|Tizen|WebOS/i', $ua)) {
 $device = 'tv';
    }

    $os = 'Autre';
    foreach ([
        '/Windows NT/i' => 'Windows', '/iPhone|iPod/i' => 'iOS', '/iPad/i' => 'iPadOS',
        '/Android/i' => 'Android', '/Mac OS X|Macintosh/i' => 'macOS', '/CrOS/i' => 'ChromeOS', '/Linux|X11/i' => 'Linux',
    ] as $pattern => $name) {
        if (preg_match($pattern, $ua)) {
     $os = $name;
     break;
 }
    }

    $browser = 'Autre';
    foreach ([
        '/Edg(?:e|A|iOS)?\//i' => 'Edge', '/OPR\/|Opera/i' => 'Opera', '/SamsungBrowser/i' => 'Samsung Internet',
 '/Firefox\/|FxiOS/i' => 'Firefox', '/Chrome\/|CriOS/i' => 'Chrome', '/Safari\//i' => 'Safari',
    ] as $pattern => $name) {
        if (preg_match($pattern, $ua)) {
     $browser = $name;
     break;
        }
    }

    return ['device_type' => $device, 'os' => $os, 'browser' => $browser];
}

function analyticsCleanLabel($value, int $max): ?string
{
    if (!is_string($value)) {
 return null;
    }
    $value = trim((string) preg_replace('/[\x00-\x1f\x7f]+/u', ' ', rawurldecode($value)));
    if ($value === '' || $value === 'XX' || $value === 'T1') {
 return null;
    }
    return mb_substr($value, 0, $max);
}

function analyticsGeoDatabasePath(): ?string
{
    $files = glob(analyticsDirectory() . 'geo/*.mmdb') ?: [];
    return $files[0] ?? null;
}

function analyticsGeoReader(): ?MmdbReader
{
    static $reader = false;
    if ($reader === false) {
        $reader = null;
        $path = analyticsGeoDatabasePath();
        if ($path !== null) {
     try {
  $reader = new MmdbReader($path);
     } catch (Throwable $exception) {
  error_log('Analytics geo database unreadable: ' . $exception->getMessage());
     }
        }
    }
    return $reader;
}

function analyticsGeoFromDatabase(string $ip): ?array
{
    $reader = analyticsGeoReader();
    if ($reader === null || $ip === '') {
        return null;
    }
    try {
        $record = $reader->get($ip);
    } catch (Throwable $exception) {
        return null;
    }
    if (!is_array($record)) {
        return null;
    }
    $name = static fn($node): ?string => is_array($node) ? analyticsCleanLabel($node['names']['fr'] ?? ($node['names']['en'] ?? null), 80) : null;
    $country = strtoupper((string) ($record['country']['iso_code'] ?? ($record['registered_country']['iso_code'] ?? '')));
    return [
        'country' => preg_match('/^[A-Z]{2}$/', $country) ? $country : null,
 'region' => $name($record['subdivisions'][0] ?? null),
 'city' => $name($record['city'] ?? null),
    ];
}

function analyticsGeoDiagnostics(): array
{
    $read = static fn(string $header): ?string => analyticsCleanLabel($_SERVER[$header] ?? null, 80);
    $country = strtoupper((string) $read('HTTP_CF_IPCOUNTRY'));
    return [
        'enabled' => (bool) analyticsSettings()['cloudflare'],
        'cloudflare' => !empty($_SERVER['HTTP_CF_RAY']),
        'country' => preg_match('/^[A-Z]{2}$/', $country) ? $country : null,
        'region' => $read('HTTP_CF_REGION'),
        'city' => $read('HTTP_CF_IPCITY'),
        'real_ip' => analyticsTrustsProxyHeaders() && !empty($_SERVER['HTTP_CF_CONNECTING_IP']),
        'database' => analyticsGeoReader() !== null,
    ];
}

function analyticsGeoStatus(): array
{
    $path = analyticsGeoDatabasePath();
    $status = ['source' => 'none', 'file' => null, 'built' => null, 'ok' => false];
    if ($path !== null) {
        $reader = analyticsGeoReader();
        $status['file'] = basename($path);
        $status['ok'] = $reader !== null;
        $built = $reader ? (int) ($reader->metadata()['build_epoch'] ?? 0) : 0;
        $status['built'] = $built > 0 ? date('d/m/Y', $built) : null;
        $status['source'] = $reader ? 'local' : 'error';
    } elseif (analyticsTrustsProxyHeaders() && (!empty($_SERVER['HTTP_CF_IPCOUNTRY']) || !empty($_SERVER['HTTP_X_GEO_COUNTRY']))) {
        $status['source'] = 'headers';
        $status['ok'] = true;
    }
    return $status;
}

function analyticsGeoLookup(string $ip): array
{
    $precision = analyticsSettings()['geo_precision'];
    $geo = ['country' => 'ZZ', 'region' => null, 'city' => null];
    if ($precision === 'none') {
        return $geo;
    }

    $country = null;
    $region = null;
    $city = null;
    $headers = analyticsTrustsProxyHeaders() ? $_SERVER : [];
    foreach (['HTTP_CF_IPCOUNTRY', 'HTTP_X_GEO_COUNTRY', 'HTTP_X_VERCEL_IP_COUNTRY', 'HTTP_X_APPENGINE_COUNTRY', 'HTTP_CLOUDFRONT_VIEWER_COUNTRY'] as $header) {
        $candidate = strtoupper((string) analyticsCleanLabel($headers[$header] ?? null, 2));
        if (preg_match('/^[A-Z]{2}$/', $candidate)) {
     $country = $candidate;
     break;
 }
    }
    foreach (['HTTP_CF_REGION', 'HTTP_X_GEO_REGION', 'HTTP_X_VERCEL_IP_COUNTRY_REGION', 'HTTP_CLOUDFRONT_VIEWER_COUNTRY_REGION_NAME'] as $header) {
 $region = $region ?? analyticsCleanLabel($headers[$header] ?? null, 80);
    }
    foreach (['HTTP_CF_IPCITY', 'HTTP_X_GEO_CITY', 'HTTP_X_VERCEL_IP_CITY', 'HTTP_CLOUDFRONT_VIEWER_CITY'] as $header) {
 $city = $city ?? analyticsCleanLabel($headers[$header] ?? null, 80);
    }

    $needsRegion = in_array($precision, ['region', 'city'], true) && $region === null;
    $needsCity = $precision === 'city' && $city === null;
    if ($ip !== '' && ($country === null || $needsRegion || $needsCity)) {
        $local = analyticsGeoFromDatabase($ip);
        if ($local !== null) {
     $country = $country ?? $local['country'];
     $region = $region ?? $local['region'];
     $city = $city ?? $local['city'];
        } elseif ($country === null && function_exists('geoip_country_code_by_name')) {
     $code = @geoip_country_code_by_name($ip);
     $country = is_string($code) && preg_match('/^[A-Z]{2}$/', $code) ? $code : null;
        }
    }

    $geo['country'] = $country ?? 'ZZ';
    if ($precision === 'region' || $precision === 'city') {
        $geo['region'] = $region;
    }
    if ($precision === 'city') {
 $geo['city'] = $city;
    }
    return $geo;
}

function analyticsCountryName(string $code): string
{
    $code = strtoupper($code);
    if ($code === 'ZZ' || $code === '') {
        return 'Inconnu';
    }
    if (class_exists('Locale')) {
        $name = Locale::getDisplayRegion('-' . $code, 'fr');
        if (is_string($name) && $name !== '' && $name !== $code) {
     return $name;
        }
    }
    $fallback = [
 'FR' => 'France', 'BE' => 'Belgique', 'CH' => 'Suisse', 'CA' => 'Canada', 'US' => 'États-Unis', 'GB' => 'Royaume-Uni',
        'DE' => 'Allemagne', 'ES' => 'Espagne', 'IT' => 'Italie', 'PT' => 'Portugal', 'NL' => 'Pays-Bas', 'LU' => 'Luxembourg',
        'MA' => 'Maroc', 'DZ' => 'Algérie', 'TN' => 'Tunisie', 'SN' => 'Sénégal', 'IE' => 'Irlande',
    ];
    return $fallback[$code] ?? $code;
}

function analyticsOwnHost(): string
{
    $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    return preg_replace('/^www\./', '', $host) ?? $host;
}

function analyticsBaseUrl(): string
{
    $env = getenv('APP_URL');
    if (is_string($env) && preg_match('#^https?://[^/\s]+$#i', rtrim($env, '/'))) {
 return rtrim($env, '/');
    }
    $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    return in_array($host, analyticsAllowedHosts(), true) ? 'https://' . $host : 'https://gastonkrabansky.fr';
}

function analyticsAllowedHosts(): array
{
    $hosts = (array) analyticsConfig('allowed_hosts');
    $extra = getenv('ANALYTICS_ALLOWED_HOSTS');
    if (is_string($extra) && $extra !== '') {
        $hosts = array_merge($hosts, array_map('trim', explode(',', strtolower($extra))));
    }
    $baseHost = parse_url((string) getenv('APP_URL'), PHP_URL_HOST);
    if (is_string($baseHost) && $baseHost !== '') {
        $hosts[] = strtolower($baseHost);
    }
    return array_values(array_unique(array_filter($hosts)));
}

function analyticsCleanUtm($value, int $max = 80): ?string
{
    if (!is_string($value)) {
        return null;
    }
    $value = strtolower(trim((string) preg_replace('/[^\p{L}\p{N}_\-.+ %:]/u', '', $value)));
    return $value === '' ? null : mb_substr($value, 0, $max);
}

function analyticsParseReferrer($referrer): array
{
    $result = ['host' => null, 'path' => null, 'internal' => false];
    if (!is_string($referrer) || $referrer === '' || strlen($referrer) > 600) {
        return $result;
    }
    $parts = parse_url($referrer);
    $host = strtolower((string) ($parts['host'] ?? ''));
    if ($host === '') {
 return $result;
    }
    $host = preg_replace('/^www\./', '', $host) ?? $host;
    if ($host === analyticsOwnHost()) {
 return ['host' => null, 'path' => analyticsCleanPath($parts['path'] ?? '/'), 'internal' => true];
    }
    return ['host' => mb_substr($host, 0, 120), 'path' => null, 'internal' => false];
}

function analyticsClassifySource(?string $referrerHost, array $utm): array
{
    if (!empty($utm['utm_source'])) {
        return [$utm['utm_source'], $utm['utm_medium'] ?: 'campaign'];
    }
    if ($referrerHost === null || $referrerHost === '') {
 return ['direct', 'direct'];
    }
    foreach ((array) analyticsConfig('search_engines') as $needle => $name) {
        if (str_contains($referrerHost, $needle)) {
     return [$name, 'organic'];
 }
    }
    foreach ((array) analyticsConfig('social_networks') as $needle => $name) {
 if ($referrerHost === $needle || str_ends_with($referrerHost, '.' . $needle)) {
     return [$name, $name === 'github' ? 'referral' : 'social'];
        }
    }
    return [$referrerHost, 'referral'];
}

function analyticsCleanPath($value): ?string
{
    if (!is_string($value)) {
        return null;
    }
    $value = trim((string) preg_replace('/[?#].*$/', '', trim($value)));
    if ($value === '' || $value[0] !== '/' || str_starts_with($value, '//') || preg_match('/[\x00-\x1f\x7f\\\\]/', $value)) {
        return null;
    }
    if ($value === '/admin' || str_starts_with($value, '/admin/')) {
        return null;
    }
    $value = rtrim($value, '/');
    return mb_substr($value === '' ? '/' : $value, 0, 190);
}

function analyticsCleanName($value, int $max = 120): string
{
    if (!is_scalar($value)) {
        return '';
    }
    $value = trim((string) preg_replace('/[^\p{L}\p{N}_\-.:\/@#+() ]/u', '', (string) $value));
    return mb_substr($value, 0, $max);
}

function analyticsPathFlags(string $path): array
{
    $flags = [];
    if (preg_match('#^/(projets|experiences|competences)(/|$)#', $path)) {
 $flags[] = 'f_content';
    }
    if (preg_match('#^/bts-sio(/|$)#', $path)) {
        $flags[] = 'f_bts';
    }
    if (preg_match('#^/bts-sio/(realisations|veilles)/[^/]+$#', $path)) {
        $flags[] = 'f_bts_detail';
    }
    if ($path === '/cv') {
        $flags[] = 'f_cv';
    }
    if ($path === '/contact') {
        $flags[] = 'f_contact';
    }
    if ($path === '/firefly') {
 $flags[] = 'f_easter';
    }
    return $flags;
}

function analyticsDb(): PDO
{
    static $pdo = null;
    return $pdo ??= databaseConnection();
}

function analyticsRequiredTables(): array
{
    return [
        'analytics_meta', 'analytics_campaigns', 'analytics_sessions', 'analytics_events', 'analytics_campaign_clicks',
        'analytics_daily_sessions', 'analytics_daily_pages', 'analytics_daily_events',
 'analytics_anon_daily', 'analytics_consent_daily', 'analytics_rate_limit',
    ];
}

function analyticsMissingTables(): array
{
    $tables = analyticsRequiredTables();
    try {
        $stmt = analyticsDb()->prepare(
     'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('
     . implode(',', array_fill(0, count($tables), '?')) . ')'
 );
        $stmt->execute($tables);
        return array_values(array_diff($tables, array_map('strtolower', $stmt->fetchAll(PDO::FETCH_COLUMN))));
    } catch (Throwable $exception) {
 error_log('Analytics schema check failed: ' . $exception->getMessage());
        return $tables;
    }
}

function analyticsSchemaReady(bool $refresh = false): bool
{
    static $ready = null;
    if ($ready === null || $refresh) {
        $cacheKey = sha1('tables-ok');
        if (!$refresh && analyticsCacheGet($cacheKey, 600) !== null) {
     return $ready = true;
        }
 $ready = analyticsMissingTables() === [];
        if ($ready) {
     analyticsCachePut($cacheKey, '1');
        }
    }
    return $ready;
}

function analyticsMeta(string $key, string $default = ''): string
{
    $stmt = analyticsDb()->prepare('SELECT meta_value FROM analytics_meta WHERE meta_key = :k');
    $stmt->execute(['k' => $key]);
    $value = $stmt->fetchColumn();
    return $value === false ? $default : (string) $value;
}

function analyticsSetMeta(string $key, string $value): void
{
    analyticsDb()->prepare(
        'INSERT INTO analytics_meta (meta_key, meta_value) VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)'
    )->execute(['k' => $key, 'v' => $value]);
}

function analyticsCacheFile(string $key): string
{
    return analyticsDirectory() . 'cache/' . preg_replace('/[^a-f0-9]/', '', $key) . '.cache';
}

function analyticsCacheGet(string $key, int $ttl): ?string
{
    $file = analyticsCacheFile($key);
    if (!is_file($file) || time() - (int) @filemtime($file) > $ttl) {
        return null;
    }
    $data = @file_get_contents($file);
    return $data === false ? null : $data;
}

function analyticsCachePut(string $key, string $content): void
{
    $directory = analyticsDirectory() . 'cache/';
    if (!is_dir($directory) && !@mkdir($directory, 0755, true)) {
 return;
    }
    $file = analyticsCacheFile($key);
    $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($temporary, $content, LOCK_EX) !== false) {
        @rename($temporary, $file);
    }
    if (random_int(1, 40) === 1) {
 foreach (glob($directory . '*.cache') ?: [] as $old) {
            if (time() - (int) @filemtime($old) > 86400) {
  @unlink($old);
     }
        }
    }
}

function analyticsCacheClear(): void
{
    foreach (glob(analyticsDirectory() . 'cache/*') ?: [] as $file) {
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

function analyticsCacheRemember(string $key, int $ttl, callable $producer): array
{
    $cached = analyticsCacheGet($key, $ttl);
    if ($cached !== null) {
 $decoded = json_decode($cached, true);
 if (is_array($decoded)) {
     return $decoded;
        }
    }
    $value = $producer();
    analyticsCachePut($key, (string) json_encode($value, JSON_UNESCAPED_UNICODE));
    return $value;
}

function analyticsRateLimited(PDO $pdo, string $subject, string $scope, int $limit): bool
{
    $window = intdiv(time(), 60);
    $bucket = analyticsHash($subject . '|' . $scope . '|' . $window, 32, 'rate');

    if (function_exists('apcu_inc') && function_exists('apcu_enabled') && apcu_enabled()) {
        apcu_add('gk_rl_' . $bucket, 0, 90);
 return (int) apcu_inc('gk_rl_' . $bucket) > $limit;
    }

    $stmt = $pdo->prepare(
 'INSERT INTO analytics_rate_limit (bucket, window_id, hits) VALUES (:b, :w, 1)
         ON DUPLICATE KEY UPDATE hits = hits + 1'
    );
    $stmt->execute(['b' => $bucket, 'w' => $window]);
    $hits = $pdo->prepare('SELECT hits FROM analytics_rate_limit WHERE bucket = :b');
    $hits->execute(['b' => $bucket]);
    return (int) $hits->fetchColumn() > $limit;
}

function analyticsCampaignIdByUtm(PDO $pdo, ?string $utmCampaign): int
{
    if ($utmCampaign === null || $utmCampaign === '') {
        return 0;
    }
    $stmt = $pdo->prepare('SELECT id FROM analytics_campaigns WHERE utm_campaign = :c LIMIT 1');
    $stmt->execute(['c' => $utmCampaign]);
    return (int) ($stmt->fetchColumn() ?: 0);
}

function analyticsDispatchCollect(PDO $pdo, array $body, array $client): void
{
    $settings = analyticsSettings();
    $state = analyticsConsentState();
    $mode = (string) ($body['m'] ?? 'full');

    if ($mode === 'consent') {
        $decision = (string) ($body['d'] ?? '');
        if ($settings['consent_banner'] && in_array($decision, ['accept', 'refuse'], true)) {
     analyticsRecordConsent($pdo, $decision, $client);
        }
 return;
    }
    if ($mode === 'forget') {
        if ($state === 'denied') {
     analyticsForgetSession($pdo, (string) ($body['sid'] ?? ''), (string) ($body['vid'] ?? ''));
        }
 return;
    }
    if ($mode === 'anon') {
        $allowed = ($state === 'denied' && $settings['anon_on_refusal'])
     || ($state === 'pending' && $settings['pending_mode'] === 'anonymous');
        $path = analyticsCleanPath($body['c']['path'] ?? null);
        if ($allowed && $path !== null) {
     analyticsRecordAnonHit($pdo, $path, $client);
        }
        return;
    }

    $allowed = $state === 'granted' || ($state === 'pending' && $settings['pending_mode'] === 'collect');
    if ($allowed) {
        analyticsIngest($pdo, $body, $client);
    }
}

function analyticsRecordAnonHit(PDO $pdo, string $path, array $client): void
{
    $geo = analyticsGeoLookup($client['ip']);
    $device = $client['ua_info']['device_type'];
    $pdo->prepare(
 'INSERT INTO analytics_anon_daily (day, dim_hash, path, device_type, country, hits) VALUES (:d, :h, :p, :dev, :c, 1)
  ON DUPLICATE KEY UPDATE hits = hits + 1'
    )->execute([
 'd' => date('Y-m-d'),
        'h' => md5($path . '|' . $device . '|' . $geo['country']),
 'p' => $path,
        'dev' => $device,
        'c' => $geo['country'],
    ]);
}

function analyticsRecordConsent(PDO $pdo, string $decision, array $client): void
{
    $device = $client['ua_info']['device_type'];
    $pdo->prepare(
 'INSERT INTO analytics_consent_daily (day, dim_hash, decision, device_type, hits) VALUES (:d, :h, :dec, :dev, 1)
         ON DUPLICATE KEY UPDATE hits = hits + 1'
    )->execute(['d' => date('Y-m-d'), 'h' => md5($decision . '|' . $device), 'dec' => $decision, 'dev' => $device]);
}

function analyticsForgetSession(PDO $pdo, string $sid, string $vid = ''): void
{
    $sid = strtolower($sid);
    if (!preg_match('/^[a-f0-9]{16,40}$/', $sid) && preg_match('/^[a-f0-9]{16,40}$/', strtolower($vid))) {
 $sid = str_repeat('0', 16);
    }
    if (!preg_match('/^[a-f0-9]{16,40}$/', $sid)) {
        return;
    }
    $stmt = $pdo->prepare('SELECT id FROM analytics_sessions WHERE client_hash = :h');
    $stmt->execute(['h' => analyticsHash($sid, 32, 'session')]);
    $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    $vid = strtolower($vid);
    if (preg_match('/^[a-f0-9]{16,40}$/', $vid)) {
        $linked = $pdo->prepare('SELECT id FROM analytics_sessions WHERE visitor_key = :k');
 $linked->execute(['k' => analyticsHash($vid, 16, 'vid')]);
        $ids = array_values(array_unique(array_merge($ids, array_map('intval', $linked->fetchAll(PDO::FETCH_COLUMN)))));
    }
    if (!$ids) {
        return;
    }
    $in = implode(',', $ids);
    $pdo->exec("DELETE FROM analytics_events WHERE session_id IN ($in)");
    $pdo->exec("DELETE FROM analytics_sessions WHERE id IN ($in)");
    analyticsSetMeta('rollup_refreshed_at', '0');
}

function analyticsFindSession(PDO $pdo, string $clientHash): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM analytics_sessions WHERE client_hash = :h ORDER BY epoch DESC LIMIT 1');
    $stmt->execute(['h' => $clientHash]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function analyticsCreateSession(PDO $pdo, string $clientHash, int $epoch, array $context, array $client): array
{
    $now = date('Y-m-d H:i:s');
    $referrer = analyticsParseReferrer($context['ref'] ?? null);
    $utm = [];
    foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $key) {
        $utm[$key] = analyticsCleanUtm($context['utm'][$key] ?? null, in_array($key, ['utm_campaign', 'utm_term', 'utm_content'], true) ? 120 : 80);
    }
    [$source, $medium] = analyticsClassifySource($referrer['host'], $utm);
    $geo = analyticsGeoLookup($client['ip']);
    $language = is_string($context['lang'] ?? null) && preg_match('/^[a-zA-Z]{2,3}(-[a-zA-Z0-9]{2,4})?$/', $context['lang']) ? strtolower($context['lang']) : null;
    $entry = (string) $context['path'];

    $visitorKey = $client['vid_key'] ?? null;
    $returning = 0;
    if ($visitorKey !== null) {
 $seen = $pdo->prepare('SELECT 1 FROM analytics_sessions WHERE visitor_key = :k LIMIT 1');
 $seen->execute(['k' => $visitorKey]);
        $returning = $seen->fetchColumn() ? 1 : 0;
    }

    $row = [
        'client_hash' => $clientHash,
 'epoch' => $epoch,
 'visitor_hash' => $client['visitor'],
        'visitor_key' => $visitorKey,
        'returning_visitor' => $returning,
        'started_at' => $now,
 'last_seen_at' => $now,
        'started_on' => date('Y-m-d'),
        'entry_path' => $context['kind'] === 'not_found' ? '/404' : $entry,
        'exit_path' => $context['kind'] === 'not_found' ? '/404' : $entry,
        'referrer_host' => $referrer['host'],
 'source' => mb_substr($source, 0, 80),
 'medium' => mb_substr($medium, 0, 40),
        'campaign_id' => analyticsCampaignIdByUtm($pdo, $utm['utm_campaign']),
        'utm_source' => $utm['utm_source'],
        'utm_medium' => $utm['utm_medium'],
 'utm_campaign' => $utm['utm_campaign'],
 'utm_term' => $utm['utm_term'],
 'utm_content' => $utm['utm_content'],
        'device_type' => $client['ua_info']['device_type'],
        'os' => $client['ua_info']['os'],
        'browser' => $client['ua_info']['browser'],
 'language' => $language,
 'country' => $geo['country'],
        'region' => $geo['region'],
        'city' => $geo['city'],
    ];
    $columns = array_keys($row);
    $stmt = $pdo->prepare(
        'INSERT INTO analytics_sessions (' . implode(', ', $columns) . ') VALUES (:' . implode(', :', $columns) . ')'
    );
    $stmt->execute($row);
    $row['id'] = (int) $pdo->lastInsertId();
    return $row + ['pageviews' => 0, 'events' => 0, 'duration_s' => 0];
}

function analyticsIngest(PDO $pdo, array $body, array $client): int
{
    $sid = strtolower((string) ($body['sid'] ?? ''));
    if (!preg_match('/^[a-f0-9]{16,40}$/', $sid)) {
        return 0;
    }
    $events = array_slice(array_values(array_filter((array) ($body['e'] ?? []), 'is_array')), 0, (int) analyticsConfig('max_events_per_request'));
    $context = is_array($body['c'] ?? null) ? $body['c'] : [];
    $contextPath = analyticsCleanPath($context['path'] ?? null);
    if ($events === [] || $contextPath === null) {
        return 0;
    }

    $vid = strtolower((string) ($body['vid'] ?? ''));
    $client['vid_key'] = (analyticsVisitorIdAllowed() && preg_match('/^[a-f0-9]{16,40}$/', $vid))
 ? analyticsHash($vid, 16, 'vid')
 : null;

    $allowedTypes = (array) analyticsConfig('event_types');
    $contactEvents = (array) analyticsConfig('contact_events');
    $cvPattern = (string) analyticsConfig('cv_pattern');
    $clientHash = analyticsHash($sid, 32, 'session');
    $timeout = (int) analyticsConfig('session_timeout');
    $session = analyticsFindSession($pdo, $clientHash);

    if ($session !== null && $client['vid_key'] !== null && empty($session['visitor_key'])) {
        $pdo->prepare('UPDATE analytics_sessions SET visitor_key = :k WHERE id = :id')->execute(['k' => $client['vid_key'], 'id' => $session['id']]);
        $session['visitor_key'] = $client['vid_key'];
    }

    $delta = ['pageviews' => 0, 'events' => 0, 'duration_s' => 0];
    $flags = [];
    $stored = 0;
    $exitPath = null;
    $now = date('Y-m-d H:i:s');
    $today = date('Y-m-d');

    foreach ($events as $event) {
        $type = (string) ($event['t'] ?? '');
 if (!in_array($type, $allowedTypes, true)) {
     continue;
 }
        $path = analyticsCleanPath($event['p'] ?? null) ?? $contextPath;
 $name = analyticsCleanName($event['n'] ?? '');
 $value = max(0, min(86400, (int) ($event['v'] ?? 0)));
        $pvId = is_string($event['pv'] ?? null) && preg_match('/^[a-f0-9]{8,12}$/', $event['pv']) ? $event['pv'] : null;

 if ($type === 'contact' && !in_array($name, $contactEvents, true)) {
     continue;
        }
 if (in_array($type, ['click', 'outbound', 'download', 'easter', 'contact'], true) && $name === '') {
     continue;
 }
        if ($type === 'scroll' && !in_array($value, [25, 50, 75, 100], true)) {
     continue;
        }
 if ($type === 'not_found') {
     $name = $path;
        }
 if (in_array($type, ['page_view', 'engage', 'scroll'], true) && $pvId === null) {
     continue;
        }
        if ($type === 'scroll') {
     $name = (string) $value;
        }

        $isEntry = $type === 'page_view' || $type === 'not_found';
        $stale = $session !== null && strtotime((string) $session['last_seen_at']) < time() - $timeout;
        if ($session === null || ($stale && $isEntry)) {
     if ($session === null && !$isEntry) {
  continue;
     }
     $epoch = $session === null ? 0 : (int) $session['epoch'] + 1;
     try {
         $session = analyticsCreateSession($pdo, $clientHash, $epoch, array_merge($context, ['path' => $path, 'kind' => $type]), $client);
         $delta = ['pageviews' => 0, 'events' => 0, 'duration_s' => 0];
         $flags = [];
     } catch (PDOException $exception) {
  $session = analyticsFindSession($pdo, $clientHash);
  if ($session === null) {
      throw $exception;
         }
     }
        }
        $sessionId = (int) $session['id'];

        if ($type === 'engage') {
     $duration = min(7200, max(0, (int) ($event['d'] ?? 0)));
     $scroll = min(100, max(0, (int) ($event['s'] ?? 0)));
     $select = $pdo->prepare("SELECT id, duration_s FROM analytics_events WHERE pv_id = :pv AND session_id = :s AND event_type = 'page_view' LIMIT 1");
     $select->execute(['pv' => $pvId, 's' => $sessionId]);
     $pageView = $select->fetch();
     if ($pageView) {
  $gain = max(0, $duration - (int) $pageView['duration_s']);
  $pdo->prepare(
      'UPDATE analytics_events SET duration_s = GREATEST(duration_s, :d), max_scroll = GREATEST(max_scroll, :m) WHERE id = :id'
  )->execute(['d' => $duration, 'm' => $scroll, 'id' => $pageView['id']]);
  $delta['duration_s'] += $gain;
         $stored++;
     }
     continue;
 }

 $previousPath = null;
        if ($type === 'page_view') {
     $referrer = analyticsParseReferrer($event['r'] ?? ($context['ref'] ?? null));
     $previousPath = $referrer['internal'] ? $referrer['path'] : null;
 }

 $target = null;
        if ($type === 'outbound') {
     $target = analyticsCleanName($event['m'] ?? '', 190) ?: null;
        } elseif ($type === 'easter' && $name === 'firefly_open') {
     $target = analyticsEasterEntryPath($pdo, $sessionId, (int) $session['pageviews'] + $delta['pageviews']);
        } elseif (in_array($type, ['click', 'download'], true)) {
     $target = analyticsCleanName($event['m'] ?? '', 190) ?: null;
        }

        $dedupe = null;
 if (!in_array($type, ['click', 'outbound', 'download'], true)) {
     $dedupe = md5($sessionId . '|' . ($pvId ?? $sid . '|' . $now) . '|' . $type . '|' . $name);
        }

        $insert = $pdo->prepare(
     'INSERT IGNORE INTO analytics_events
      (session_id, event_type, event_name, path, prev_path, target, pv_id, page_seq, value, duration_s, max_scroll, dedupe, created_at, event_date)
      VALUES (:session_id, :type, :name, :path, :prev, :target, :pv, :seq, :value, 0, :scroll, :dedupe, :created, :date)'
        );
 $insert->execute([
     'session_id' => $sessionId,
     'type' => $type,
     'name' => $name,
     'path' => $path,
     'prev' => $previousPath,
     'target' => $target,
     'pv' => $pvId,
     'seq' => $type === 'page_view' ? min(65535, (int) $session['pageviews'] + $delta['pageviews'] + 1) : 0,
     'value' => $value,
     'scroll' => $type === 'scroll' ? $value : 0,
     'dedupe' => $dedupe,
     'created' => $now,
     'date' => $today,
        ]);
        if ($insert->rowCount() === 0) {
     continue;
        }
        $stored++;

 if ($type === 'page_view') {
     $delta['pageviews']++;
     $exitPath = $path;
     foreach (analyticsPathFlags($path) as $flag) {
         $flags[$flag] = 1;
     }
 } else {
     $delta['events']++;
     if ($type === 'scroll' && $pvId !== null) {
         $pdo->prepare("UPDATE analytics_events SET max_scroll = GREATEST(max_scroll, :m) WHERE pv_id = :pv AND session_id = :s AND event_type = 'page_view'")
      ->execute(['m' => $value, 'pv' => $pvId, 's' => $sessionId]);
     }
     if ($type === 'download' && preg_match($cvPattern, $name)) {
  $flags['f_cv_dl'] = 1;
     }
     if ($type === 'contact') {
         $flags['f_contact'] = 1;
         if (in_array($name, ['form_start', 'form_submit', 'form_sent'], true)) {
      $flags['f_contact_start'] = 1;
  }
         if ($name === 'form_sent') {
      $flags['f_contact_sent'] = 1;
         }
     }
     if ($type === 'easter') {
  $flags['f_easter'] = 1;
     }
 }
    }

    if ($session !== null && ($stored > 0 || $delta['duration_s'] > 0)) {
        $set = ['last_seen_at = :now', 'pageviews = pageviews + :pv', 'events = events + :ev', 'duration_s = duration_s + :dur'];
        $params = ['now' => $now, 'pv' => $delta['pageviews'], 'ev' => $delta['events'], 'dur' => $delta['duration_s'], 'id' => (int) $session['id']];
 if ($exitPath !== null) {
     $set[] = 'exit_path = :exit';
     $params['exit'] = $exitPath;
 }
        foreach (array_keys($flags) as $flag) {
     if (preg_match('/^f_[a-z_]+$/', $flag)) {
         $set[] = $flag . ' = 1';
     }
        }
        $pdo->prepare('UPDATE analytics_sessions SET ' . implode(', ', $set) . ' WHERE id = :id')->execute($params);
    }

    return $stored;
}

function analyticsEasterEntryPath(PDO $pdo, int $sessionId, int $pageviews): string
{
    $stmt = $pdo->prepare(
 "SELECT COUNT(*) FROM analytics_events
  WHERE session_id = :s AND event_type = 'easter' AND event_name = 'hero_firefly_click' AND created_at >= :since"
    );
    $stmt->execute(['s' => $sessionId, 'since' => date('Y-m-d H:i:s', time() - 180)]);
    if ((int) $stmt->fetchColumn() > 0) {
        return 'luciole-accueil';
    }
    return $pageviews <= 1 ? 'acces-direct' : 'navigation-interne';
}

function analyticsRebuildDay(PDO $pdo, string $day): bool
{
    $cutoff = date('Y-m-d', strtotime('-' . analyticsSettings()['retention_days'] . ' days'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || $day < $cutoff) {
        return false;
    }

    $pdo->beginTransaction();
    try {
 foreach (['analytics_daily_sessions', 'analytics_daily_pages', 'analytics_daily_events'] as $table) {
     $pdo->prepare("DELETE FROM $table WHERE day = :d")->execute(['d' => $day]);
 }

        $pdo->prepare(
     "INSERT INTO analytics_daily_sessions
       (day, source, medium, campaign_id, device_type, country, entry_path, sessions, visitors, bounces, pageviews, duration_s,
 f_content, f_bts, f_bts_detail, f_cv, f_cv_dl, f_contact, f_contact_start, f_contact_sent, f_easter)
      SELECT started_on, source, medium, campaign_id, device_type, country, entry_path,
      COUNT(*), COUNT(DISTINCT COALESCE(visitor_key, visitor_hash)),
      SUM(CASE WHEN pageviews <= 1 AND duration_s < 10 THEN 1 ELSE 0 END),
      SUM(pageviews), SUM(duration_s),
      SUM(f_content), SUM(f_bts), SUM(f_bts_detail), SUM(f_cv), SUM(f_cv_dl), SUM(f_contact),
      SUM(f_contact_start), SUM(f_contact_sent), SUM(f_easter)
      FROM analytics_sessions WHERE started_on = :d
      GROUP BY started_on, source, medium, campaign_id, device_type, country, entry_path"
        )->execute(['d' => $day]);

 $pdo->prepare(
     "INSERT INTO analytics_daily_pages
       (day, path, source, campaign_id, device_type, country, pageviews, sessions, duration_s, duration_n, scroll75)
      SELECT e.event_date, e.path, s.source, s.campaign_id, s.device_type, s.country,
      COUNT(*), COUNT(DISTINCT e.session_id), SUM(e.duration_s),
      SUM(CASE WHEN e.duration_s > 0 THEN 1 ELSE 0 END),
      SUM(CASE WHEN e.max_scroll >= 75 THEN 1 ELSE 0 END)
      FROM analytics_events e JOIN analytics_sessions s ON s.id = e.session_id
      WHERE e.event_date = :d AND e.event_type = 'page_view'
      GROUP BY e.event_date, e.path, s.source, s.campaign_id, s.device_type, s.country"
 )->execute(['d' => $day]);

        $pdo->prepare(
     "INSERT INTO analytics_daily_events
       (day, event_type, event_name, path, source, campaign_id, device_type, country, hits, sessions)
      SELECT e.event_date, e.event_type, e.event_name, e.path, s.source, s.campaign_id, s.device_type, s.country,
      COUNT(*), COUNT(DISTINCT e.session_id)
      FROM analytics_events e JOIN analytics_sessions s ON s.id = e.session_id
      WHERE e.event_date = :d AND e.event_type NOT IN ('page_view', 'engage')
      GROUP BY e.event_date, e.event_type, e.event_name, e.path, s.source, s.campaign_id, s.device_type, s.country"
        )->execute(['d' => $day]);

        $pdo->commit();
        return true;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
     $pdo->rollBack();
        }
        error_log('Analytics rollup failed for ' . $day . ': ' . $exception->getMessage());
        return false;
    }
}

function analyticsRefreshRollups(bool $force = false): void
{
    $pdo = analyticsDb();
    $last = (int) analyticsMeta('rollup_refreshed_at', '0');
    if (!$force && time() - $last < 120) {
 return;
    }
    analyticsSetMeta('rollup_refreshed_at', (string) time());
    analyticsRebuildDay($pdo, date('Y-m-d'));
    if (analyticsMeta('rollup_yesterday', '') !== date('Y-m-d')) {
        analyticsRebuildDay($pdo, date('Y-m-d', strtotime('-1 day')));
 analyticsSetMeta('rollup_yesterday', date('Y-m-d'));
    }
    if (analyticsMeta('rollup_bootstrapped', '0') !== '1') {
        analyticsRebuildAll();
    }
}

function analyticsRebuildAll(): int
{
    $pdo = analyticsDb();
    $days = $pdo->query('SELECT DISTINCT started_on FROM analytics_sessions ORDER BY started_on')->fetchAll(PDO::FETCH_COLUMN);
    $count = 0;
    foreach ($days as $day) {
        if (analyticsRebuildDay($pdo, (string) $day)) {
     $count++;
        }
    }
    analyticsSetMeta('rollup_bootstrapped', '1');
    analyticsCacheClear();
    return $count;
}

function analyticsPurge(): array
{
    $pdo = analyticsDb();
    $cutoff = date('Y-m-d', strtotime('-' . analyticsSettings()['retention_days'] . ' days'));
    $result = [];

    $stmt = $pdo->prepare('DELETE FROM analytics_events WHERE event_date < :c');
    $stmt->execute(['c' => $cutoff]);
    $result['events'] = $stmt->rowCount();

    $stmt = $pdo->prepare(
        'DELETE s FROM analytics_sessions s
  LEFT JOIN analytics_events e ON e.session_id = s.id
  WHERE s.started_on < :c AND e.id IS NULL'
    );
    $stmt->execute(['c' => $cutoff]);
    $result['sessions'] = $stmt->rowCount();

    $stmt = $pdo->prepare('DELETE FROM analytics_campaign_clicks WHERE click_date < :c');
    $stmt->execute(['c' => $cutoff]);
    $result['clicks'] = $stmt->rowCount();

    foreach (['analytics_anon_daily', 'analytics_consent_daily'] as $table) {
        $pdo->prepare("DELETE FROM $table WHERE day < :c")->execute(['c' => $cutoff]);
    }

    $pdo->prepare('DELETE FROM analytics_rate_limit WHERE window_id < :w')->execute(['w' => intdiv(time(), 60) - 10]);
    analyticsSetMeta('last_purge', date('Y-m-d'));
    analyticsCacheClear();
    return $result;
}

function analyticsAutoMaintenance(): void
{
    if (analyticsSettings()['auto_purge'] && analyticsMeta('last_purge', '') !== date('Y-m-d')) {
        analyticsPurge();
    }
    analyticsRefreshRollups();
}

function analyticsStorageStats(): array
{
    $pdo = analyticsDb();
    $stats = [];
    foreach (['analytics_sessions', 'analytics_events', 'analytics_campaign_clicks', 'analytics_daily_sessions', 'analytics_daily_pages', 'analytics_daily_events'] as $table) {
        $stats[$table] = (int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }
    $range = $pdo->query('SELECT MIN(started_on) AS first_day, MAX(started_on) AS last_day FROM analytics_sessions')->fetch() ?: [];
    $stats['first_day'] = $range['first_day'] ?? null;
    $stats['last_day'] = $range['last_day'] ?? null;
    return $stats;
}
