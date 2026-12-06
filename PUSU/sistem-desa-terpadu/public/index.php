<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Dukung deployment langsung (../) maupun mode split public_html/ + ../sistem-desa-terpadu/ di cPanel
$basePath = file_exists(__DIR__.'/../vendor/autoload.php')
    ? realpath(__DIR__.'/..')
    : realpath(__DIR__.'/../sistem-desa-terpadu');

if (!$basePath || !file_exists($basePath.'/vendor/autoload.php')) {
    http_response_code(500);
    exit('Konfigurasi path aplikasi Laravel tidak ditemukan. Pastikan folder vendor/ dan bootstrap/ tersedia.');
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $basePath.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $basePath.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $basePath.'/bootstrap/app.php';

$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
