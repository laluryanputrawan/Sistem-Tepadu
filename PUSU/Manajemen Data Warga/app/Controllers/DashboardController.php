<?php

namespace App\Controllers;

use App\Helpers\Security;
use App\Repositories\DatasetRepository;
use App\Repositories\ResidentRepository;
use App\Services\ResidentService;
use App\Validators\ResidentValidator;
use Exception;

class DashboardController
{
    private DatasetRepository $datasetRepo;
    private ResidentRepository $residentRepo;
    private ResidentService $residentService;
    private array $excelConfig;

    public function __construct()
    {
        $this->datasetRepo     = new DatasetRepository();
        $this->residentRepo    = new ResidentRepository();
        $this->residentService = new ResidentService();
        $this->excelConfig     = require APP_ROOT . '/config/excel.php';
    }

    public function handleRequest(): void
    {
        $message          = '';
        $status           = null;
        $statusType       = null;
        $searchNikResult  = null;
        $searchedNikQuery = trim($_GET['search_nik'] ?? $_GET['q'] ?? '');

        // 0. AJAX Endpoint for Real-time Live Duplicate Checking while typing
        if (isset($_GET['ajax']) && $_GET['ajax'] === 'check_duplicate_live') {
            $nik       = trim($_GET['no_nik'] ?? '');
            $noKk      = trim($_GET['no_kk'] ?? '');
            $nama      = trim($_GET['nama'] ?? '');
            $excludeId = !empty($_GET['id']) ? (int)$_GET['id'] : null;

            $result = [
                'nik'  => ['exists' => false, 'color' => 'none', 'message' => ''],
                'kk'   => ['exists' => false, 'color' => 'none', 'message' => ''],
                'nama' => ['exists' => false, 'color' => 'none', 'message' => '']
            ];

            // 1. Live NIK check (RED if duplicate)
            if (!empty($nik)) {
                $existingNik = $this->residentRepo->findByNik($nik);
                if ($existingNik && ($excludeId === null || (int)$existingNik['id'] !== $excludeId)) {
                    $result['nik'] = [
                        'exists'  => true,
                        'color'   => 'red',
                        'message' => "❌ <strong>NIK GANDA (TIDAK BISA DITAMBAH):</strong> NIK <code>{$nik}</code> sudah terdaftar a.n. <strong>" . htmlspecialchars($existingNik['nama']) . "</strong> (Dusun " . htmlspecialchars($existingNik['dusun']) . "). Data NIK ganda diblokir!"
                    ];
                }
            }

            // 2. Live No KK check (GREEN if family members exist)
            if (!empty($noKk)) {
                $kkMembers = $this->residentRepo->getKkMembers($noKk, $excludeId);
                if (!empty($kkMembers)) {
                    $memberNames = array_map(fn($m) => htmlspecialchars($m['nama']) . " (" . htmlspecialchars($m['status_dalam_keluarga']) . ")", array_slice($kkMembers, 0, 4));
                    $countOther = count($kkMembers);
                    $result['kk'] = [
                        'exists'  => true,
                        'color'   => 'green',
                        'message' => "📌 <strong>Informasi No. KK:</strong> No. KK <code>{$noKk}</code> terhubung dengan {$countOther} anggota keluarga lain di database (" . implode(', ', $memberNames) . ")."
                    ];
                }
            }

            // 3. Live Nama check (YELLOW if same name exists)
            if (!empty($nama)) {
                $sameNameResidents = $this->residentRepo->getSameNameResidents($nama, $excludeId);
                if (!empty($sameNameResidents)) {
                    $countSame = count($sameNameResidents);
                    $firstMatch = $sameNameResidents[0];
                    $nikInfo = !empty($firstMatch['no_nik']) ? "NIK " . htmlspecialchars($firstMatch['no_nik']) : "Tanpa NIK";
                    $dusunInfo = !empty($firstMatch['dusun']) ? "Dusun " . htmlspecialchars($firstMatch['dusun']) : "-";
                    $result['nama'] = [
                        'exists'  => true,
                        'color'   => 'yellow',
                        'message' => "⚠️ <strong>Peringatan Nama Sama:</strong> Ada {$countSame} warga bernama '<strong>" . htmlspecialchars($nama) . "</strong>' di database ({$nikInfo}, {$dusunInfo})."
                    ];
                }
            }

            \App\Helpers\Response::json($result);
        }

        // 1. Handle POST Actions
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
            $action = $_POST['action'];

            if ($action === 'delete') {
                try {
                    if (!Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                        throw new Exception("Sesi keamanan (CSRF Token) telah kedaluwarsa.");
                    }

                    $filename = $_POST['filename'] ?? '';
                    if ($this->datasetRepo->deleteDataset($filename)) {
                        $message = "Dataset <strong>" . htmlspecialchars(basename($filename)) . "</strong> berhasil dihapus.";
                        $status  = true;
                        $statusType = 'success';
                    }
                } catch (Exception $e) {
                    $message = $e->getMessage();
                    $status  = false;
                    $statusType = 'danger';
                }
            } elseif ($action === 'delete_resident') {
                try {
                    if (!Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                        throw new Exception("Sesi keamanan (CSRF Token) telah kedaluwarsa.");
                    }

                    $idDelete = (int)($_POST['id'] ?? 0);
                    if ($idDelete > 0) {
                        $this->residentService->deleteResident($idDelete);
                        $message = "Data warga berhasil dihapus dari database.";
                        $status  = true;
                        $statusType = 'success';
                    }
                } catch (Exception $e) {
                    $message = $e->getMessage();
                    $status  = false;
                    $statusType = 'danger';
                }
            } elseif ($action === 'add_resident') {
                try {
                    if (!Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                        throw new Exception("Sesi keamanan (CSRF Token) telah kedaluwarsa.");
                    }

                    $res = $this->residentService->processSaveResident($_POST);
                    $message    = $res['message'];
                    $statusType = $res['status_type']; // 'success' (green), 'warning' (yellow)
                    $status     = true;
                } catch (Exception $e) {
                    $message    = $e->getMessage();
                    $statusType = 'danger'; // Red / Merah
                    $status     = false;
                }
            }
        }

        // 2. Handle Search Query if present (Quick Lookup)
        $searchResultsList  = [];
        $searchedTotalCount = 0;
        if (!empty($searchedNikQuery)) {
            $searchResults = $this->residentRepo->getFilteredPaginated(['search' => $searchedNikQuery], 10, 0);
            $searchResultsList  = $searchResults['data'] ?? [];
            $searchedTotalCount = $searchResults['total_rows'] ?? count($searchResultsList);
            $searchNikResult    = !empty($searchResultsList) ? $searchResultsList[0] : null;
        }

        // 3. Query All Database Aggregated Statistics & Metrics
        $overallStats     = $this->residentRepo->getOverallStats();
        $dusunStats       = $this->residentRepo->getStatsByDusun();
        $pekerjaanStats   = $this->residentRepo->getStatsByPekerjaan(30);
        $pendidikanStats  = $this->residentRepo->getStatsByPendidikan();
        $perkawinanStats  = $this->residentRepo->getStatsByStatusPerkawinan();
        $keluargaStats    = $this->residentRepo->getStatsByStatusKeluarga();
        $ageGroupStats    = $this->residentRepo->getStatsByAgeGroups();
        $duplicateMaps    = $this->residentRepo->getDuplicateMaps();
        $nextNoUrut       = $this->residentRepo->getNextNoUrut();

        // 4. Read dataset files list & calculate metrics
        $datasets = $this->datasetRepo->getDatasets();
        $totalDatasets = count($datasets);
        $totalSizeKB = array_sum(array_column($datasets, 'size'));
        $latestUploadTime = !empty($datasets) ? max(array_column($datasets, 'mtime')) : null;

        $formattedTotalSize = $totalSizeKB > 1024 
            ? round($totalSizeKB / 1024, 2) . ' MB' 
            : round($totalSizeKB, 1) . ' KB';

        // Render Dashboard View
        require APP_ROOT . '/views/dashboard.php';
    }
}
