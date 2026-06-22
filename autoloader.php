<?php
// autoloader.php

// Simple .env loader
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        list($name, $value) = explode('=', $line, 2);
        $_ENV[trim($name)] = trim($value);
    }
}

spl_autoload_register(function ($class) {
    // 1. Handle namespaced classes (CampRent\Shared\...)
    if (str_starts_with($class, 'CampRent\\Shared\\')) {
        $path = str_replace('CampRent\\Shared\\', '', $class);
        $path = str_replace('\\', '/', $path);
        $file = __DIR__ . '/shared/' . $path . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }

    // 2. Handle global classes (Controllers, Models, etc.)
    $baseName = basename(str_replace('\\', '/', $class));
    
    // Search directories
    $searchDirs = [
        __DIR__ . '/services/*/src/Controllers/',
        __DIR__ . '/services/*/src/Models/',
        __DIR__ . '/services/*/src/Services/',
        __DIR__ . '/services/*/src/Events/',
        __DIR__ . '/services/*/src/Middleware/',
    ];

    foreach ($searchDirs as $pattern) {
        $dirs = glob($pattern, GLOB_ONLYDIR);
        if (!$dirs) continue;
        
        foreach ($dirs as $dir) {
            $file = $dir . '/' . $baseName . '.php';
            if (file_exists($file)) {
                require_once $file;
                return;
            }
        }
    }
});
