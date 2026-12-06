<?php
/**
 * Entrypoint: Data Penduduk List & Management
 */

require_once __DIR__ . '/bootstrap.php';

use App\Controllers\ResidentController;

$controller = new ResidentController();
$controller->handleRequest();