<?php

namespace App\Services;

use App\Repositories\DatasetRepository;
use App\Validators\FileValidator;
use Exception;
use PhpOffice\PhpSpreadsheet\IOFactory;

class UploadService
{
    private FileValidator $fileValidator;
    private DatasetRepository $datasetRepo;
    private string $uploadDir;

    public function __construct()
    {
        $config = require APP_ROOT . '/config/app.php';
        $this->uploadDir = $config['upload_dir'];
        $this->fileValidator = new FileValidator();
        $this->datasetRepo   = new DatasetRepository();
    }

    /**
     * Handle Multi-file Upload POST request
     */
    public function handleMultiUpload(array $filesArray): array
    {
        $results = [];
        $uploadedCount = 0;

        if (empty($filesArray['name']) || !is_array($filesArray['name'])) {
            throw new Exception("Pilih minimal satu file Excel untuk diunggah.");
        }

        $fileCount = count($filesArray['name']);
        if ($fileCount === 0 || empty($filesArray['name'][0])) {
            throw new Exception("Pilih minimal satu file Excel untuk diunggah.");
        }

        for ($i = 0; $i < $fileCount; $i++) {
            $singleFile = [
                'name'     => $filesArray['name'][$i] ?? '',
                'type'     => $filesArray['type'][$i] ?? '',
                'tmp_name' => $filesArray['tmp_name'][$i] ?? '',
                'error'    => $filesArray['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $filesArray['size'][$i] ?? 0,
            ];

            try {
                $validated = $this->fileValidator->validateUpload($singleFile);

                // Anti-Duplicate Check: Check if identical file already exists by file hash
                $fileHash = hash_file('sha256', $validated['tmp_name']);
                $existingDatasets = $this->datasetRepo->getDatasets();
                
                foreach ($existingDatasets as $existing) {
                    $existingPath = $this->datasetRepo->getFilePath($existing['filename']);
                    if (file_exists($existingPath) && hash_file('sha256', $existingPath) === $fileHash) {
                        throw new Exception("File identik sudah pernah diunggah dengan nama: {$existing['filename']}");
                    }
                }

                // Verify readability with PhpSpreadsheet
                $spreadsheet = IOFactory::load($validated['tmp_name']);
                $sheet = $spreadsheet->getActiveSheet();
                $totalRows = $sheet->getHighestRow();

                if ($totalRows < 1) {
                    throw new Exception("File kosong atau tidak memiliki baris data.");
                }

                $safeName   = pathinfo($validated['original_name'], PATHINFO_FILENAME);
                $cleanName  = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $safeName);
                $newFileName = date('Ymd_His') . '_' . $cleanName . '.' . $validated['extension'];
                $targetPath  = $this->uploadDir . $newFileName;

                if (move_uploaded_file($validated['tmp_name'], $targetPath)) {
                    $uploadedCount++;
                    $results[] = [
                        'name'     => $validated['original_name'],
                        'saved_as' => $newFileName,
                        'status'   => true,
                        'rows'     => $totalRows
                    ];
                } else {
                    throw new Exception("Gagal memindahkan file ke direktori tujuan.");
                }

            } catch (Exception $e) {
                $results[] = [
                    'name'   => $filesArray['name'][$i] ?? 'Unknown',
                    'status' => false,
                    'msg'    => $e->getMessage()
                ];
            }
        }

        return [
            'results' => $results,
            'count'   => $uploadedCount,
            'total'   => $fileCount
        ];
    }
}
