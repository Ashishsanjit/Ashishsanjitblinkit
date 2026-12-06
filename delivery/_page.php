<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/page.php';
$title = isset($deliveryPageTitle) && is_string($deliveryPageTitle)
    ? 'Delivery: ' . $deliveryPageTitle
    : 'Delivery';
renderPage($title, 'Delivery partner starter page.');
