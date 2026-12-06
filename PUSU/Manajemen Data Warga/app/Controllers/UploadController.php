<?php

namespace App\Controllers;

use App\Helpers\Security;
use App\Repositories\DatasetRepository;
use App\Services\UploadService;
use Exception;

class UploadController
{
    private UploadService $uploadService;
    private DatasetRepository $datasetRepo;

    public function __construct()
    {
        $this->uploadService = new UploadService();
        $this->datasetRepo   = new DatasetRepository();
    }

    public function handleRequest(): void
    {
        $message = '';
        $status  = null;
        $uploadResults = [];

        // Handle POST Delete Dataset File
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
            try {
                if (!Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                    throw new Exception("Sesi keamanan (CSRF Token) telah kedaluwarsa.");
                }

                $filename = $_POST['filename'] ?? '';
                if ($this->datasetRepo->deleteDataset($filename)) {
                    $message = "File dataset <strong>" . htmlspecialchars(basename($filename)) . "</strong> berhasil dihapus dari server.";
                    $status  = true;
                }
            } catch (Exception $e) {
                $message = "❌ " . $e->getMessage();
                $status  = false;
            }
        }

        // Handle POST Upload Multi-File Dataset
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_files'])) {
            try {
                if (!Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
                    throw new Exception("Sesi keamanan (CSRF Token) telah kedaluwarsa.");
                }

                $uploadRes = $this->uploadService->handleMultiUpload($_FILES['excel_files']);
                $uploadResults = $uploadRes['results'];
                $uploadedCount = $uploadRes['count'];
                $fileCount     = $uploadRes['total'];

                if ($uploadedCount > 0) {
                    $message = "Berhasil mengunggah <strong>{$uploadedCount}</strong> dari <strong>{$fileCount}</strong> dataset Excel.";
                    $status  = true;
                } else {
                    throw new Exception("Tidak ada file yang berhasil diunggah.");
                }
            } catch (Exception $e) {
                $message = "❌ " . $e->getMessage();
                $status  = false;
            }
        }

        $existingFiles = $this->datasetRepo->getDatasets();

        // Render Upload View
        require APP_ROOT . '/views/upload_excel.php';
    }
}
