<?php

if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || getenv('VERCEL')) {
    $tmpDirs = [
        '/tmp/bootstrap/cache',
        '/tmp/storage/app/public',
        '/tmp/storage/framework/cache/data',
        '/tmp/storage/framework/sessions',
        '/tmp/storage/framework/views',
        '/tmp/storage/logs',
    ];

    foreach ($tmpDirs as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    $defaults = [
        'APP_CONFIG_CACHE' => '/tmp/bootstrap/cache/config.php',
        'APP_EVENTS_CACHE' => '/tmp/bootstrap/cache/events.php',
        'APP_PACKAGES_CACHE' => '/tmp/bootstrap/cache/packages.php',
        'APP_ROUTES_CACHE' => '/tmp/bootstrap/cache/routes-v7.php',
        'APP_SERVICES_CACHE' => '/tmp/bootstrap/cache/services.php',
        'VIEW_COMPILED_PATH' => '/tmp/storage/framework/views',
        'CACHE_DRIVER' => 'array',
        'SESSION_DRIVER' => 'cookie',
        'LOG_CHANNEL' => 'stderr',
    ];

    foreach ($defaults as $key => $value) {
        if (!isset($_ENV[$key]) && !isset($_SERVER[$key]) && getenv($key) === false) {
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}

// Prevent Symfony Request::prepareBaseUrl() from stripping "/api" when served via /api/index.php
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
if (isset($_SERVER['ORIG_SCRIPT_NAME'])) {
    $_SERVER['ORIG_SCRIPT_NAME'] = '/index.php';
}

require __DIR__ . '/../public/index.php';
