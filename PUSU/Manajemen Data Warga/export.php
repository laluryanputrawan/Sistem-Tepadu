<?php
/**
 * Entrypoint: Export Data to Excel File
 */

require_once __DIR__ . '/bootstrap.php';

use App\Controllers\ExportController;

$controller = new ExportController();
$controller->handleRequest();