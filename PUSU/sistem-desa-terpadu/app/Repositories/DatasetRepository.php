<?php

namespace App\Repositories;

use Exception;

class DatasetRepository
{
    private string $uploadDir;

    public function __construct()
    {
        $this->uploadDir = rtrim(config('excel.upload_dir'), '/') . '/';

        if (!is_dir($this->uploadDir)) {
            if (!mkdir($this->uploadDir, 0777, true) && !is_dir($this->uploadDir)) {
                throw new Exception('Gagal membuat folder penyimpanan dataset.');
            }
        }
    }

    public function getDatasets(): array
    {
        $datasets = [];

        if (is_dir($this->uploadDir)) {
            $files = array_diff(scandir($this->uploadDir), ['.', '..', '.DS_Store', '.gitkeep', '.htaccess']);

            foreach ($files as $f) {
                $filePath = $this->uploadDir . $f;
                if (is_file($filePath)) {
                    $fileExt = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                    if (in_array($fileExt, ['xlsx', 'xls'], true)) {
                        $sizeKB = round(filesize($filePath) / 1024, 1);
                        $mtime = filemtime($filePath);

                        $datasets[] = [
                            'filename' => $f,
                            'size'     => $sizeKB,
                            'ext'      => $fileExt,
                            'mtime'    => $mtime,
                        ];
                    }
                }
            }

            usort($datasets, fn ($a, $b) => $b['mtime'] <=> $a['mtime']);
        }

        return $datasets;
    }

    public function deleteDataset(string $filename): bool
    {
        $cleanFileName = basename($filename);
        $filePath = $this->uploadDir . $cleanFileName;

        if (empty($cleanFileName)) {
            throw new Exception('Nama file dataset tidak valid.');
        }

        if (file_exists($filePath)) {
            if (unlink($filePath)) {
                return true;
            }
            throw new Exception('Gagal menghapus file dataset dari server.');
        }

        throw new Exception('File dataset tidak ditemukan di server.');
    }

    public function getFilePath(string $filename): string
    {
        $cleanFileName = basename($filename);

        return $this->uploadDir . $cleanFileName;
    }
}
