<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/page.php';
$title = isset($paymentPageTitle) && is_string($paymentPageTitle)
    ? 'Payment: ' . $paymentPageTitle
    : 'Payment';
renderPage($title, 'Payment integrations are not configured in this scaffold.');
