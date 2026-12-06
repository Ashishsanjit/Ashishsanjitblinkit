<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';

function requireHttps(): void
{
    $https = isset($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== '' &&
        strtolower((string) $_SERVER['HTTPS']) !== 'off';

    if (APP_ENV !== 'local' && !$https) {
        jsonResponse(['message' => 'Use the secure HTTPS site to continue.'], 403);
    }
}

function issueCsrfToken(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function requireCsrfToken(): void
{
    $providedToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (!is_string($providedToken) || !is_string($sessionToken) ||
        $sessionToken === '' || !hash_equals($sessionToken, $providedToken)) {
        jsonResponse(['message' => 'Your session expired. Refresh the page and try again.'], 403);
    }
}
