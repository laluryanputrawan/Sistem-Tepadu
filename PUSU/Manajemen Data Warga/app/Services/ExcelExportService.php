<?php

namespace App\Services;

use App\Repositories\ResidentRepository;
use Exception;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelExportService
{
    private ResidentRepository $residentRepo;
    private array $excelConfig;

    public function __construct()
    {
        $this->residentRepo = new ResidentRepository();
        $this->excelConfig  = require APP_ROOT . '/config/excel.php';
    }

    /**
     * Export resident records matching search parameter or filters to Excel file stream
     */
    public function exportToExcel(array $filters = []): void
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $rows = $this->residentRepo->getAllForExport($filters);
        $headers = $this->excelConfig['excel_headers'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Penduduk');
        $sheet->setShowGridlines(true);

        // 1. Write Header (Row 1)
        $colIndex = 1;
        foreach ($headers as $field => $label) {
            $cellCoordinate = Coordinate::stringFromColumnIndex($colIndex) . '1';
            $sheet->setCellValue($cellCoordinate, $label);
            $colIndex++;
        }

        // Header Styling (Dark Header Theme)
        $lastColumnLetter = Coordinate::stringFromColumnIndex(count($headers));
        $headerRange = 'A1:' . $lastColumnLetter . '1';

        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 11,
                'name'  => 'Calibri'
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E293B'] // Slate-800 Dark Header
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Determine if duplicate highlighting is enabled
        $defaultHighlight   = $this->excelConfig['highlight_duplicates'] ?? true;
        $shouldHighlight    = isset($filters['highlight_duplicates']) && $filters['highlight_duplicates'] !== null
            ? (bool)$filters['highlight_duplicates']
            : $defaultHighlight;

        $duplicateMaps = [];
        if ($shouldHighlight) {
            $duplicateMaps = $this->residentRepo->getDuplicateMaps();
        }

        // 2. Write Data Rows
        $rowNumber = 2;
        foreach ($rows as $row) {
            $colIndex = 1;
            foreach ($headers as $field => $label) {
                $cellCoordinate = Coordinate::stringFromColumnIndex($colIndex) . $rowNumber;
                $value = $row[$field] ?? '';

                if (in_array($field, ['no_nik', 'no_kk', 'no_paspor', 'no_kitap'], true)) {
                    // Set as explicit string so 16-digit numbers or codes don't format to scientific notation
                    $sheet->setCellValueExplicit($cellCoordinate, (string)$value, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($cellCoordinate, $value);
                }

                // Apply duplicate cell coloring if enabled
                if ($shouldHighlight && $value !== null && $value !== '') {
                    $strVal = (string)$value;
                    if ($field === 'no_nik' && isset($duplicateMaps['nik'][trim($strVal)])) {
                        // NIK Duplikat -> Merah (Light Red fill, Dark Red text)
                        $sheet->getStyle($cellCoordinate)->applyFromArray([
                            'fill' => [
                                'fillType'   => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'FFC7CE']
                            ],
                            'font' => [
                                'bold'  => true,
                                'color' => ['rgb' => '9C0006']
                            ]
                        ]);
                    } elseif ($field === 'no_kk' && isset($duplicateMaps['kk'][trim($strVal)])) {
                        // KK Duplikat / >1 anggota -> Hijau (Light Green fill, Dark Green text)
                        $sheet->getStyle($cellCoordinate)->applyFromArray([
                            'fill' => [
                                'fillType'   => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'C6EFCE']
                            ],
                            'font' => [
                                'bold'  => true,
                                'color' => ['rgb' => '006100']
                            ]
                        ]);
                    } elseif ($field === 'nama' && isset($duplicateMaps['nama'][mb_strtolower(trim($strVal))])) {
                        // Nama Duplikat -> Kuning (Light Yellow fill, Dark Yellow/Brown text)
                        $sheet->getStyle($cellCoordinate)->applyFromArray([
                            'fill' => [
                                'fillType'   => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'FFEB9C']
                            ],
                            'font' => [
                                'bold'  => true,
                                'color' => ['rgb' => '9C6500']
                            ]
                        ]);
                    }
                }

                $colIndex++;
            }
            $rowNumber++;
        }

        $lastRowNumber = max(2, $rowNumber - 1);
        $dataRange = 'A1:' . $lastColumnLetter . $lastRowNumber;

        // Data Range Styling
        $sheet->getStyle($dataRange)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'CBD5E1'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Auto Fit Columns
        for ($i = 1; $i <= count($headers); $i++) {
            $columnLetter = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
        }

        // 3. Guaranteed Corruption-Free Stream Export
        $filename = 'Export_Data_Penduduk_' . date('Y-m-d_H-i-s') . '.xlsx';
        $tempFile = APP_ROOT . '/uploads/export_' . md5(uniqid((string)mt_rand(), true)) . '.xlsx';

        try {
            $writer = new Xlsx($spreadsheet);
            $writer->save($tempFile);

            if (!file_exists($tempFile) || filesize($tempFile) === 0) {
                throw new Exception("Gagal membuat file temporary export Excel.");
            }

            $filesize = filesize($tempFile);

            // Clear ALL active output buffers to prevent stray bytes/whitespace corruption
            while (ob_get_level()) {
                ob_end_clean();
            }

            // Send HTTP Headers & Cookie for binary Excel download
            setcookie('file_download_token', 'success', time() + 60, '/');
            header('Content-Description: File Transfer');
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"; filename*="UTF-8\'\'' . rawurlencode($filename) . '"');
            header('Content-Transfer-Encoding: binary');
            header('Content-Length: ' . $filesize);
            header('Cache-Control: max-age=0, must-revalidate, post-check=0, pre-check=0');
            header('Pragma: public');
            header('Expires: 0');

            // Stream file contents & cleanup
            readfile($tempFile);
            @unlink($tempFile);
            exit;
        } catch (Exception $e) {
            if (file_exists($tempFile)) {
                @unlink($tempFile);
            }
            throw $e;
        }
    }
}
