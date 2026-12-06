<?php

namespace App\Services;

use App\Helpers\Format;
use App\Helpers\Sanitizer;
use App\Repositories\ResidentRepository;
use Exception;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

class ChunkReadFilter implements IReadFilter
{
    private int $startRow = 0;
    private int $endRow = 0;

    public function setRows(int $startRow, int $chunkSize): void
    {
        $this->startRow = $startRow;
        $this->endRow   = $startRow + $chunkSize - 1;
    }

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        // Read header rows + the chunk row range
        if ($row < $this->startRow && $row > 10) {
            return false;
        }
        if ($row >= $this->startRow && $row <= $this->endRow) {
            return true;
        }
        return true;
    }
}

class ExcelReaderService
{
    private ResidentRepository $residentRepo;
    private array $excelConfig;

    public function __construct()
    {
        $this->residentRepo = new ResidentRepository();
        $this->excelConfig  = require APP_ROOT . '/config/excel.php';
    }

    /**
     * Read Excel File into array with merged cell filling & formatting
     */
    public function readExcelFile(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("File Excel tidak ditemukan: " . basename($filePath));
        }

        $spreadsheet = IOFactory::load($filePath);
        $sheet       = $spreadsheet->getActiveSheet();
        $rows        = $sheet->toArray(null, true, true, false);

        if (empty($rows)) {
            return [];
        }

        // Fill Merged Cells values to child cells to prevent missing values
        $mergeRanges = $sheet->getMergeCells();
        foreach ($mergeRanges as $range) {
            if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $range, $matches)) {
                $startCol = $this->columnLetterToIndex($matches[1]);
                $startRow = (int)$matches[2] - 1; // 0-indexed for array
                $endCol   = $this->columnLetterToIndex($matches[3]);
                $endRow   = (int)$matches[4] - 1;

                $parentValue = $rows[$startRow][$startCol] ?? null;

                if ($parentValue !== null && $parentValue !== '') {
                    for ($r = $startRow; $r <= $endRow; $r++) {
                        for ($c = $startCol; $c <= $endCol; $c++) {
                            if (!isset($rows[$r][$c]) || trim((string)$rows[$r][$c]) === '') {
                                $rows[$r][$c] = $parentValue;
                            }
                        }
                    }
                }
            }
        }

        return $rows;
    }

    /**
     * Helper to convert Column Letter (A, B, Z, AA) to 0-based Index
     */
    private function columnLetterToIndex(string $column): int
    {
        $column = strtoupper($column);
        $length = strlen($column);
        $index = 0;
        for ($i = 0; $i < $length; $i++) {
            $index = $index * 26 + (ord($column[$i]) - 64);
        }
        return $index - 1;
    }

    /**
     * Auto-detect header row index, column mapping, and extract detected headers from raw Excel rows
     */
    public function autoDetectHeaderAndColumns(array $rows): array
    {
        $defaultConfig   = $this->excelConfig;
        $defaultColumns  = $defaultConfig['default_columns'];
        $defaultStartRow = (int)($defaultConfig['default_start_row'] ?? 8);

        if (empty($rows)) {
            return [
                'column_index'     => $defaultColumns,
                'data_start_row'   => $defaultStartRow,
                'detected_headers' => [],
                'header_row_index' => null
            ];
        }

        $headerRowIndex = null;
        $detectedHeaders = [];

        $fieldKeywords = [
            'no_urut'               => ['no urut', 'no. urut', 'no_urut', 'nomor urut', 'urut', 'no.'],
            'no_kk'                 => ['no kk', 'no. kk', 'no_kk', 'nomor kk', 'kartu keluarga', 'nomer kk', 'no.kk'],
            'jumlah_jiwa'           => ['jumlah jiwa', 'jml jiwa', 'jumlah_jiwa', 'jml_jiwa', 'jiwa', 'jml. jiwa'],
            'nama'                  => ['nama lengkap', 'nama penduduk', 'nama warga', 'nama_lengkap', 'nama'],
            'tempat_lahir'          => ['tempat lahir', 'tempat_lahir', 'tempatlahir', 'tmp lahir', 'tmp_lahir', 'tmpt lahir'],
            'no_nik'                => ['no nik', 'no. nik', 'no_nik', 'nomor nik', 'nik', 'ktp', 'no.nik'],
            'umur'                  => ['umur', 'usia'],
            'tgl_lahir'             => ['tanggal lahir', 'tgl lahir', 'tgl. lahir', 'tgl_lahir', 'tanggallahir', 'tangal lahir', 'ttl'],
            'agama'                 => ['agama_id', 'agama', 'religius', 'religion'],
            'pendidikan'            => ['pendidikan_kk_id', 'pendidikan', 'pendidikan terakhir', 'pendidikan_terakhir', 'stts pendidikan'],
            'golongan_darah'        => ['golongan_darah_id', 'golongan darah', 'gol darah', 'gol. darah', 'goldar', 'golongan_darah'],
            'status_perkawinan'     => ['status_kawin', 'status perkawinan', 'status nikah', 'status kawin', 'status_perkawinan', 'stts kawin', 'stts nikah'],
            'tanggal_perkawinan'    => ['tanggalperkawinan', 'tanggal perkawinan', 'tgl perkawinan', 'tanggal nikah', 'tgl nikah', 'tgl_perkawinan', 'tgl_nikah'],
            'kewarganegaraan'       => ['warganegara_id', 'warganegara', 'kewarganegaraan', 'kewarganegaraan/kwn', 'kwn', 'citizenship'],
            'no_paspor'             => ['dokumen_pasport', 'dokumen_paspor', 'no paspor', 'no. paspor', 'nomor paspor', 'no_paspor', 'paspor', 'passport'],
            'no_kitap'              => ['dokumen_kitas', 'dokumen_kitap', 'no kitap', 'no. kitap', 'nomor kitap', 'no_kitap', 'kitap', 'kitas', 'no kitap/kitas', 'no. kitap/kitas', 'no_kitas'],
            'ayah'                  => ['nama_ayah', 'nama ayah', 'nama ayah kandung', 'ayah'],
            'ibu'                   => ['nama_ibu', 'nama ibu', 'nama ibu kandung', 'ibu'],
            'status_dalam_keluarga' => ['kk_level', 'status dalam keluarga', 'status keluarga', 'status_dalam_keluarga', 'shdk', 'hubungan keluarga', 'status'],
            'jenis_kelamin'         => ['jenis kelamin', 'jenis_kelamin', 'kelamin', 'jk', 'sex'],
            'pekerjaan'             => ['pekerjaan_id', 'pekerjaan', 'profesi'],
            'dusun'                 => ['dusun', 'alamat dusun', 'lingkungan', 'rt/rw', 'rt'],
            'desa'                  => ['desa', 'kelurahan', 'desa/kelurahan'],
            'kecamatan'             => ['kecamatan', 'kec']
        ];

        // Search first 20 rows to find header row
        for ($r = 0; $r < min(20, count($rows)); $r++) {
            $row = $rows[$r];
            if (!is_array($row)) {
                continue;
            }

            $matchedCount = 0;
            $hasNamaMatch = false;

            foreach ($row as $colIdx => $cellValue) {
                if ($cellValue === null) {
                    continue;
                }
                $cleanCell = strtolower(trim((string)$cellValue));
                if ($cleanCell === '' || is_numeric($cleanCell)) {
                    continue;
                }

                foreach ($fieldKeywords as $field => $keywords) {
                    foreach ($keywords as $kw) {
                        if ($cleanCell === $kw || (strlen($kw) > 3 && strpos($cleanCell, $kw) !== false)) {
                            $matchedCount++;
                            if ($field === 'nama') {
                                $hasNamaMatch = true;
                            }
                            break 2;
                        }
                    }
                }
            }

            if ($matchedCount >= 3 && $hasNamaMatch) {
                $headerRowIndex = $r;
                break;
            }
        }

        if ($headerRowIndex === null) {
            return [
                'column_index'     => $defaultColumns,
                'data_start_row'   => $defaultStartRow,
                'detected_headers' => [],
                'header_row_index' => null
            ];
        }

        // Extract headers text from header row
        $headerRow = $rows[$headerRowIndex] ?? [];
        foreach ($headerRow as $cIdx => $cVal) {
            if ($cVal !== null && trim((string)$cVal) !== '') {
                $detectedHeaders[$cIdx] = trim((string)$cVal);
            }
        }

        // Map fields accurately: Pass 1 (Exact match), Pass 2 (Substring match)
        $mappedIndex = [];
        $usedCols = [];

        // Pass 1: Exact matches
        foreach ($fieldKeywords as $field => $keywords) {
            foreach ($headerRow as $colIdx => $cellVal) {
                if (in_array($colIdx, $usedCols, true) || $cellVal === null) {
                    continue;
                }
                $clean = strtolower(trim((string)$cellVal));
                foreach ($keywords as $kw) {
                    if ($clean === $kw) {
                        $mappedIndex[$field] = $colIdx;
                        $usedCols[] = $colIdx;
                        break 2;
                    }
                }
            }
        }

        // Pass 2: Substring matches for unmapped fields
        foreach ($fieldKeywords as $field => $keywords) {
            if (isset($mappedIndex[$field])) {
                continue;
            }
            foreach ($headerRow as $colIdx => $cellVal) {
                if (in_array($colIdx, $usedCols, true) || $cellVal === null) {
                    continue;
                }
                $clean = strtolower(trim((string)$cellVal));
                // Avoid assigning NIK columns to non-NIK fields
                if (strpos($clean, 'nik') !== false && $field !== 'no_nik') {
                    continue;
                }
                foreach ($keywords as $kw) {
                    if (strlen($kw) > 3 && strpos($clean, $kw) !== false) {
                        $mappedIndex[$field] = $colIdx;
                        $usedCols[] = $colIdx;
                        break 2;
                    }
                }
            }
        }

        $finalColumns = array_merge($defaultColumns, $mappedIndex);

        // Determine 1-based Excel row number where data starts
        // (Header is at index $headerRowIndex, so next row is index $headerRowIndex + 1 -> Excel row $headerRowIndex + 2)
        $dataStartRow = $headerRowIndex + 2;
        $nextRowIdx = $headerRowIndex + 1;
        if (isset($rows[$nextRowIdx])) {
            $nextRowValues = array_values(array_filter(array_map('trim', array_map('strval', $rows[$nextRowIdx]))));
            $isNumberRow = true;
            if (!empty($nextRowValues)) {
                foreach ($nextRowValues as $val) {
                    if (!is_numeric($val) || (int)$val > 50) {
                        $isNumberRow = false;
                        break;
                    }
                }
                if ($isNumberRow) {
                    $dataStartRow++; // Skip numbers indicator row e.g. 1, 2, 3...
                }
            }
        }

        return [
            'column_index'     => $finalColumns,
            'data_start_row'   => $dataStartRow,
            'detected_headers' => $detectedHeaders,
            'header_row_index' => $headerRowIndex
        ];
    }

    /**
     * Build Normalized JSON Payload from Raw Excel Rows
     */
    public function buildJsonPayload(array $rows, array $columnIndex = [], int $dataStartRow = 0): array
    {
        if (empty($rows)) {
            return [];
        }

        // Auto detect header and column mapping if not provided or empty
        $auto = $this->autoDetectHeaderAndColumns($rows);
        if ($dataStartRow <= 0) {
            $dataStartRow = $auto['data_start_row'];
        }
        if (empty($columnIndex)) {
            $columnIndex = $auto['column_index'];
        }

        $payload = [];
        $dbFieldOrder = $this->excelConfig['db_field_order'];

        // Forward fill tracking for family members under the same family head
        $lastNoKk      = null;
        $lastDusun     = null;
        $lastDesa      = null;
        $lastKecamatan = null;

        // Convert 1-based Excel Row Number to 0-based array start index
        $startIndex = max(0, $dataStartRow - 1);

        for ($i = $startIndex; $i < count($rows); $i++) {
            $row = $rows[$i];

            // Check if row is entirely empty
            $isEmpty = true;
            foreach ($row as $cell) {
                if ($cell !== null && trim((string)$cell) !== '') {
                    $isEmpty = false;
                    break;
                }
            }
            if ($isEmpty) {
                continue;
            }

            $record = [];
            $hasNama = false;

            foreach ($dbFieldOrder as $dbColumn) {
                $col = $columnIndex[$dbColumn] ?? null;
                $rawValue = ($col !== null && array_key_exists($col, $row)) ? $row[$col] : null;

                switch ($dbColumn) {
                    case 'no_nik':
                    case 'no_kk':
                        $record[$dbColumn] = Sanitizer::nikKk($rawValue);
                        break;
                    case 'no_urut':
                    case 'jumlah_jiwa':
                        $record[$dbColumn] = Sanitizer::int($rawValue, 0, 999999999);
                        break;
                    case 'umur':
                        $record[$dbColumn] = Sanitizer::int($rawValue, 0, 150);
                        break;
                    case 'tgl_lahir':
                    case 'tanggal_perkawinan':
                        $record[$dbColumn] = Format::dateValue($rawValue);
                        break;
                    case 'jenis_kelamin':
                        $record[$dbColumn] = Sanitizer::gender($rawValue);
                        break;
                    case 'nama':
                        $record[$dbColumn] = Sanitizer::string($rawValue);
                        if (!empty($record[$dbColumn])) {
                            $hasNama = true;
                        }
                        break;
                    default:
                        $record[$dbColumn] = Sanitizer::string($rawValue);
                        break;
                }
            }

            if ($hasNama) {
                $cleanNama = strtolower(trim((string)$record['nama']));
                // Skip header label or column index number rows
                if (in_array($cleanNama, ['nama', 'nama lengkap', 'nama warga', 'nama penduduk'], true) || is_numeric($cleanNama)) {
                    continue;
                }
                if (!empty($record['no_nik']) && in_array(strtolower($record['no_nik']), ['no nik', 'nik', 'no. nik'], true)) {
                    continue;
                }

                // Forward fill No KK for family members sharing the same family head
                if (!empty($record['no_kk'])) {
                    $lastNoKk = $record['no_kk'];
                } elseif (!empty($lastNoKk)) {
                    $record['no_kk'] = $lastNoKk;
                }

                // Forward fill Dusun if missing
                if (!empty($record['dusun'])) {
                    $lastDusun = $record['dusun'];
                } elseif (!empty($lastDusun)) {
                    $record['dusun'] = $lastDusun;
                }

                // Forward fill Desa if missing
                if (!empty($record['desa'])) {
                    $lastDesa = $record['desa'];
                } elseif (!empty($lastDesa)) {
                    $record['desa'] = $lastDesa;
                }

                // Forward fill Kecamatan if missing
                if (!empty($record['kecamatan'])) {
                    $lastKecamatan = $record['kecamatan'];
                } elseif (!empty($lastKecamatan)) {
                    $record['kecamatan'] = $lastKecamatan;
                }

                $payload[] = $record;
            }
        }

        return $payload;
    }

    /**
     * Analyze JSON Payload against DB records for Status Badges & Insights
     */
    public function analyzePayloadAgainstDb(array $jsonPayload): array
    {
        $nikList = array_filter(array_column($jsonPayload, 'no_nik'));
        $dbNikMap = $this->residentRepo->getDbNikMap($nikList);

        $analyzedPayload = [];
        $summary = [
            'baru'              => 0,
            'perubahan'         => 0,
            'identik'           => 0,
            'tanpa_nik'         => 0,
            'akan_dibuat_baru'  => 0,
            'akan_diperbarui'   => 0
        ];

        foreach ($jsonPayload as $row) {
            $nik  = $row['no_nik'] ?? null;
            $nama = $row['nama'] ?? '';
            $tgl  = $row['tgl_lahir'] ?? null;

            if ($nik && isset($dbNikMap[$nik])) {
                $dbRow = $dbNikMap[$nik];
                $diffs = [];

                if (($row['nama'] ?? '') !== ($dbRow['nama'] ?? '')) {
                    $diffs[] = "Nama beda";
                }
                if (($row['no_kk'] ?? '') !== ($dbRow['no_kk'] ?? '')) {
                    $diffs[] = "No KK beda";
                }

                if (!empty($diffs)) {
                    $status = [
                        'label'   => 'Ada Perubahan',
                        'color'   => 'bg-amber-100 text-amber-800 border-amber-200',
                        'details' => $diffs
                    ];
                    $summary['perubahan']++;
                } else {
                    $status = [
                        'label'   => 'Sudah Ada',
                        'color'   => 'bg-blue-100 text-blue-800 border-blue-200',
                        'details' => []
                    ];
                    $summary['identik']++;
                }
                $summary['akan_diperbarui']++;
            } elseif (empty($nik)) {
                $summary['tanpa_nik']++;

                $fallbackMatch = $tgl ? $this->residentRepo->findByNamaAndTgl($nama, $tgl) : null;

                if ($fallbackMatch) {
                    $status = [
                        'label'   => 'Update (Tanpa NIK)',
                        'color'   => 'bg-purple-100 text-purple-800 border-purple-200',
                        'details' => ['Cocok via Nama & Tgl Lahir']
                    ];
                    $summary['akan_diperbarui']++;
                } else {
                    $status = [
                        'label'   => 'Baru (Tanpa NIK)',
                        'color'   => 'bg-orange-100 text-orange-800 border-orange-200',
                        'details' => ['NIK Kosong - Data Baru']
                    ];
                    $summary['akan_dibuat_baru']++;
                }
            } else {
                $status = [
                    'label'   => 'Belum Ada',
                    'color'   => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                    'details' => []
                ];
                $summary['baru']++;
                $summary['akan_dibuat_baru']++;
            }

            $row['_status'] = $status;
            $analyzedPayload[] = $row;
        }

        return ['payload' => $analyzedPayload, 'summary' => $summary];
    }
}
