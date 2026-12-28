<?php
declare(strict_types=1);

final class CsrfTokenManager
{
    private const SESSION_KEY = 'admin_csrf';

    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION[self::SESSION_KEY];
    }

    public static function isValid(string $token): bool
    {
        $sessionToken = (string) ($_SESSION[self::SESSION_KEY] ?? '');
        return $sessionToken !== '' && hash_equals($sessionToken, $token);
    }
}
