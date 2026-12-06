<?php

use App\Helpers\Format;
use App\Helpers\Sanitizer;
use App\Helpers\Security;

$pageTitle = "Upload & Kelola Dataset Excel - DataHub";
$headerTitle = "Upload Dataset Excel";
$headerSubtitle = "Unggah file Excel dataset baru ke server";

require APP_ROOT . '/views/layouts/header.php';
require APP_ROOT . '/views/components/sidebar.php';
?>

<div class="app-wrapper">
    <?php require APP_ROOT . '/views/components/navbar.php'; ?>

    <main class="main-content">
        <div class="max-w-3xl mx-auto space-y-6">

            <!-- Header Back -->
            <div class="flex items-center justify-between border-b border-slate-200 pb-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">Upload & Kelola Dataset Excel</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Unggah dan kelola dataset file Excel di server</p>
                </div>
                <a href="index.php" class="btn btn-secondary text-xs">
                    ← Kembali ke Dashboard
                </a>
            </div>

            <!-- Alert Notification -->
            <?php if ($status !== null): ?>
                <div class="alert <?= $status ? 'alert-success' : 'alert-danger' ?> fade-in">
                    <p class="text-xs font-semibold"><?= $message ?></p>
                    <?php if (!empty($uploadResults)): ?>
                        <ul class="mt-2 space-y-1 text-xs border-t border-slate-200/50 pt-2">
                            <?php foreach ($uploadResults as $res): ?>
                                <li class="flex items-center justify-between">
                                    <span><?= Sanitizer::e($res['name']) ?></span>
                                    <?php if ($res['status']): ?>
                                        <span class="text-emerald-700 font-semibold">✓ Terbaca <?= $res['rows'] ?> baris</span>
                                    <?php else: ?>
                                        <span class="text-rose-600 font-semibold">✕ <?= Sanitizer::e($res['msg']) ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Form Upload Multi-File -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <form action="upload_excel.php" method="POST" enctype="multipart/form-data" class="p-6 sm:p-8 space-y-6" id="upload-form">
                    <?= Security::renderCsrfInput() ?>

                    <div id="drop-zone" class="dropzone-area">
                        <input type="file" name="excel_files[]" id="file-input" accept=".xlsx, .xls" multiple class="dropzone-input">
                        
                        <div class="space-y-3 pointer-events-none">
                            <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 0115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-slate-700">Tarik & Lepas file dataset Excel di sini</p>
                                <p class="text-xs text-slate-400 mt-0.5">Atau klik untuk memilih <span class="text-emerald-600 font-medium">(Bisa pilih banyak file)</span></p>
                            </div>
                            <p class="text-[11px] text-slate-400">Format yang didukung: <strong>.XLSX</strong>, <strong>.XLS</strong> (Max 50MB per file)</p>
                        </div>
                    </div>

                    <!-- Selected Files Preview List -->
                    <div id="file-preview-list" class="hidden space-y-2">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-semibold text-slate-700">File Terpilih (<span id="selected-count">0</span>):</p>
                            <button type="button" id="clear-all-btn" class="text-[11px] text-rose-600 hover:underline font-medium">Hapus Semua</button>
                        </div>
                        <div id="preview-items" class="max-h-52 overflow-y-auto space-y-1.5 pr-1"></div>
                    </div>

                    <div class="flex items-center justify-end pt-2">
                        <button type="submit" id="submit-btn" class="btn btn-primary w-full sm:w-auto">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                            Unggah Semua Dataset
                        </button>
                    </div>
                </form>
            </div>

            <!-- List Stored Dataset Files -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">Daftar Dataset Tersimpan (<?= count($existingFiles) ?> File)</h3>
                </div>

                <?php if (empty($existingFiles)): ?>
                    <p class="text-xs text-slate-400 text-center py-4">Belum ada file dataset yang tersimpan di server.</p>
                <?php else: ?>
                    <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                        <?php foreach ($existingFiles as $item): ?>
                            <div class="py-3 flex items-center justify-between text-xs">
                                <div class="flex items-center gap-2.5">
                                    <div class="p-2 bg-emerald-100 text-emerald-700 rounded-lg">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-800 break-all"><?= Sanitizer::e($item['filename']) ?></p>
                                        <p class="text-[10px] text-slate-400 mt-0.5"><?= $item['size'] ?> KB • Diunggah: <?= Format::displayDateTime($item['mtime']) ?></p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <a href="detail_dataset.php?id=<?= urlencode($item['filename']) ?>" class="btn btn-primary text-xs py-1 px-3 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        Detail & Sync
                                    </a>
                                    <form action="upload_excel.php" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus dataset <?= Sanitizer::e($item['filename']) ?> dari server?');">
                                        <?= Security::renderCsrfInput() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="filename" value="<?= Sanitizer::e($item['filename']) ?>">
                                        <button type="submit" class="btn btn-secondary text-xs text-rose-600 hover:bg-rose-50 border-rose-200">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </main>
</div>

<?php require APP_ROOT . '/views/layouts/footer.php'; ?>
