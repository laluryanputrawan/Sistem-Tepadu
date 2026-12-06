<?php

namespace App\Http\Controllers\DataWarga;

use App\Http\Controllers\Controller;
use App\Repositories\DatasetRepository;
use App\Services\UploadService;
use Exception;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    public function __construct(
        private DatasetRepository $datasetRepo,
        private UploadService $uploadService,
    ) {
    }

    public function index()
    {
        $existingFiles = $this->datasetRepo->getDatasets();

        return view('data-warga.upload_excel', compact('existingFiles'));
    }

    public function store(Request $request)
    {
        if ($request->input('action') === 'delete') {
            try {
                $filename = (string) $request->input('filename', '');
                $this->datasetRepo->deleteDataset($filename);

                return redirect()->route('admin.warga.upload')->with([
                    'dw_upload_status'  => true,
                    'dw_upload_message' => 'File dataset <strong>' . e($filename) . '</strong> berhasil dihapus.',
                ]);
            } catch (Exception $e) {
                return redirect()->route('admin.warga.upload')->with([
                    'dw_upload_status'  => false,
                    'dw_upload_message' => 'Gagal menghapus dataset: ' . $e->getMessage(),
                ]);
            }
        }

        try {
            $files = $request->file('excel_files', []);
            if (!is_array($files)) {
                $files = $files ? [$files] : [];
            }

            $uploadData = $this->uploadService->handleMultiUpload($files);
            $uploadResults = $uploadData['results'];
            $uploadedCount = $uploadData['count'];
            $totalFiles = $uploadData['total'];

            $status = $uploadedCount > 0;
            $message = $uploadedCount > 0
                ? "Berhasil mengunggah {$uploadedCount} dari {$totalFiles} file dataset!"
                : 'Semua file gagal diunggah atau sudah ada di server.';

            return redirect()->route('admin.warga.upload')->with([
                'dw_upload_status'  => $status,
                'dw_upload_message' => $message,
                'dw_upload_results' => $uploadResults,
            ]);
        } catch (Exception $e) {
            return redirect()->route('admin.warga.upload')->with([
                'dw_upload_status'  => false,
                'dw_upload_message' => 'Gagal mengunggah: ' . $e->getMessage(),
            ]);
        }
    }
}
