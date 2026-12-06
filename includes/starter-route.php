<?php
declare(strict_types=1);

require_once __DIR__ . '/page.php';

$title = isset($scaffoldTitle) && is_string($scaffoldTitle) ? $scaffoldTitle : 'Starter page';
$description = isset($scaffoldDescription) && is_string($scaffoldDescription)
    ? $scaffoldDescription
    : '';

renderPage($title, $description);
