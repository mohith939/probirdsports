<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$dbOk = false;
try {
    require_once __DIR__ . '/src/bootstrap.php';
    \Nutronyx\Database::getConnection()->query('SELECT 1');
    $dbOk = true;
} catch (\Throwable $e) {
    http_response_code(500);
}

echo json_encode([
    'status'    => $dbOk ? 'ok' : 'error',
    'php'       => PHP_VERSION,
    'database'  => $dbOk ? 'connected' : 'error',
    'timestamp' => gmdate('c'),
]);
