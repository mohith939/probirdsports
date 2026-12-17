<?php
/**
 * ProBird Sports - Clean URL Router for PHP Built-in Server
 * Run with: php -S localhost:8000 router.php
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$decodedUri = rawurldecode($uri);
$filePath = __DIR__ . $decodedUri;

// Serve existing static files directly (images, CSS, JS, fonts, etc.)
if ($decodedUri !== '/' && is_file($filePath)) {
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    if ($ext !== 'php') {
        return false;
    }
}

// Product slug route: /product/<slug>
if (preg_match('#^/product/([^/]+)/?$#', $decodedUri, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/product.php';
    return true;
}

// Shareable coupon route: /coupon/<CODE>
if (preg_match('#^/coupon/([^/]+)/?$#', $decodedUri, $m)) {
    $_GET['code'] = $m[1];
    require __DIR__ . '/apply-coupon.php';
    return true;
}

// Root home route
if ($decodedUri === '/' || $decodedUri === '/index' || $decodedUri === '/index.php') {
    require __DIR__ . '/index.php';
    return true;
}

// Admin root route
if ($decodedUri === '/admin' || $decodedUri === '/admin/') {
    require __DIR__ . '/admin/index.php';
    return true;
}

// Extensionless PHP routes (e.g. /shop -> /shop.php, /about -> /about.php, /admin/orders -> /admin/orders.php)
$trimmed = rtrim($decodedUri, '/');
$phpTarget = __DIR__ . $trimmed . '.php';
if ($trimmed !== '' && is_file($phpTarget)) {
    require $phpTarget;
    return true;
}

// Direct .php file fallback
if (is_file($filePath) && strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'php') {
    require $filePath;
    return true;
}

http_response_code(404);
require __DIR__ . '/index.php';
return true;
