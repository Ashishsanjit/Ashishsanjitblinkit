<?php
declare(strict_types=1);

require_once __DIR__ . '/config/security.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(['message' => 'Method not allowed'], 405);
}

requireHttps();
requireCsrfToken();

require_once __DIR__ . '/db.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    jsonResponse(['message' => 'Invalid request'], 400);
}

$action = (string) ($input['action'] ?? '');
$name = trim((string) ($input['name'] ?? ''));
$phone = trim((string) ($input['phone'] ?? ''));

if ($action === 'revoke') {
    $customer = $_SESSION['verified_customer'] ?? null;
    if (is_array($customer) && (int) ($customer['id'] ?? 0) > 0) {
        try {
            $revokeStatement = $pdo->prepare(
                'UPDATE privacy_consents
                 SET revoked_at = CURRENT_TIMESTAMP
                 WHERE customer_id = :customer_id AND revoked_at IS NULL'
            );
            $revokeStatement->execute(['customer_id' => (int) $customer['id']]);
        } catch (PDOException $exception) {
            error_log('Blinkit privacy consent withdrawal failed: ' . $exception->getMessage());
            jsonResponse(['message' => 'Your consent withdrawal could not be recorded. Please try again.'], 500);
        }
    }

    unset(
        $_SESSION['verified_customer'],
        $_SESSION['privacy_consent'],
        $_SESSION['otp_pending']
    );
    jsonResponse(['message' => 'Privacy consent withdrawn']);
}

if (!in_array($action, ['send', 'verify'], true)) {
    jsonResponse(['message' => 'Invalid action'], 400);
}

if (!privacyNoticeReady()) {
    jsonResponse(['message' => 'Account verification is not available until the privacy notice is configured.'], 503);
}

if ($name === '' || strlen($name) > 60) {
    jsonResponse(['message' => 'Enter a valid name'], 400);
}

if (!preg_match('/^[0-9]{10}$/D', $phone)) {
    jsonResponse(['message' => 'Enter a valid 10-digit phone number'], 400);
}

if ($action === 'send') {
    if (($input['consent'] ?? false) !== true) {
        jsonResponse(['message' => 'Accept the privacy notice before requesting an OTP.'], 400);
    }

    $localDevOtp = APP_ENV === 'local' &&
        preg_match('/^[0-9]{6}$/D', APP_LOCAL_DEV_OTP) === 1;

    if (!$localDevOtp && (MSG91_AUTH_KEY === '' || MSG91_TEMPLATE_ID === '' ||
        !preg_match('/^[0-9]{1,3}$/D', MSG91_COUNTRY_CODE))) {
        error_log('MSG91 is not configured with an auth key, template, and country code.');
        jsonResponse(['message' => 'SMS verification is not configured yet.'], 503);
    }

    $now = time();
    $sendWindow = $_SESSION['otp_send_window'] ?? null;
    if (!is_array($sendWindow) ||
        !isset($sendWindow['started_at'], $sendWindow['count']) ||
        (int) $sendWindow['started_at'] < $now - 900) {
        $sendWindow = ['started_at' => $now, 'count' => 0];
    }

    if ((int) $sendWindow['count'] >= 5) {
        jsonResponse(['message' => 'Too many OTP requests. Try again later.'], 429);
    }

    $lastSentAt = (int) ($_SESSION['otp_send_last_at'] ?? 0);
    if ($lastSentAt > 0 && $lastSentAt > $now - 60) {
        jsonResponse(['message' => 'Please wait before requesting another OTP.'], 429);
    }

    $sendWindow['count'] = (int) $sendWindow['count'] + 1;
    $_SESSION['otp_send_window'] = $sendWindow;
    $_SESSION['otp_send_last_at'] = $now;

    $_SESSION['otp_pending'] = [
        'name' => $name,
        'phone' => $phone,
        'expires_at' => $now + 300,
        'attempts' => 0,
        'local_dev' => $localDevOtp,
    ];

    if ($localDevOtp) {
        jsonResponse([
            'message' => 'Local OTP ready',
            'dev_otp' => APP_LOCAL_DEV_OTP,
        ]);
    }

    $mobile = MSG91_COUNTRY_CODE . $phone;
    $result = requestMsg91('POST', 'otp', [
        'template_id' => MSG91_TEMPLATE_ID,
        'mobile' => $mobile,
        'otp_length' => '6',
        'otp_expiry' => '5',
    ]);

    if (!$result['transport_ok'] || $result['http_status'] < 200 ||
        $result['http_status'] >= 300 || !is_array($result['payload']) ||
        strtolower((string) ($result['payload']['type'] ?? '')) !== 'success') {
        error_log('MSG91 OTP send failed with HTTP status ' . $result['http_status'] . '.');
        jsonResponse(['message' => 'OTP could not be sent. Check the phone number and try again later.'], 502);
    }

    jsonResponse(['message' => 'OTP sent']);
}

$pending = $_SESSION['otp_pending'] ?? null;
$submittedOtp = trim((string) ($input['otp'] ?? ''));

if (($input['consent'] ?? false) !== true ||
    !is_array($pending) ||
    ($pending['name'] ?? '') !== $name ||
    ($pending['phone'] ?? '') !== $phone ||
    (int) ($pending['expires_at'] ?? 0) < time()) {
    unset($_SESSION['otp_pending']);
    jsonResponse(['message' => 'OTP expired or invalid. Please request a new one.'], 400);
}

if (!preg_match('/^[0-9]{6}$/D', $submittedOtp)) {
    jsonResponse(['message' => 'Enter the 6-digit OTP'], 400);
}

$attempts = (int) ($pending['attempts'] ?? 0);
if ($attempts >= 5) {
    unset($_SESSION['otp_pending']);
    jsonResponse(['message' => 'Too many incorrect attempts. Request a new OTP.'], 429);
}

if (($pending['local_dev'] ?? false) !== true &&
    (MSG91_AUTH_KEY === '' || MSG91_TEMPLATE_ID === '' ||
    !preg_match('/^[0-9]{1,3}$/D', MSG91_COUNTRY_CODE))) {
    error_log('MSG91 is not configured with an auth key, template, and country code.');
    jsonResponse(['message' => 'SMS verification is not configured yet.'], 503);
}

if (($pending['local_dev'] ?? false) === true &&
    $submittedOtp !== APP_LOCAL_DEV_OTP) {
    $pending['attempts'] = $attempts + 1;
    if ($pending['attempts'] >= 5) {
        unset($_SESSION['otp_pending']);
        jsonResponse(['message' => 'Too many incorrect attempts. Request a new OTP.'], 429);
    }
    $_SESSION['otp_pending'] = $pending;
    jsonResponse(['message' => 'The OTP is incorrect or expired.'], 400);
}

if (($pending['local_dev'] ?? false) !== true) {
    $result = requestMsg91('GET', 'otp/verify', [
        'otp' => $submittedOtp,
        'mobile' => MSG91_COUNTRY_CODE . $phone,
    ]);

    if (!$result['transport_ok'] || $result['http_status'] < 200 ||
        $result['http_status'] >= 300 || !is_array($result['payload'])) {
        error_log('MSG91 OTP verification failed with HTTP status ' . $result['http_status'] . '.');
        jsonResponse(['message' => 'OTP verification is temporarily unavailable. Try again later.'], 502);
    }

    if (strtolower((string) ($result['payload']['type'] ?? '')) !== 'success') {
        $pending['attempts'] = $attempts + 1;
        if ($pending['attempts'] >= 5) {
            unset($_SESSION['otp_pending']);
            jsonResponse(['message' => 'Too many incorrect attempts. Request a new OTP.'], 429);
        }
        $_SESSION['otp_pending'] = $pending;
        jsonResponse(['message' => 'The OTP is incorrect or expired.'], 400);
    }
}

try {
    $pdo->beginTransaction();

    $customerStatement = $pdo->prepare(
        'INSERT INTO customers (name, phone, password_hash)
         VALUES (:name, :phone, :password_hash)
         ON DUPLICATE KEY UPDATE name = VALUES(name)'
    );
    $customerStatement->execute([
        'name' => $name,
        'phone' => $phone,
        'password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
    ]);

    $customerIdStatement = $pdo->prepare('SELECT id FROM customers WHERE phone = :phone');
    $customerIdStatement->execute(['phone' => $phone]);
    $customerId = (int) $customerIdStatement->fetchColumn();
    if ($customerId < 1) {
        throw new RuntimeException('Verified customer record was not found.');
    }

    $consentStatement = $pdo->prepare(
        'INSERT INTO privacy_consents (customer_id, notice_version, consented_at, revoked_at)
         VALUES (:customer_id, :notice_version, CURRENT_TIMESTAMP, NULL)
         ON DUPLICATE KEY UPDATE consented_at = CURRENT_TIMESTAMP, revoked_at = NULL'
    );
    $consentStatement->execute([
        'customer_id' => $customerId,
        'notice_version' => APP_PRIVACY_NOTICE_VERSION,
    ]);

    $pdo->commit();
    session_regenerate_id(true);
    $_SESSION['verified_customer'] = [
        'id' => $customerId,
        'name' => $name,
        'phone' => $phone,
    ];
    $_SESSION['privacy_consent'] = [
        'notice_version' => APP_PRIVACY_NOTICE_VERSION,
        'consented_at' => time(),
    ];
    unset($_SESSION['otp_pending']);

    jsonResponse(['message' => 'Account details saved']);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Blinkit verified customer save failed: ' . $exception->getMessage());
    jsonResponse(['message' => 'Details could not be saved'], 500);
}

function requestMsg91(string $method, string $endpoint, array $parameters): array
{
    if (!function_exists('curl_init')) {
        error_log('The PHP cURL extension is required for MSG91 verification.');
        return ['transport_ok' => false, 'http_status' => 0, 'payload' => null];
    }

    $url = 'https://control.msg91.com/api/v5/' . $endpoint . '?' .
        http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    $curl = curl_init($url);
    if ($curl === false) {
        error_log('Unable to initialize the MSG91 HTTP client.');
        return ['transport_ok' => false, 'http_status' => 0, 'payload' => null];
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'authkey: ' . MSG91_AUTH_KEY,
            'Accept: application/json',
            'Content-Type: application/json',
        ],
    ];
    if ($method === 'POST') {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = '{}';
    } else {
        $options[CURLOPT_HTTPGET] = true;
    }

    if (!curl_setopt_array($curl, $options)) {
        error_log('Unable to configure the MSG91 HTTP client.');
        return ['transport_ok' => false, 'http_status' => 0, 'payload' => null];
    }

    $responseBody = curl_exec($curl);
    $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $transportOk = $responseBody !== false;
    if (!$transportOk) {
        error_log('MSG91 HTTP request failed with cURL error ' . curl_errno($curl) . '.');
    }

    $payload = $transportOk ? json_decode((string) $responseBody, true) : null;
    return [
        'transport_ok' => $transportOk,
        'http_status' => $httpStatus,
        'payload' => is_array($payload) ? $payload : null,
    ];
}
