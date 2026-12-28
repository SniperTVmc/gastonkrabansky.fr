<?php
declare(strict_types=1);

final class SessionManager
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        foreach ([
            'session.use_strict_mode' => '1',
            'session.use_only_cookies' => '1',
            'session.use_trans_sid' => '0',
        ] as $setting => $value) {
            if (ini_set($setting, $value) === false) {
                throw new RuntimeException('Impossible de sécuriser la session.');
            }
        }

        $https = isset($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== ''
            && strtolower((string) $_SERVER['HTTPS']) !== 'off';

        if (!session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ])) {
            throw new RuntimeException('Impossible de configurer le cookie de session.');
        }

        if (!session_start()) {
            throw new RuntimeException('Impossible de démarrer la session.');
        }
    }

    public static function regenerate(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !session_regenerate_id(true)) {
            throw new RuntimeException('Impossible de renouveler la session.');
        }
    }

    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);

        if (!session_destroy()) {
            throw new RuntimeException('Impossible de détruire la session.');
        }
    }
}
