<?php
/**
 * Application Bootstrap File
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', __DIR__);
}

// Ensure sufficient memory and execution time for processing large Excel datasets
@ini_set('memory_limit', '512M');
@set_time_limit(300);

// 1. Load Composer Autoloader if available
if (file_exists(APP_ROOT . '/vendor/autoload.php')) {
    require_once APP_ROOT . '/vendor/autoload.php';
}

// 2. Custom PSR-4 Autoloader for App and Config namespaces
spl_autoload_register(function ($class) {
    $prefixMap = [
        'App\\' => APP_ROOT . '/app/',
        'Config\\' => APP_ROOT . '/config/',
    ];

    foreach ($prefixMap as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }

        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// 3. Ensure Session is started securely
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// 4. Load Security Headers
\App\Helpers\Security::applyHeaders();
