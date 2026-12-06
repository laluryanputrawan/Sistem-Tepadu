<?php

namespace App\Controllers;

use App\Services\ExcelExportService;
use Exception;

class ExportController
{
    private ExcelExportService $exportService;

    public function __construct()
    {
        $this->exportService = new ExcelExportService();
    }

    public function handleRequest(): void
    {
        try {
            $filters = [
                'search'               => trim($_GET['q'] ?? ($_GET['search'] ?? ($_GET['search_nik'] ?? ''))),
                'jenis_kelamin'        => trim($_GET['filter_jenis_kelamin'] ?? ($_GET['jenis_kelamin'] ?? '')),
                'dusun'                => trim($_GET['filter_dusun'] ?? ($_GET['dusun'] ?? '')),
                'desa'                 => trim($_GET['filter_desa'] ?? ($_GET['desa'] ?? '')),
                'pekerjaan'            => trim($_GET['filter_pekerjaan'] ?? ($_GET['pekerjaan'] ?? '')),
                'highlight_duplicates' => isset($_GET['highlight_duplicates']) ? ($_GET['highlight_duplicates'] === '1' || $_GET['highlight_duplicates'] === 'true') : null,
            ];
            $this->exportService->exportToExcel($filters);
        } catch (Exception $e) {
            die("Gagal meng-export data ke Excel: " . htmlspecialchars($e->getMessage()));
        }
    }
}
