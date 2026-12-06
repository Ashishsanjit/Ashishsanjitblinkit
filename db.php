<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

try {
    $pdo = connectDB();
} catch (PDOException $exception) {
    error_log('Blinkit database connection failed: ' . $exception->getMessage());
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(['message' => 'Service temporarily unavailable']));
}