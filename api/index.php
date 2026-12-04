<?php

if (! is_dir('/tmp/views')) {
    mkdir('/tmp/views', 0755, true);
}

// Forward Vercel requests to Laravel's public entry point
require __DIR__.'/../public/index.php';
