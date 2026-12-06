<?php

namespace App\Http\Controllers\KepalaDesa;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DataWarga\Concerns\BuildsResidentListData;
use App\Repositories\ResidentRepository;
use App\Services\ExcelExportService;
use Illuminate\Http\Request;

class PendudukController extends Controller
{
    use BuildsResidentListData;

    public function __construct(
        private ResidentRepository $residentRepo,
        private ExcelExportService $exportService,
    ) {
    }

    public function index(Request $request)
    {
        $viewData = $this->buildResidentListViewData($request, $this->residentRepo);
        $viewData['editData'] = null;
        $viewData['wargaRoutePrefix'] = 'kades.warga';
        $viewData['isReadOnly'] = true;

        return view('data-warga.list', $viewData);
    }

    public function export(Request $request)
    {
        $filters = $this->extractResidentFilters($request);
        $filters['highlight_duplicates'] = $request->has('highlight_duplicates')
            ? ($request->query('highlight_duplicates') === '1')
            : null;

        return $this->exportService->exportToExcelResponse($filters);
    }
}
