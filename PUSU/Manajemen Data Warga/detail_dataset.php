<?php
/**
 * Entrypoint: Detail & Sync Dataset Excel
 */

require_once __DIR__ . '/bootstrap.php';

use App\Controllers\DatasetController;

$controller = new DatasetController();
$controller->handleRequest();