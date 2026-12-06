<?php

namespace App\Controllers;

use App\Helpers\Response;
use App\Helpers\Security;
use App\Repositories\ResidentRepository;
use App\Services\ResidentService;
use Exception;

class ResidentController
{
    private ResidentRepository $residentRepo;
    private ResidentService $residentService;
    private array $excelConfig;

    public function __construct()
    {
        $this->residentRepo    = new ResidentRepository();
        $this->residentService = new ResidentService();
        $this->excelConfig     = require APP_ROOT . '/config/excel.php';
    }

    public function handleRequest(): void
    {
        // 1. AJAX Endpoint for KK count & Real-time Live Duplicate Check
        if (isset($_GET['ajax'])) {
            if ($_GET['ajax'] === 'get_jumlah_jiwa' && isset($_GET['no_kk'])) {
                $noKk = trim($_GET['no_kk']);
                if (!empty($noKk)) {
                    $stmtCountJiwa = $this->residentRepo->getPdo()->prepare("SELECT COUNT(*) FROM data_penduduk WHERE no_kk = :no_kk");
                    $stmtCountJiwa->execute([':no_kk' => $noKk]);
                    $count = (int)$stmtCountJiwa->fetchColumn();
                    Response::json(['jumlah_jiwa' => $count + 1]);
                } else {
                    Response::json(['jumlah_jiwa' => 1]);
                }
            } elseif ($_GET['ajax'] === 'check_duplicate_live') {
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

                Response::json($result);
            }
        }

        $dbFieldOrder = $this->excelConfig['db_field_order'];

        $errorMessage   = '';
        $successMessage = '';
        $warningMessage = '';
        $editData       = null;

        // 2. Handle POST Add Resident
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
            try {
                if (!Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                    throw new Exception("Sesi keamanan (CSRF Token) telah kedaluwarsa.");
                }

                $res = $this->residentService->processSaveResident($_POST, null);
                if ($res['status_type'] === 'warning') {
                    $warningMessage = $res['message'];
                } else {
                    $successMessage = $res['message'];
                }
            } catch (Exception $e) {
                $errorMessage = $e->getMessage();
            }
        }

        // 3. Handle GET Delete Single Resident
        if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
            try {
                $idDelete = (int)$_GET['id'];
                $this->residentService->deleteResident($idDelete);

                $queryParams = $_GET;
                unset($queryParams['action'], $queryParams['id']);
                $queryString = !empty($queryParams) ? '?' . http_build_query($queryParams) : '';
                header("Location: " . strtok($_SERVER["REQUEST_URI"], '?') . $queryString);
                exit;
            } catch (Exception $e) {
                $errorMessage = "Gagal menghapus data: " . $e->getMessage();
            }
        }

        // 4. Handle GET Delete All Residents
        if (isset($_GET['action']) && $_GET['action'] === 'delete_all' && isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
            try {
                $this->residentService->deleteAllResidents();
                header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
                exit;
            } catch (Exception $e) {
                $errorMessage = "Gagal menghapus semua data: " . $e->getMessage();
            }
        }

        // 5. Handle POST Update Resident
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
            try {
                if (!Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                    throw new Exception("Sesi keamanan (CSRF Token) telah kedaluwarsa.");
                }

                $idUpdate = (int)($_POST['id'] ?? 0);
                $res = $this->residentService->processSaveResident($_POST, $idUpdate);
                if ($res['status_type'] === 'warning') {
                    $warningMessage = $res['message'];
                } else {
                    $successMessage = $res['message'];
                }
            } catch (Exception $e) {
                $errorMessage = $e->getMessage();
            }
        }

        // 6. Handle GET Edit Data Fetch
        if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
            $idEdit = (int)$_GET['id'];
            $editData = $this->residentRepo->findById($idEdit);
        }

        // 7. Get Filter Options & Next Auto Sequence
        $nextNoUrut       = $this->residentRepo->getNextNoUrut();
        $listJenisKelamin = $this->residentRepo->getDistinctValues('jenis_kelamin');
        $listDusun        = $this->residentRepo->getDistinctValues('dusun');
        $listDesa         = $this->residentRepo->getDistinctValues('desa');
        $listPekerjaan    = $this->residentRepo->getDistinctValues('pekerjaan');

        // 8. Dynamic Pagination & Filters Setup
        $allowedLimits = [10, 25, 50, 100, 500, 10000];
        $limitParam = $_GET['limit'] ?? '10';
        
        if ($limitParam === 'all' || $limitParam === '-1') {
            $limit = 10000;
        } else {
            $limit = (int)$limitParam;
            if (!in_array($limit, [10, 25, 50, 100, 500, 10000], true)) {
                $limit = 10;
            }
        }

        $page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $offset = ($page - 1) * $limit;

        $filters = [
            'search'          => trim($_GET['q'] ?? ''),
            'jenis_kelamin'   => trim($_GET['filter_jenis_kelamin'] ?? ''),
            'dusun'           => trim($_GET['filter_dusun'] ?? ''),
            'desa'            => trim($_GET['filter_desa'] ?? ''),
            'pekerjaan'       => trim($_GET['filter_pekerjaan'] ?? ''),
            'only_duplicates' => trim($_GET['filter_duplicate'] ?? ''),
        ];

        // 9. Query Filtered Data & Stats
        $overallStats = $this->residentRepo->getOverallStats();
        $paginated    = $this->residentRepo->getFilteredPaginated($filters, $limit, $offset);

        $dataPenduduk = $paginated['data'];
        $totalRows    = $paginated['total_rows'];
        $totalPages   = max(1, (int)ceil($totalRows / max(1, $limit)));

        if ($page > $totalPages && $totalPages > 0) {
            $page = $totalPages;
        }

        $startRow = $totalRows > 0 ? $offset + 1 : 0;
        $endRow   = min($totalRows, $offset + count($dataPenduduk));

        // 10. Fetch Duplicate Maps for Row/Cell Highlighting (NIK Red, KK Green, Nama Yellow)
        $duplicateMaps       = $this->residentRepo->getDuplicateMaps();
        $defaultHighlight   = $this->excelConfig['highlight_duplicates'] ?? true;
        $highlightDuplicates = isset($_GET['highlight_duplicates']) ? ($_GET['highlight_duplicates'] === '1' || $_GET['highlight_duplicates'] === 'true') : $defaultHighlight;

        // Render Resident View
        require APP_ROOT . '/views/list.php';
    }
}
