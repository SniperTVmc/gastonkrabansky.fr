<?php

function adminIsAuthenticated(): bool
{
    return ($_SESSION['admin_logged'] ?? false) === true;
}

function requireAdmin(): void
{
    header('X-Robots-Tag: noindex, nofollow');
    if (!adminIsAuthenticated()) {
        header('Location: /admin');
        exit;
    }
    header('Cache-Control: no-store, private');
}

/**
 * Brute-force protection for the admin login: at most $limit failed attempts
 * per client (hashed IP, never stored in clear) over a 15-minute window.
 */
function adminLoginThrottleFile(): string
{
    $ip = function_exists('analyticsClientIp') ? analyticsClientIp() : (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $salt = (string) (getenv('ANALYTICS_SALT') ?: (getenv('DB_PASS') ?: 'gk'));
    return sys_get_temp_dir() . '/gk-login-' . hash_hmac('sha256', $ip, $salt) . '.json';
}

function adminLoginThrottleState(): array
{
    $file = adminLoginThrottleFile();
    $data = is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;
    if (!is_array($data) || (int) ($data['since'] ?? 0) < time() - 900) {
        return ['since' => time(), 'fails' => 0];
    }
    return ['since' => (int) $data['since'], 'fails' => (int) ($data['fails'] ?? 0)];
}

function adminLoginIsLocked(int $limit = 5): bool
{
    return adminLoginThrottleState()['fails'] >= $limit;
}

function adminLoginRegisterFailure(): void
{
    $state = adminLoginThrottleState();
    $state['fails']++;
    @file_put_contents(adminLoginThrottleFile(), json_encode($state), LOCK_EX);
}

function adminLoginResetFailures(): void
{
    $file = adminLoginThrottleFile();
    if (is_file($file)) {
        @unlink($file);
    }
}
