<?php

// Check for Composer autoloader
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// Keep API responses clean JSON: route warnings/notices/deprecations to the
// log instead of echoing them into the response body (which corrupts JSON).
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);

ini_set('display_errors', '0');

require_once __DIR__ . '/core/utils.php';

// Simple autoloader if composer is not used
spl_autoload_register(function ($class) {
    if (class_exists($class, false)) {
        return;
    }

    $root = __DIR__;
    $file = $root . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Initialize DotEnv
$dotenv = new \core\DotEnv(__DIR__ . '/.env');
$dotenv->load();

$config = require_once __DIR__ . '/config.php';
$app = new \core\Application(__DIR__, $config);

// CORS preflight for API routes.
// OPTIONS requests never match a route in the router, so handle them here.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
    if (str_starts_with($path, '/api')) {
        \app\middlewares\CorsMiddleware::sendHeaders($_SERVER['HTTP_ORIGIN'] ?? null);
        http_response_code(204);
        exit;
    }
}

// Define Routes
/** @var \core\Router $router */
$router = $app->router;
require_once __DIR__ . '/routes/web.php';

$app->run();
