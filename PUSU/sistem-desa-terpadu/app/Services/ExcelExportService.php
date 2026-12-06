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
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExcelExportService
{
    public function __construct(private ResidentRepository $residentRepo)
    {
    }

    public function buildSpreadsheet(array $filters = []): Spreadsheet
    {
        $rows = $this->residentRepo->getAllForExport($filters);
        $headers = config('excel.excel_headers');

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

        $lastColumnLetter = Coordinate::stringFromColumnIndex(count($headers));
        $headerRange = 'A1:' . $lastColumnLetter . '1';

        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 11,
                'name'  => 'Calibri',
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E293B'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $defaultHighlight = config('excel.highlight_duplicates', true);
        $shouldHighlight = isset($filters['highlight_duplicates']) && $filters['highlight_duplicates'] !== null
            ? (bool) $filters['highlight_duplicates']
            : (bool) $defaultHighlight;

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
                    $sheet->setCellValueExplicit($cellCoordinate, (string) $value, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($cellCoordinate, $value);
                }

                if ($shouldHighlight && $value !== null && $value !== '') {
                    $strVal = (string) $value;
                    if ($field === 'no_nik' && isset($duplicateMaps['nik'][trim($strVal)])) {
                        $sheet->getStyle($cellCoordinate)->applyFromArray([
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFC7CE']],
                            'font' => ['bold' => true, 'color' => ['rgb' => '9C0006']],
                        ]);
                    } elseif ($field === 'no_kk' && isset($duplicateMaps['kk'][trim($strVal)])) {
                        $sheet->getStyle($cellCoordinate)->applyFromArray([
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C6EFCE']],
                            'font' => ['bold' => true, 'color' => ['rgb' => '006100']],
                        ]);
                    } elseif ($field === 'nama' && isset($duplicateMaps['nama'][mb_strtolower(trim($strVal))])) {
                        $sheet->getStyle($cellCoordinate)->applyFromArray([
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFEB9C']],
                            'font' => ['bold' => true, 'color' => ['rgb' => '9C6500']],
                        ]);
                    }
                }

                $colIndex++;
            }
            $rowNumber++;
        }

        $lastRowNumber = max(2, $rowNumber - 1);
        $dataRange = 'A1:' . $lastColumnLetter . $lastRowNumber;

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

        for ($i = 1; $i <= count($headers); $i++) {
            $columnLetter = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    public function exportToExcelResponse(array $filters = []): BinaryFileResponse
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $spreadsheet = $this->buildSpreadsheet($filters);

        $uploadDir = rtrim(config('excel.upload_dir'), '/') . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $filename = 'Export_Data_Penduduk_' . date('Y-m-d_H-i-s') . '.xlsx';
        $tempFile = $uploadDir . 'export_' . md5(uniqid((string) mt_rand(), true)) . '.xlsx';

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempFile);

        if (!file_exists($tempFile) || filesize($tempFile) === 0) {
            throw new Exception('Gagal membuat file temporary export Excel.');
        }

        $response = response()
            ->download($tempFile, $filename, [
                'Content-Description'       => 'File Transfer',
                'Content-Type'              => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Transfer-Encoding' => 'binary',
                'Cache-Control'             => 'max-age=0, must-revalidate, post-check=0, pre-check=0',
                'Pragma'                    => 'public',
                'Expires'                   => '0',
            ])
            ->deleteFileAfterSend(true);

        $response->headers->setCookie(cookie('file_download_token', 'success', 1, '/', null, false, false));

        return $response;
    }
}
