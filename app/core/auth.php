<?php

function adminIsAuthenticated(): bool
{
    return ($_SESSION['admin_logged'] ?? false) === true;
}

function requireAdmin(): void
{
    if (!adminIsAuthenticated()) {
        header('Location: /admin');
        exit;
    }
}
