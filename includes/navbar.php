<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/functions.php';

function renderNavbar(): void
{
    $links = [
        'Home' => '/index.php',
        'Products' => '/products/all-products.php',
        'Cart' => '/cart.php',
        'Orders' => '/orders.php',
        'Offers' => '/offers.php',
        'Account' => '/login.php',
    ];
    echo '<nav class="site-nav" aria-label="Main navigation">';
    foreach ($links as $label => $path) {
        echo '<a href="' . escapeHtml(appUrl($path)) . '">' . escapeHtml($label) . '</a>';
    }
    echo '</nav>';
}
