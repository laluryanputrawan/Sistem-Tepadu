<?php

namespace App\Http\Controllers\DataWarga;

use App\Helpers\DataWargaFormat;
use App\Http\Controllers\Controller;
use App\Http\Controllers\DataWarga\Concerns\HandlesLiveDuplicateCheck;
use App\Http\Controllers\DataWarga\Concerns\ResolvesWargaRoleContext;
use App\Repositories\DatasetRepository;
use App\Repositories\ResidentRepository;
use App\Services\ResidentService;
use Exception;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use HandlesLiveDuplicateCheck;
    use ResolvesWargaRoleContext;

    public function __construct(
        private DatasetRepository $datasetRepo,
        private ResidentRepository $residentRepo,
        private ResidentService $residentService,
    ) {
    }

    public function index(Request $request)
    {
        if ($request->query('ajax') === 'check_duplicate_live') {
            return $this->handleLiveDuplicateCheck($request, $this->residentRepo);
        }

        $searchedNikQuery = trim((string) $request->query('search_nik', $request->query('q', '')));
        $searchResultsList = [];
        $searchedTotalCount = 0;

        if ($searchedNikQuery !== '') {
            $res = $this->residentRepo->getFilteredPaginated(['search' => $searchedNikQuery], 10, 0);
            $searchResultsList = $res['data'];
            $searchedTotalCount = $res['total_rows'];
        }

        $overallStats = $this->residentRepo->getOverallStats();
        $dusunStats = $this->residentRepo->getStatsByDusun();
        $pekerjaanStats = $this->residentRepo->getStatsByPekerjaan(30);
        $pendidikanStats = $this->residentRepo->getStatsByPendidikan();
        $perkawinanStats = $this->residentRepo->getStatsByStatusPerkawinan();
        $keluargaStats = $this->residentRepo->getStatsByStatusKeluarga();
        $ageGroupStats = $this->residentRepo->getStatsByAgeGroups();
        $nextNoUrut = $this->residentRepo->getNextNoUrut();

        $datasets = $this->datasetRepo->getDatasets();
        $datasetConfigs = session('dataset_config', []);
        foreach ($datasets as &$ds) {
            $ds['config_custom'] = !empty($datasetConfigs[$ds['filename']]);
        }
        unset($ds);

        $totalDatasets = count($datasets);
        $totalSizeKB = array_sum(array_column($datasets, 'size'));
        $formattedTotalSize = DataWargaFormat::fileSize((int) ($totalSizeKB * 1024));
        $latestUploadTime = !empty($datasets) ? $datasets[0]['mtime'] : null;

        $wargaRoutePrefix = $this->wargaRoutePrefix();
        $isReadOnly = $this->isWargaReadOnly();

        return view('data-warga.dashboard', compact(
            'searchedNikQuery',
            'searchResultsList',
            'searchedTotalCount',
            'overallStats',
            'dusunStats',
            'pekerjaanStats',
            'pendidikanStats',
            'perkawinanStats',
            'keluargaStats',
            'ageGroupStats',
            'nextNoUrut',
            'datasets',
            'totalDatasets',
            'formattedTotalSize',
            'latestUploadTime',
            'wargaRoutePrefix',
            'isReadOnly'
        ));
    }

    public function action(Request $request)
    {
        $this->abortIfWargaReadOnly();
        $dashboardRoute = $this->wargaRoutePrefix() . '.dashboard';
        $action = $request->input('action');

        try {
            if ($action === 'delete') {
                $filename = (string) $request->input('filename', '');
                if ($this->datasetRepo->deleteDataset($filename)) {
                    return redirect()->route($dashboardRoute)->with([
                        'dw_message'     => "File dataset <strong>" . e($filename) . '</strong> berhasil dihapus.',
                        'dw_status'      => true,
                        'dw_status_type' => 'success',
                    ]);
                }
            } elseif ($action === 'delete_resident') {
                $id = (int) $request->input('id', 0);
                if ($id > 0 && $this->residentService->deleteResident($id)) {
                    return redirect()->route($dashboardRoute)->with([
                        'dw_message'     => 'Data penduduk berhasil dihapus dari database.',
                        'dw_status'      => true,
                        'dw_status_type' => 'success',
                    ]);
                }
            } elseif ($action === 'add_resident') {
                $res = $this->residentService->processSaveResident($request->all());

                return redirect()->route($dashboardRoute)->with([
                    'dw_message'     => $res['message'],
                    'dw_status'      => true,
                    'dw_status_type' => $res['status_type'],
                ]);
            }
        } catch (Exception $e) {
            return redirect()->route($dashboardRoute)->with([
                'dw_message'     => $e->getMessage(),
                'dw_status'      => false,
                'dw_status_type' => 'danger',
            ]);
        }

        return redirect()->route($dashboardRoute);
    }
}
