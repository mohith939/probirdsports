<?php
declare(strict_types=1);

/**
 * GitHub / Git Auto-Pull Webhook Endpoint
 * Set DEPLOY_WEBHOOK_SECRET in your server environment (.env) and point
 * your GitHub repository webhook to: https://yourdomain.com/deploy-webhook
 */

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$secret = getenv('DEPLOY_WEBHOOK_SECRET') ?: ($_ENV['DEPLOY_WEBHOOK_SECRET'] ?? '');
if ($secret === '') {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'DEPLOY_WEBHOOK_SECRET not configured']);
    exit;
}

$rawBody = (string)file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
$tokenHeader = $_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? '';

$authorized = false;
if ($sigHeader !== '') {
    $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
    $authorized = hash_equals($expected, $sigHeader);
} elseif ($tokenHeader !== '') {
    $authorized = hash_equals($secret, $tokenHeader);
}

if (!$authorized) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid signature or token']);
    exit;
}

$root = escapeshellarg(__DIR__);
$cmd = "cd {$root} && git fetch origin main && git reset --hard origin/main 2>&1";
$output = [];
$exitCode = 0;
exec($cmd, $output, $exitCode);

http_response_code($exitCode === 0 ? 200 : 500);
echo json_encode([
    'ok'        => ($exitCode === 0),
    'exit_code' => $exitCode,
    'output'    => $output,
]);
