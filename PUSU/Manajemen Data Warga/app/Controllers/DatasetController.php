<?php

namespace App\Controllers;

use App\Helpers\Security;
use App\Repositories\DatasetRepository;
use App\Repositories\ResidentRepository;
use App\Services\ExcelReaderService;
use App\Services\ResidentService;
use Exception;

class DatasetController
{
    private ExcelReaderService $excelService;
    private ResidentService $residentService;
    private ResidentRepository $residentRepo;
    private DatasetRepository $datasetRepo;
    private array $excelConfig;

    public function __construct()
    {
        $this->excelService    = new ExcelReaderService();
        $this->residentService = new ResidentService();
        $this->residentRepo    = new ResidentRepository();
        $this->datasetRepo     = new DatasetRepository();
        $this->excelConfig     = require APP_ROOT . '/config/excel.php';
    }

    public function handleRequest(): void
    {
        $nama_file = basename($_GET['id'] ?? '');
        $excelFile = $this->datasetRepo->getFilePath($nama_file);

        $defaultColumnIndex = $this->excelConfig['default_columns'];
        $dbFieldOrder       = $this->excelConfig['db_field_order'];
        $defaultStartRow    = (int)($this->excelConfig['default_start_row'] ?? 8);

        $uploadMessage   = '';
        $uploadStatus    = null;

        // Read Excel File if exists
        $rows = [];
        $detectedHeaders = [];
        $autoDetected = [
            'column_index'     => $defaultColumnIndex,
            'data_start_row'   => $defaultStartRow,
            'detected_headers' => [],
            'header_row_index' => null
        ];

        if (file_exists($excelFile)) {
            try {
                $rows = $this->excelService->readExcelFile($excelFile);
                if (!empty($rows)) {
                    $autoDetected    = $this->excelService->autoDetectHeaderAndColumns($rows);
                    $detectedHeaders = $autoDetected['detected_headers'] ?? [];
                }
            } catch (Exception $e) {
                $uploadMessage = "❌ Gagal Membaca File Excel: " . $e->getMessage();
                $uploadStatus  = false;
            }
        }

        // Handle POST column mapping configuration save / reset
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
            if ($_POST['action'] === 'save_config') {
                if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                    $savedStartRow = max(1, (int)($_POST['data_start_row'] ?? ($autoDetected['data_start_row'] ?? $defaultStartRow)));
                    $savedCols = [];
                    foreach ($dbFieldOrder as $field) {
                        if (isset($_POST['col_' . $field])) {
                            $savedCols[$field] = (int)$_POST['col_' . $field];
                        } elseif (isset($autoDetected['column_index'][$field])) {
                            $savedCols[$field] = (int)$autoDetected['column_index'][$field];
                        } else {
                            $savedCols[$field] = $defaultColumnIndex[$field] ?? -1;
                        }
                    }

                    if (!isset($_SESSION['dataset_config'])) {
                        $_SESSION['dataset_config'] = [];
                    }
                    $_SESSION['dataset_config'][$nama_file] = [
                        'custom_set'     => true,
                        'data_start_row' => $savedStartRow,
                        'column_index'   => $savedCols
                    ];

                    $uploadMessage = "✅ Pengaturan pemetaan kolom & baris Excel berhasil disimpan dan diterapkan!";
                    $uploadStatus  = true;
                } else {
                    $uploadMessage = "❌ Sesi keamanan (CSRF Token) telah kedaluwarsa. Silakan refresh halaman.";
                    $uploadStatus  = false;
                }
            } elseif ($_POST['action'] === 'reset_config') {
                if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                    if (isset($_SESSION['dataset_config'][$nama_file])) {
                        unset($_SESSION['dataset_config'][$nama_file]);
                    }
                    $uploadMessage = "ℹ️ Konfigurasi pemetaan kolom berhasil di-reset ke deteksi otomatis / default.";
                    $uploadStatus  = true;
                } else {
                    $uploadMessage = "❌ Sesi keamanan (CSRF Token) telah kedaluwarsa. Silakan refresh halaman.";
                    $uploadStatus  = false;
                }
            }
        }

        // Determine active Start Row & Column Mapping
        $fileCustomConfig = $_SESSION['dataset_config'][$nama_file] ?? null;
        if (!empty($fileCustomConfig['custom_set'])) {
            $dataStartRow    = (int)($fileCustomConfig['data_start_row'] ?? $defaultStartRow);
            $columnIndex     = $fileCustomConfig['column_index'] ?? $defaultColumnIndex;
            $isCustomMapping = true;
        } else {
            $dataStartRow    = (int)($autoDetected['data_start_row'] ?? $defaultStartRow);
            $columnIndex     = $autoDetected['column_index'] ?? $defaultColumnIndex;
            $isCustomMapping = false;
        }

        // Fetch DB Statistics for view cards
        $overallStats   = $this->residentRepo->getOverallStats();
        $totalRecordDb  = $overallStats['total_record'];
        $totalKkDb      = $overallStats['total_kk'];
        $totalLaki      = $overallStats['total_laki'];
        $totalPerempuan = $overallStats['total_perempuan'];

        // Handle Mass Sync POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_excel_json') {
            try {
                if (!Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                    throw new Exception("Sesi keamanan (CSRF Token) telah kedaluwarsa.");
                }

                $rawJson = $_POST['payload_json'] ?? '[]';
                $dataToUpload = json_decode($rawJson, true);

                if (empty($dataToUpload) && !empty($rows)) {
                    $dataToUpload = $this->excelService->buildJsonPayload($rows, $columnIndex, $dataStartRow);
                }

                $processed = $this->residentService->syncMassData($dataToUpload);
                $uploadMessage = "✅ Sinkronisasi Massal Berhasil! Total <strong>{$processed}</strong> data berhasil disinkronkan ke database.";
                $uploadStatus  = true;

                // Refresh statistics after sync
                $overallStats   = $this->residentRepo->getOverallStats();
                $totalRecordDb  = $overallStats['total_record'];
                $totalKkDb      = $overallStats['total_kk'];
            } catch (Exception $e) {
                $uploadMessage = "❌ Gagal Sinkronisasi: " . $e->getMessage();
                $uploadStatus  = false;
            }
        }

        // Handle Single Row Sync POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_single_row') {
            try {
                if (!Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                    throw new Exception("Sesi keamanan (CSRF Token) telah kedaluwarsa.");
                }

                $rawRowJson = $_POST['single_row_json'] ?? '{}';
                $singleRecord = json_decode($rawRowJson, true);

                $this->residentService->syncSingleData($singleRecord);
                $namaPenduduk = htmlspecialchars($singleRecord['nama'] ?? '');
                $uploadMessage = "✅ Berhasil Sinkronkan Single Data atas nama <strong>{$namaPenduduk}</strong> ke database.";
                $uploadStatus  = true;

                // Refresh statistics
                $overallStats   = $this->residentRepo->getOverallStats();
                $totalRecordDb  = $overallStats['total_record'];
                $totalKkDb      = $overallStats['total_kk'];
            } catch (Exception $e) {
                $uploadMessage = "❌ Gagal Sinkronisasi Single: " . $e->getMessage();
                $uploadStatus  = false;
            }
        }

        // Parse Payload & Analyze Data against DB
        $jsonPayload     = [];
        $analysisSummary = null;

        if (!empty($rows)) {
            try {
                $rawPayload      = $this->excelService->buildJsonPayload($rows, $columnIndex, $dataStartRow);
                $analysisResult  = $this->excelService->analyzePayloadAgainstDb($rawPayload);
                $jsonPayload     = $analysisResult['payload'];
                $analysisSummary = $analysisResult['summary'];
            } catch (Exception $e) {
                if ($uploadStatus === null) {
                    $uploadMessage = "❌ Gagal Memproses Data Excel: " . $e->getMessage();
                    $uploadStatus  = false;
                }
            }
        }

        // Preview Table Pagination to prevent browser DOM lag
        $totalItems    = count($jsonPayload);
        $previewLimit  = isset($_GET['preview_limit']) ? (int)$_GET['preview_limit'] : 50;
        if (!in_array($previewLimit, [25, 50, 100, 250, 500, -1], true)) {
            $previewLimit = 50;
        }

        $previewPage   = max(1, (int)($_GET['preview_page'] ?? 1));
        if ($previewLimit > 0) {
            $totalPages     = max(1, (int)ceil($totalItems / $previewLimit));
            if ($previewPage > $totalPages) {
                $previewPage = $totalPages;
            }
            $previewOffset  = ($previewPage - 1) * $previewLimit;
            $displayPayload = array_slice($jsonPayload, $previewOffset, $previewLimit, true);
        } else {
            $totalPages     = 1;
            $previewPage    = 1;
            $previewOffset  = 0;
            $displayPayload = $jsonPayload;
        }

        // Render Dataset View
        require APP_ROOT . '/views/detail_dataset.php';
    }
}
