<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function appUrl(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirectTo(string $path): void
{
    header('Location: ' . appUrl($path), true, 302);
    exit;
}

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function privacyNoticeReady(): bool
{
    return APP_PRIVACY_POLICY_READY
        && APP_OWNER_NAME !== ''
        && stripos(APP_OWNER_NAME, 'replace') === false
        && filter_var(APP_PRIVACY_CONTACT, FILTER_VALIDATE_EMAIL) !== false
        && stripos(APP_DATA_RETENTION, 'replace') === false
        && APP_DATA_RETENTION !== ''
        && APP_PRIVACY_NOTICE_VERSION !== '';
}
