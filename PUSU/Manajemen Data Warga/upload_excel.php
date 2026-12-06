<?php
/**
 * Entrypoint: Upload Dataset Excel
 */

require_once __DIR__ . '/bootstrap.php';

use App\Controllers\UploadController;

$controller = new UploadController();
$controller->handleRequest();