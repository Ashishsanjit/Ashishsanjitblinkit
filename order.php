<?php
declare(strict_types=1);

require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/catalog.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, private');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(['message' => 'Method not allowed'], 405);
}

requireHttps();
requireCsrfToken();
require_once __DIR__ . '/db.php';

if (!privacyNoticeReady()) {
    jsonResponse(['message' => 'Order placement is not available until the privacy notice is configured.'], 503);
}

$verifiedCustomer = $_SESSION['verified_customer'] ?? null;
$privacyConsent = $_SESSION['privacy_consent'] ?? null;
if (!is_array($verifiedCustomer) ||
    !is_array($privacyConsent) ||
    (int) ($verifiedCustomer['id'] ?? 0) < 1 ||
    ($privacyConsent['notice_version'] ?? '') !== APP_PRIVACY_NOTICE_VERSION) {
    jsonResponse(['message' => 'Verify your phone number before placing an order.'], 401);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    jsonResponse(['message' => 'Invalid order'], 400);
}

$consentStatement = $pdo->prepare(
    'SELECT 1 FROM privacy_consents
     WHERE customer_id = :customer_id
       AND notice_version = :notice_version
       AND revoked_at IS NULL'
);
$consentStatement->execute([
    'customer_id' => (int) $verifiedCustomer['id'],
    'notice_version' => APP_PRIVACY_NOTICE_VERSION,
]);
if (!$consentStatement->fetchColumn()) {
    unset($_SESSION['verified_customer'], $_SESSION['privacy_consent']);
    jsonResponse(['message' => 'Your privacy consent is no longer active. Verify your phone and consent again.'], 401);
}

$address = trim((string) ($input['address'] ?? ''));
$payment = trim((string) ($input['payment'] ?? ''));
$items = $input['items'] ?? null;

if ($address === '' || strlen($address) > 500 ||
    !is_array($items) || count($items) === 0 ||
    !in_array($payment, ['Cash on Delivery', 'Manual UPI'], true)) {
    jsonResponse(['message' => 'Invalid order details'], 400);
}

if ($payment === 'Manual UPI' &&
    (preg_match('/^[A-Za-z0-9._-]{2,256}@[A-Za-z0-9.-]{2,64}$/D', APP_UPI_ID) !== 1 ||
    APP_UPI_PAYEE_NAME === '' || strlen(APP_UPI_PAYEE_NAME) > 100)) {
    jsonResponse(['message' => 'Manual UPI is not configured. Set a valid UPI ID and public payee name in config/local.php.'], 503);
}

$catalog = [];
try {
    $catalog = loadProductCatalog();
} catch (RuntimeException $exception) {
    error_log('Blinkit product catalog unavailable: ' . $exception->getMessage());
    jsonResponse(['message' => 'The product catalog is temporarily unavailable.'], 503);
}

if (count($items) > count($catalog)) {
    jsonResponse(['message' => 'Invalid order items'], 400);
}

$totalCents = 0;
$validatedItems = [];
$seenProductIds = [];
foreach ($items as $item) {
    if (!is_array($item) ||
        !isset($item['id'], $item['quantity']) ||
        !is_string($item['id']) ||
        !isset($catalog[$item['id']]) ||
        !is_int($item['quantity']) ||
        $item['quantity'] < 1 ||
        $item['quantity'] > 99 ||
        isset($seenProductIds[$item['id']])) {
        jsonResponse(['message' => 'Invalid order items'], 400);
    }

    $product = $catalog[$item['id']];
    $seenProductIds[$item['id']] = true;
    $totalCents += $product['price_cents'] * $item['quantity'];
    $validatedItems[] = [
        'id' => $item['id'],
        'name' => $product['name'],
        'price' => $product['price_cents'] / 100,
        'quantity' => $item['quantity'],
    ];
}
$total = $totalCents / 100;

try {
    $pdo->beginTransaction();
    $customerId = (int) $verifiedCustomer['id'];

    $addressStatement = $pdo->prepare(
        'INSERT INTO addresses (customer_id, label, address_text, is_default)
         VALUES (:customer_id, :label, :address, :is_default)'
    );
    $addressStatement->execute([
        'customer_id' => $customerId,
        'label' => 'Delivery',
        'address' => $address,
        'is_default' => 0,
    ]);

    $orderStatement = $pdo->prepare(
        'INSERT INTO orders (customer_id, delivery_address, total, payment_method, status)
         VALUES (:customer_id, :address, :total, :payment, :status)'
    );
    $orderStatement->execute([
        'customer_id' => $customerId,
        'address' => $address,
        'total' => $total,
        'payment' => $payment,
        'status' => 'pending',
    ]);
    $orderId = (int) $pdo->lastInsertId();

    $itemStatement = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price)
         VALUES (:order_id, :product_id, :product_name, :quantity, :unit_price)'
    );
    foreach ($validatedItems as $item) {
        $itemStatement->execute([
            'order_id' => $orderId,
            'product_id' => $item['id'],
            'product_name' => $item['name'],
            'quantity' => $item['quantity'],
            'unit_price' => $item['price'],
        ]);
    }

    $paymentStatement = $pdo->prepare(
        'INSERT INTO payments (order_id, provider, provider_reference, amount, currency, status)
         VALUES (:order_id, :provider, :provider_reference, :amount, :currency, :status)'
    );
    $paymentStatement->execute([
        'order_id' => $orderId,
        'provider' => $payment === 'Manual UPI' ? 'manual_upi' : 'cod',
        'provider_reference' => null,
        'amount' => $total,
        'currency' => 'INR',
        'status' => 'pending',
    ]);

    $pdo->commit();
    $response = [
        'message' => 'Order saved',
        'order_number' => 'BL' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT),
        'status' => 'pending',
    ];
    if ($payment === 'Manual UPI') {
        $response['manual_upi'] = [
            'upi_id' => APP_UPI_ID,
            'payee_name' => APP_UPI_PAYEE_NAME,
            'amount' => number_format($total, 2, '.', ''),
            'payment_uri' => 'upi://pay?' . http_build_query([
                'pa' => APP_UPI_ID,
                'pn' => APP_UPI_PAYEE_NAME,
                'am' => number_format($total, 2, '.', ''),
                'cu' => 'INR',
                'tn' => 'Order BL' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT),
            ], '', '&', PHP_QUERY_RFC3986),
        ];
    }
    jsonResponse($response);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Blinkit order save failed: ' . $exception->getMessage());
    jsonResponse(['message' => 'Order could not be saved'], 500);
}
