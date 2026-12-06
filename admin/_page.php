<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/page.php';
$title = isset($adminPageTitle) && is_string($adminPageTitle)
    ? 'Admin: ' . $adminPageTitle
    : 'Admin';
renderPage($title, 'Administration starter page.');
