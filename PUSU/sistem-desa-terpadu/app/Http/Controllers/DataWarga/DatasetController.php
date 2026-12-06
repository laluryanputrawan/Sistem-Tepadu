<?php

namespace App\Http\Controllers\DataWarga;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DataWarga\Concerns\ResolvesWargaRoleContext;
use App\Repositories\DatasetRepository;
use App\Repositories\ResidentRepository;
use App\Services\ExcelReaderService;
use App\Services\ResidentService;
use Exception;
use Illuminate\Http\Request;

class DatasetController extends Controller
{
    use ResolvesWargaRoleContext;
    public function __construct(
        private DatasetRepository $datasetRepo,
        private ResidentRepository $residentRepo,
        private ExcelReaderService $excelReader,
        private ResidentService $residentService,
    ) {
    }

    public function show(Request $request)
    {
        $this->abortIfWargaReadOnly();
        $nama_file = basename((string) $request->query('id', $request->query('file', '')));
        $file_path = $nama_file !== '' ? $this->datasetRepo->getFilePath($nama_file) : '';

        $rawRows = [];
        $jsonPayload = [];
        $analysisSummary = null;
        $autoDetected = [];
        $detectedHeaders = [];
        $columnIndex = [];
        $dataStartRow = (int) config('excel.default_start_row', 8);
        $isCustomMapping = false;

        $dbFieldOrder = config('excel.db_field_order');

        if ($nama_file !== '' && file_exists($file_path)) {
            $rawRows = $this->excelReader->readExcelFile($file_path);
            $autoDetected = $this->excelReader->autoDetectHeaderAndColumns($rawRows);
            $detectedHeaders = $autoDetected['detected_headers'] ?? [];

            $sessionConfigs = session('dataset_config', []);
            if (!empty($sessionConfigs[$nama_file])) {
                $savedConfig = $sessionConfigs[$nama_file];
                $columnIndex = $savedConfig['column_index'];
                $dataStartRow = $savedConfig['data_start_row'];
                $isCustomMapping = true;
            } else {
                $columnIndex = $autoDetected['column_index'];
                $dataStartRow = $autoDetected['data_start_row'];
            }

            $jsonPayload = $this->excelReader->buildJsonPayload($rawRows, $columnIndex, $dataStartRow);
            if (!empty($jsonPayload)) {
                $analyzed = $this->excelReader->analyzePayloadAgainstDb($jsonPayload);
                $jsonPayload = $analyzed['payload'];
                $analysisSummary = $analyzed['summary'];
            }
        }

        $previewLimit = (int) $request->query('preview_limit', 50);
        if (!in_array($previewLimit, [25, 50, 100, 250, -1], true)) {
            $previewLimit = 50;
        }
        $previewPage = max(1, (int) $request->query('preview_page', 1));
        $totalItems = count($jsonPayload);

        if ($previewLimit === -1) {
            $displayPayload = $jsonPayload;
            $totalPages = 1;
            $previewOffset = 0;
        } else {
            $totalPages = max(1, (int) ceil($totalItems / $previewLimit));
            $previewPage = min($previewPage, $totalPages);
            $previewOffset = ($previewPage - 1) * $previewLimit;
            $displayPayload = array_slice($jsonPayload, $previewOffset, $previewLimit);
        }

        $overallStats = $this->residentRepo->getOverallStats();
        $totalRecordDb = $overallStats['total_record'];
        $totalKkDb = $overallStats['total_kk'];

        $wargaRoutePrefix = $this->wargaRoutePrefix();

        return view('data-warga.detail_dataset', compact(
            'nama_file',
            'jsonPayload',
            'displayPayload',
            'analysisSummary',
            'autoDetected',
            'detectedHeaders',
            'columnIndex',
            'dataStartRow',
            'isCustomMapping',
            'dbFieldOrder',
            'previewLimit',
            'previewPage',
            'totalItems',
            'totalPages',
            'previewOffset',
            'totalRecordDb',
            'totalKkDb',
            'wargaRoutePrefix'
        ));
    }

    public function action(Request $request)
    {
        $this->abortIfWargaReadOnly();
        $datasetRoute = $this->wargaRoutePrefix() . '.dataset';
        $nama_file = basename((string) $request->query('id', $request->query('file', $request->input('filename', ''))));
        $file_path = $nama_file !== '' ? $this->datasetRepo->getFilePath($nama_file) : '';
        $action = $request->input('action');
        $dbFieldOrder = config('excel.db_field_order');

        if ($action === 'save_config' && $nama_file !== '') {
            $dataStartRow = max(1, min(100, (int) $request->input('data_start_row', 8)));
            $customColumns = [];
            foreach ($dbFieldOrder as $field) {
                $colVal = $request->input('col_' . $field, -1);
                $customColumns[$field] = (int) $colVal;
            }
            $configs = session('dataset_config', []);
            $configs[$nama_file] = [
                'data_start_row' => $dataStartRow,
                'column_index'   => $customColumns,
            ];
            session(['dataset_config' => $configs]);

            return redirect()->route($datasetRoute, ['id' => $nama_file])
                ->with('dw_dataset_status', true)
                ->with('dw_dataset_message', "Konfigurasi baris awal (Baris {$dataStartRow}) dan pemetaan kolom kustom berhasil disimpan & diterapkan!");
        }

        if ($action === 'reset_config' && $nama_file !== '') {
            $configs = session('dataset_config', []);
            unset($configs[$nama_file]);
            session(['dataset_config' => $configs]);

            return redirect()->route($datasetRoute, ['id' => $nama_file])
                ->with('dw_dataset_status', true)
                ->with('dw_dataset_message', 'Konfigurasi berhasil di-reset ke Deteksi Otomatis!');
        }

        if ($action === 'upload_excel_json') {
            try {
                if ($nama_file === '' || !file_exists($file_path)) {
                    throw new Exception('File dataset tidak ditemukan di server.');
                }

                $rawRows = $this->excelReader->readExcelFile($file_path);
                $autoDetected = $this->excelReader->autoDetectHeaderAndColumns($rawRows);
                $configs = session('dataset_config', []);

                $columnIndex = !empty($configs[$nama_file])
                    ? $configs[$nama_file]['column_index']
                    : $autoDetected['column_index'];
                $dataStartRow = !empty($configs[$nama_file])
                    ? $configs[$nama_file]['data_start_row']
                    : $autoDetected['data_start_row'];

                $payloadToSync = $this->excelReader->buildJsonPayload($rawRows, $columnIndex, $dataStartRow);
                $count = $this->residentService->syncMassData($payloadToSync);

                return redirect()->route($datasetRoute, array_filter([
                    'id'            => $nama_file,
                    'preview_limit' => $request->query('preview_limit'),
                    'preview_page'  => $request->query('preview_page'),
                ]))->with('dw_dataset_status', true)
                    ->with('dw_dataset_message', "Sinkronisasi Massal Berhasil! Sebanyak {$count} baris data penduduk telah disinkronkan ke database.");
            } catch (Exception $e) {
                return redirect()->route($datasetRoute, ['id' => $nama_file])
                    ->with('dw_dataset_status', false)
                    ->with('dw_dataset_message', 'Sinkronisasi Massal Gagal: ' . $e->getMessage());
            }
        }

        if ($action === 'upload_single_row') {
            try {
                $row = json_decode((string) $request->input('single_row_json', ''), true);
                if (!is_array($row)) {
                    throw new Exception('Data baris JSON tidak valid.');
                }

                $this->residentService->syncSingleData($row);
                $nama = $row['nama'] ?? 'Warga';

                return redirect()->route($datasetRoute, array_filter([
                    'id'            => $nama_file,
                    'preview_limit' => $request->query('preview_limit'),
                    'preview_page'  => $request->query('preview_page'),
                ]))->with('dw_dataset_status', true)
                    ->with('dw_dataset_message', 'Berhasil sinkronisasi data baris tunggal atas nama: <strong>' . e($nama) . '</strong>.');
            } catch (Exception $e) {
                return redirect()->route($datasetRoute, ['id' => $nama_file])
                    ->with('dw_dataset_status', false)
                    ->with('dw_dataset_message', 'Sinkronisasi Baris Gagal: ' . $e->getMessage());
            }
        }

        return redirect()->route($datasetRoute, ['id' => $nama_file]);
    }
}
