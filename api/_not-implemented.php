<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/functions.php';

$endpoint = isset($apiEndpoint) && is_string($apiEndpoint) ? $apiEndpoint : 'API endpoint';
jsonResponse([
    'status' => 'not_implemented',
    'message' => $endpoint . ' is scaffolded but not implemented yet.',
], 501);
