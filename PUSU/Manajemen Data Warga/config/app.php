<?php
/**
 * Application Configuration
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

return [
    'name' => 'DataHub - Sistem Manajemen Data Warga',
    'env' => 'production',
    'debug' => false,
    'timezone' => 'Asia/Makassar',
    
    // Directory Paths
    'upload_dir' => APP_ROOT . '/uploads/',
    'max_upload_size' => 50 * 1024 * 1024, // 50MB
    'allowed_extensions' => ['xlsx', 'xls'],
    'allowed_mimes' => [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-excel',
        'application/octet-stream',
        'application/x-zip-compressed'
    ],
    
    // Database Defaults
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'dbname' => 'db_manajemen_excel',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ]
];
