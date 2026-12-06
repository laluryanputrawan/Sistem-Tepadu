<?php

namespace App\Http\Controllers\DataWarga\Concerns;

use App\Repositories\ResidentRepository;
use Illuminate\Http\Request;

trait BuildsResidentListData
{
    /**
     * Ekstrak filter data penduduk dan opsi highlight duplikat dari query request.
     */
    protected function extractResidentFilters(Request $request): array
    {
        return [
            'search'          => trim((string) $request->query('q', $request->query('search', $request->query('search_nik', '')))),
            'jenis_kelamin'   => trim((string) $request->query('filter_jenis_kelamin', $request->query('jenis_kelamin', ''))),
            'dusun'           => trim((string) $request->query('filter_dusun', $request->query('dusun', ''))),
            'desa'            => trim((string) $request->query('filter_desa', $request->query('desa', ''))),
            'pekerjaan'       => trim((string) $request->query('filter_pekerjaan', $request->query('pekerjaan', ''))),
            'status_warga'    => trim((string) $request->query('filter_status_warga', '')),
            'only_duplicates' => $request->query('filter_duplicate') === '1',
        ];
    }

    /**
     * Bangun seluruh data tabel, statistik, filter dropdown, dan paginasi untuk halaman Data Penduduk.
     */
    protected function buildResidentListViewData(Request $request, ResidentRepository $residentRepo): array
    {
        $filters = $this->extractResidentFilters($request);

        $highlightDuplicates = $request->has('highlight_duplicates')
            ? $request->query('highlight_duplicates') === '1'
            : true;

        $rawLimit = $request->query('limit', 10);
        if ($rawLimit === 'all' || $rawLimit === '-1') {
            $limit = 10000;
        } else {
            $limit = (int) $rawLimit;
            if (!in_array($limit, [10, 25, 50, 100, 500, 10000], true)) {
                $limit = 10;
            }
        }

        $page = max(1, (int) $request->query('page', 1));
        $offset = ($page - 1) * $limit;

        $paginated = $residentRepo->getFilteredPaginated($filters, $limit, $offset);
        $dataPenduduk = $paginated['data'];
        $totalRows = $paginated['total_rows'];
        $totalPages = $paginated['total_pages'];

        $startRow = $totalRows > 0 ? $offset + 1 : 0;
        $endRow = min($offset + $limit, $totalRows);

        return [
            'dataPenduduk'        => $dataPenduduk,
            'totalRows'           => $totalRows,
            'totalPages'          => $totalPages,
            'page'                => $page,
            'limit'               => $limit,
            'offset'              => $offset,
            'startRow'            => $startRow,
            'endRow'              => $endRow,
            'filters'             => $filters,
            'highlightDuplicates' => $highlightDuplicates,
            'listJenisKelamin'    => $residentRepo->getDistinctValues('jenis_kelamin'),
            'listDusun'           => $residentRepo->getDistinctValues('dusun'),
            'listDesa'            => $residentRepo->getDistinctValues('desa'),
            'listPekerjaan'       => $residentRepo->getDistinctValues('pekerjaan'),
            'listStatusWarga'     => ['Aktif', 'Pindah', 'Meninggal'],
            'overallStats'        => $residentRepo->getOverallStats(),
            'nextNoUrut'          => $residentRepo->getNextNoUrut(),
            'dbFieldOrder'        => config('excel.db_field_order'),
            'duplicateMaps'       => $residentRepo->getDuplicateMaps(),
        ];
    }
}
