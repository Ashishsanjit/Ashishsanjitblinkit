<?php
declare(strict_types=1);

require_once __DIR__ . '/config/security.php';

header('Cache-Control: no-store, private');
requireHttps();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    jsonResponse(['message' => 'Method not allowed'], 405);
}

require_once __DIR__ . '/db.php';

$customer = $_SESSION['verified_customer'] ?? null;
$consent = $_SESSION['privacy_consent'] ?? null;
$hasCurrentConsent = is_array($customer)
    && (int) ($customer['id'] ?? 0) > 0
    && is_array($consent)
    && ($consent['notice_version'] ?? '') === APP_PRIVACY_NOTICE_VERSION
    && privacyNoticeReady();

if ($hasCurrentConsent) {
    $consentStatement = $pdo->prepare(
        'SELECT 1 FROM privacy_consents
         WHERE customer_id = :customer_id
           AND notice_version = :notice_version
           AND revoked_at IS NULL'
    );
    $consentStatement->execute([
        'customer_id' => (int) $customer['id'],
        'notice_version' => APP_PRIVACY_NOTICE_VERSION,
    ]);
    $hasCurrentConsent = (bool) $consentStatement->fetchColumn();
}

if (!$hasCurrentConsent) {
    unset($_SESSION['verified_customer'], $_SESSION['privacy_consent']);
    $customer = null;
}

jsonResponse([
    'csrf_token' => issueCsrfToken(),
    'customer' => is_array($customer) ? [
        'name' => (string) ($customer['name'] ?? ''),
        'phone' => (string) ($customer['phone'] ?? ''),
    ] : null,
    'consent_current' => $hasCurrentConsent,
]);
