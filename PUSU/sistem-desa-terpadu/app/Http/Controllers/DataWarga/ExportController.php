<?php

namespace App\Http\Controllers\DataWarga;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DataWarga\Concerns\BuildsResidentListData;
use App\Services\ExcelExportService;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    use BuildsResidentListData;

    public function __construct(private ExcelExportService $exportService)
    {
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
