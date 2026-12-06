<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StorageFileController extends Controller
{
    /**
     * Fallback aman untuk menyajikan file dari storage/app/public ketika
     * symlink public/storage tidak tersedia atau dinonaktifkan di cPanel shared hosting.
     */
    public function show(string $path): BinaryFileResponse
    {
        $publicRoot = realpath(storage_path('app/public'));
        if ($publicRoot === false) {
            abort(404);
        }

        $cleanRelative = ltrim(str_replace(['\\', "\0"], ['/', ''], $path), '/');
        if ($cleanRelative === '' || Str::contains($cleanRelative, '..')) {
            abort(404);
        }

        $targetPath = realpath($publicRoot . DIRECTORY_SEPARATOR . $cleanRelative);
        if (
            $targetPath === false ||
            !is_file($targetPath) ||
            !str_starts_with($targetPath, $publicRoot . DIRECTORY_SEPARATOR)
        ) {
            abort(404);
        }

        return response()->file($targetPath);
    }
}
