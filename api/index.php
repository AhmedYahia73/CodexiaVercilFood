<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (! is_dir('/tmp/views')) {
    mkdir('/tmp/views', 0755, true);
}

// Prevent Symfony/Laravel from treating "/api" as the application's base URL
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$configCache = $_ENV['APP_CONFIG_CACHE'] ?? getenv('APP_CONFIG_CACHE') ?: '/tmp/config.php';
$routesCache = $_ENV['APP_ROUTES_CACHE'] ?? getenv('APP_ROUTES_CACHE') ?: '/tmp/routes.php';

if (! file_exists($configCache) || ! file_exists($routesCache)) {
    try {
        $console = $app->make(Kernel::class);

        if (! file_exists($configCache)) {
            $console->call('config:cache');
        }

        if (! file_exists($routesCache)) {
            $console->call('route:cache');
        }
    } catch (Throwable) {
        // Fallback to uncached boot if caching fails in serverless runtime.
    }
}

$app->handleRequest(Request::capture());
