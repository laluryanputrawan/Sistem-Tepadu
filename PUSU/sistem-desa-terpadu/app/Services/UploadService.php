<?php

namespace App\Services;

use App\Repositories\DatasetRepository;
use Exception;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;

class UploadService
{
    public function __construct(private DatasetRepository $datasetRepo)
    {
    }

    /**
     * @param UploadedFile[] $files
     */
    public function handleMultiUpload(array $files): array
    {
        $files = array_values(array_filter($files));
        if (empty($files)) {
            throw new Exception('Pilih minimal satu file Excel untuk diunggah.');
        }

        $maxSize = (int) config('excel.upload_max_size', 52428800);
        $allowedExt = config('excel.allowed_extensions', ['xlsx', 'xls']);
        $uploadDir = rtrim(config('excel.upload_dir'), '/') . '/';

        $results = [];
        $uploadedCount = 0;

        foreach ($files as $file) {
            $originalName = $file->getClientOriginalName();
            try {
                if (!$file->isValid()) {
                    throw new Exception('Terjadi kesalahan upload: ' . $file->getErrorMessage());
                }

                if ($file->getSize() <= 0) {
                    throw new Exception('File Excel kosong (0 bytes).');
                }

                if ($file->getSize() > $maxSize) {
                    $maxMB = round($maxSize / 1048576);
                    throw new Exception("Ukuran file melebihi batas maksimal ({$maxMB}MB).");
                }

                $ext = strtolower($file->getClientOriginalExtension());
                if (!in_array($ext, $allowedExt, true)) {
                    throw new Exception('Format file tidak didukung. Hanya file .xlsx dan .xls yang diperbolehkan.');
                }

                $tmpPath = $file->getRealPath();
                $fileHash = hash_file('sha256', $tmpPath);

                foreach ($this->datasetRepo->getDatasets() as $existing) {
                    $existingPath = $this->datasetRepo->getFilePath($existing['filename']);
                    if (file_exists($existingPath) && hash_file('sha256', $existingPath) === $fileHash) {
                        throw new Exception("File identik sudah pernah diunggah dengan nama: {$existing['filename']}");
                    }
                }

                $spreadsheet = IOFactory::load($tmpPath);
                $sheet = $spreadsheet->getActiveSheet();
                $totalRows = $sheet->getHighestRow();

                if ($totalRows < 1) {
                    throw new Exception('File kosong atau tidak memiliki baris data.');
                }

                $safeName = pathinfo($originalName, PATHINFO_FILENAME);
                $cleanName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $safeName);
                $newFileName = date('Ymd_His') . '_' . $cleanName . '.' . $ext;

                $file->move($uploadDir, $newFileName);

                $uploadedCount++;
                $results[] = [
                    'name'     => $originalName,
                    'saved_as' => $newFileName,
                    'status'   => true,
                    'rows'     => $totalRows,
                ];
            } catch (Exception $e) {
                $results[] = [
                    'name'   => $originalName ?: 'Unknown',
                    'status' => false,
                    'msg'    => $e->getMessage(),
                ];
            }
        }

        return [
            'results' => $results,
            'count'   => $uploadedCount,
            'total'   => count($files),
        ];
    }
}
