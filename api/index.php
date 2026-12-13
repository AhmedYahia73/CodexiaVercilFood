<?php

if (! is_dir('/tmp/views')) {
    mkdir('/tmp/views', 0755, true);
}

// Prevent Symfony/Laravel from treating "/api" as the application's base URL
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

// Forward Vercel requests to Laravel's public entry point
require __DIR__.'/../public/index.php';
