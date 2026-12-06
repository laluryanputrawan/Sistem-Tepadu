<?php

namespace App\Validators;

use App\Helpers\Sanitizer;
use Exception;

class FileValidator
{
    private array $allowedExtensions;
    private int $maxSizeBytes;

    public function __construct()
    {
        $config = require APP_ROOT . '/config/app.php';
        $this->allowedExtensions = $config['allowed_extensions'];
        $this->maxSizeBytes = $config['max_upload_size'];
    }

    /**
     * Validate an uploaded single file array ($_FILES item)
     */
    public function validateUpload(array $file): array
    {
        $originalName = $file['name'] ?? '';
        $tmpName      = $file['tmp_name'] ?? '';
        $error        = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        $size         = $file['size'] ?? 0;

        if ($error !== UPLOAD_ERR_OK) {
            throw new Exception("Gagal mengunggah file. Error code: {$error}");
        }

        if ($size <= 0) {
            throw new Exception("File kosong atau rusak.");
        }

        if ($size > $this->maxSizeBytes) {
            $maxMb = round($this->maxSizeBytes / 1048576, 1);
            throw new Exception("Ukuran file melebihi batas maksimum {$maxMb}MB.");
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowedExtensions, true)) {
            throw new Exception("Format file tidak didukung (.xlsx atau .xls sahaja).");
        }

        // Check MIME type using finfo_file if available
        if (function_exists('finfo_open') && !empty($tmpName) && file_exists($tmpName)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $tmpName);
            finfo_close($finfo);

            $validMimes = [
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/vnd.ms-excel',
                'application/msexcel',
                'application/x-msexcel',
                'application/x-ms-excel',
                'application/x-excel',
                'application/x-dos_ms_excel',
                'application/xls',
                'application/x-xls',
                'application/zip',
                'application/x-zip-compressed',
                'application/octet-stream'
            ];

            if ($mimeType && !in_array($mimeType, $validMimes, true)) {
                throw new Exception("Tipe file (MIME: {$mimeType}) tidak sesuai dengan spreadsheet Excel.");
            }
        }

        return [
            'original_name' => $originalName,
            'clean_name'    => Sanitizer::filename($originalName),
            'extension'     => $ext,
            'size'          => $size,
            'tmp_name'      => $tmpName
        ];
    }
}
