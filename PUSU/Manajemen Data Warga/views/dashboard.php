<?php

use App\Helpers\Format;
use App\Helpers\Sanitizer;
use App\Helpers\Security;

$pageTitle = 'Dashboard - Manajemen Data Warga Desa Gegerung';
$headerTitle = 'Beranda Dashboard';
$headerSubtitle = 'Pusat Rekapitulasi Data Kependudukan & Akses Cepat Desa Gegerung';

require APP_ROOT . '/views/layouts/header.php';
require APP_ROOT . '/views/components/sidebar.php';
?>

<div class="app-wrapper">
    <!-- TOP NAVBAR -->
    <?php require APP_ROOT . '/views/components/navbar.php'; ?>

    <main class="main-content">
        <div class="container-xl space-y-6">
            <!-- NOTIFICATION / TOAST ALERT -->
            <?php if (!empty($message)): ?>
                <?php 
                    $toastType = ($status === true || (isset($statusType) && $statusType === 'success')) 
                        ? 'success' 
                        : ((isset($statusType) && $statusType === 'warning') ? 'warning' : 'danger');
                ?>
                <div class="alert alert-<?= $toastType ?> fade-in flex items-center justify-between shadow-xs border">
                    <div class="flex items-center gap-2.5">
                        <?php if ($toastType === 'success'): ?>
                            <div class="p-1 bg-emerald-100 rounded-full text-emerald-800">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            </div>
                        <?php elseif ($toastType === 'warning'): ?>
                            <div class="p-1 bg-amber-100 rounded-full text-amber-800">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01"></path></svg>
                            </div>
                        <?php else: ?>
                            <div class="p-1 bg-rose-100 rounded-full text-rose-800">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </div>
                        <?php endif; ?>
                        <span class="text-xs sm:text-sm font-black"><?= $message ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-700 text-xs font-bold px-2 py-1">✕</button>
                </div>

                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    if (typeof AppToast !== 'undefined') {
                        AppToast.show(<?= json_encode($message) ?>, <?= json_encode($toastType) ?>, 7000);
                    }
                });
                </script>
            <?php endif; ?>

            <!-- SECTION 1: HERO BANNER & BUTTON CEPAT (HARMONIZED WITH SIDEBAR PALETTE) -->
            <div class="bg-white rounded-2xl shadow-xs border border-emerald-200/80 p-6 space-y-6 fade-in">
                <!-- Banner Header & App Identity -->
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-emerald-100 pb-5">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-emerald-100/90 text-emerald-950 rounded-full text-xs font-black tracking-wide uppercase mb-2 border border-emerald-200">
                            <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                            <span>Data Warga Desa Gegerung</span>
                        </div>
                        <h1 class="text-2xl font-black text-emerald-950 tracking-tight">Dashboard Ringkasan & Akses Cepat</h1>
                        <p class="text-xs text-slate-500 font-semibold mt-1">
                            Pusat kendali data kependudukan, statistik demografi, kelompok usia, dan profesi warga terdaftar.
                        </p>
                    </div>

                    <!-- BUTTON CEPAT BAR (MATCHING SIDEBAR BUTTONS) -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <!-- Button Cepat 1: Data Penduduk -->
                        <a href="list.php" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-dark font-extrabold text-xs rounded-xl shadow-xs transition-all flex items-center gap-2 border border-emerald-700">
                            <svg class="w-4 h-4 text-dark" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                            <span>Data Penduduk (<?= number_format($overallStats['total_record']) ?>)</span>
                        </a>

                        <!-- Button Cepat 2: Form Tambah Warga (Anti-Duplikat) - Langsung Scroll ke Form -->
                        <button type="button" onclick="openAndScrollToAddResident()" class="px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-950 font-extrabold text-xs rounded-xl border border-emerald-300 shadow-2xs transition-all flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                            <span>+ Tambah Warga</span>
                        </button>

                        <!-- Button Cepat 3: Unggah Excel -->
                        <a href="upload_excel.php" class="px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-950 font-bold text-xs rounded-xl border border-emerald-300 shadow-2xs transition-all flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                            <span>Unggah Excel</span>
                        </a>

                        <!-- Button Cepat 4: Unduh Data Excel -->
                        <a href="export.php" class="px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-950 font-bold text-xs rounded-xl border border-emerald-300 shadow-2xs transition-all flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <span>Unduh Excel</span>
                        </a>

                        <!-- Button Cepat 5: Cek Duplikat -->
                        <a href="list.php?filter_duplicate=1" class="px-3.5 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-900 font-bold text-xs rounded-xl border border-rose-200 shadow-2xs transition-all flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            <span>Cek Duplikat</span>
                        </a>
                    </div>
                </div>

                <!-- 4 KARTU STATISTIK UTAMA (MATCHING EMERALD SIDEBAR TONES) -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Total Penduduk -->
                    <div class="p-5 bg-emerald-50/80 border border-emerald-200 rounded-2xl flex items-center justify-between shadow-2xs">
                        <div>
                            <span class="block text-[11px] font-black text-emerald-900 uppercase tracking-wider">Total Penduduk</span>
                            <span class="block text-2xl sm:text-3xl font-black text-emerald-950 mt-1">
                                <?= number_format($overallStats['total_record']) ?>
                            </span>
                            <span class="text-[11px] font-bold text-emerald-700 mt-0.5 block">Jiwa Terdaftar</span>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-xs shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        </div>
                    </div>

                    <!-- Total Kepala Keluarga (KK) -->
                    <div class="p-5 bg-slate-50 border border-slate-200 rounded-2xl flex items-center justify-between shadow-2xs">
                        <div>
                            <span class="block text-[11px] font-black text-slate-700 uppercase tracking-wider">Kepala Keluarga</span>
                            <span class="block text-2xl sm:text-3xl font-black text-slate-900 mt-1">
                                <?= number_format($overallStats['total_kk']) ?>
                            </span>
                            <span class="text-[11px] font-bold text-slate-500 mt-0.5 block">No. KK Unik</span>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-slate-800 text-white flex items-center justify-center shadow-xs shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                        </div>
                    </div>

                    <!-- Total Laki-Laki -->
                    <div class="p-5 bg-blue-50/70 border border-blue-200 rounded-2xl flex items-center justify-between shadow-2xs">
                        <div>
                            <span class="block text-[11px] font-black text-blue-900 uppercase tracking-wider">Laki-Laki</span>
                            <span class="block text-2xl sm:text-3xl font-black text-blue-950 mt-1">
                                <?= number_format($overallStats['total_laki']) ?>
                            </span>
                            <?php $pctLaki = $overallStats['total_record'] > 0 ? round(($overallStats['total_laki'] / $overallStats['total_record']) * 100, 1) : 0; ?>
                            <span class="text-[11px] font-bold text-blue-700 mt-0.5 block"><?= $pctLaki ?>% dari Total</span>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-xs shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        </div>
                    </div>

                    <!-- Total Perempuan -->
                    <div class="p-5 bg-purple-50/70 border border-purple-200 rounded-2xl flex items-center justify-between shadow-2xs">
                        <div>
                            <span class="block text-[11px] font-black text-purple-900 uppercase tracking-wider">Perempuan</span>
                            <span class="block text-2xl sm:text-3xl font-black text-purple-950 mt-1">
                                <?= number_format($overallStats['total_perempuan']) ?>
                            </span>
                            <?php $pctPerem = $overallStats['total_record'] > 0 ? round(($overallStats['total_perempuan'] / $overallStats['total_record']) * 100, 1) : 0; ?>
                            <span class="text-[11px] font-bold text-purple-700 mt-0.5 block"><?= $pctPerem ?>% dari Total</span>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-purple-600 text-white flex items-center justify-center shadow-xs shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        </div>
                    </div>
                </div>

                <!-- QUICK NIK / NAMA SEARCH BOX -->
                <div class="pt-2">
                    <form method="GET" action="index.php" class="flex flex-col sm:flex-row items-center gap-2.5">
                        <div class="relative w-full">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-emerald-700">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                            <input type="text" name="search_nik" value="<?= Sanitizer::e($searchedNikQuery) ?>" placeholder="Pencarian Cepat: Masukkan NIK (16 digit), No. KK, atau Nama Warga..." class="form-control pl-10 pr-4 py-2.5 text-xs font-bold text-slate-900 border-emerald-300 rounded-xl bg-emerald-50/30 focus:bg-white transition-all">
                        </div>
                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            <button type="submit" class="btn btn-primary text-xs font-extrabold px-5 py-2.5 rounded-xl shrink-0 flex items-center gap-2 w-full sm:w-auto justify-center">
                                <span>Cari Data</span>
                            </button>
                            <?php if (!empty($searchedNikQuery)): ?>
                                <a href="index.php" class="btn btn-secondary text-xs font-bold py-2.5 px-3 rounded-xl shrink-0">Reset</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- SEARCH RESULT POPUP CARD (IF SEARCHED) -->
            <?php if (!empty($searchedNikQuery)): ?>
                <div class="bg-white rounded-2xl shadow-xs border border-blue-200 p-5 fade-in space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <h3 class="text-sm font-extrabold text-blue-950 flex items-center gap-2">
                                <svg class="w-4 h-4 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                Hasil Pencarian: <code class="bg-blue-100 text-blue-900 font-bold px-2 py-0.5 rounded border border-blue-300"><?= Sanitizer::e($searchedNikQuery) ?></code>
                            </h3>
                            <p class="text-xs text-slate-500 font-medium mt-0.5">Ditemukan <?= number_format($searchedTotalCount) ?> data warga yang cocok</p>
                        </div>
                        <a href="list.php?q=<?= urlencode($searchedNikQuery) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-900 font-bold text-xs rounded-xl border border-blue-200 transition-colors shrink-0">
                            <span>Buka di Halaman Data Penduduk (<?= number_format($searchedTotalCount) ?> Data)</span>
                            <svg class="w-3.5 h-3.5 text-blue-800" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </a>
                    </div>

                    <?php if (!empty($searchResultsList)): ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <?php foreach ($searchResultsList as $resItem): ?>
                                <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <h4 class="text-xs font-black text-slate-950"><?= Sanitizer::e($resItem['nama']) ?></h4>
                                            <span class="text-[11px] text-slate-500"><?= Sanitizer::e($resItem['status_dalam_keluarga'] ?: '-') ?></span>
                                        </div>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-extrabold <?= ($resItem['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'bg-blue-100 text-blue-900' : 'bg-purple-100 text-purple-900' ?>">
                                            <?= Sanitizer::e($resItem['jenis_kelamin'] ?: '-') ?>
                                        </span>
                                    </div>
                                    <div class="text-[11px] space-y-1 pt-1.5 border-t border-slate-200 text-slate-600">
                                        <p><strong>NIK:</strong> <code class="text-slate-900 font-bold"><?= Sanitizer::e($resItem['no_nik'] ?: '-') ?></code></p>
                                        <p><strong>KK:</strong> <code class="text-slate-700"><?= Sanitizer::e($resItem['no_kk'] ?: '-') ?></code></p>
                                        <p><strong>Dusun:</strong> <span class="font-semibold text-emerald-900">Dusun <?= Sanitizer::e($resItem['dusun'] ?: '-') ?></span></p>
                                        <p><strong>Pekerjaan:</strong> <?= Sanitizer::e($resItem['pekerjaan'] ?: '-') ?></p>
                                    </div>
                                    <div class="pt-2 flex justify-end">
                                        <a href="list.php?edit_id=<?= (int)$resItem['id'] ?>" class="btn btn-secondary text-[11px] py-1 px-2.5 font-bold">Edit / Detail</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="p-4 bg-amber-50 border border-amber-300 rounded-xl text-xs text-amber-950">
                            Tidak ada data warga yang cocok dengan kata kunci tersebut.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- SECTION 2: STATISTIK TOTAL BERDASARKAN PEKERJAAN (TAMPILAN LIST BAR KONSISTEN) -->
            <div class="bg-white rounded-2xl shadow-xs border p-6 space-y-4 fade-in" style="border-color:rgba(186,230,253,0.8)">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3" style="border-bottom:1px solid rgba(224,242,254,1)">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <div class="p-2 rounded-xl" style="background:rgba(224,242,254,1);color:#075985">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            </div>
                            <div>
                                <h2 class="text-base font-black" style="color:#082f49">Statistik Total Berdasarkan Pekerjaan</h2>
                                <p class="text-xs font-semibold text-slate-500">Rincian jumlah warga berdasarkan profesi / mata pencaharian terdaftar di database</p>
                            </div>
                        </div>
                    </div>
                    <span class="badge font-black text-xs" style="background:rgba(224,242,254,1);color:#082f49;border:1px solid rgba(186,230,253,1)">
                        <?= count($pekerjaanStats) ?> Kategori Pekerjaan
                    </span>
                </div>

                <!-- LIST BAR PROGRESS STATISTIK PEKERJAAN (2-KOLOM RESPONSIVE) -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5">
                    <?php 
                    $totalAllPekerjaan = $overallStats['total_record'] > 0 ? $overallStats['total_record'] : 1;
                    foreach ($pekerjaanStats as $job): 
                        $jobTotal = (int)$job['total'];
                        $jobPct   = round(($jobTotal / $totalAllPekerjaan) * 100, 1);
                        $jobName  = $job['nama_pekerjaan'];
                    ?>
                        <div class="p-3.5 border rounded-xl space-y-2 transition-all shadow-2xs" style="background:rgba(240,249,255,0.7);border-color:rgba(186,230,253,0.8)">
                            <div class="flex items-center justify-between text-xs font-bold gap-2">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="w-2 h-2 rounded-full shrink-0" style="background-color:#0ea5e9"></span>
                                    <span class="font-black uppercase truncate" style="color:#082f49" title="<?= Sanitizer::e($jobName) ?>">
                                        <?= Sanitizer::e($jobName) ?>
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="font-black" style="color:#082f49">
                                        <?= number_format($jobTotal) ?> <span class="text-[11px] font-semibold text-slate-500">Jiwa</span> (<?= $jobPct ?>%)
                                    </span>
                                    <a href="list.php?filter_pekerjaan=<?= urlencode($jobName) ?>" class="inline-flex items-center gap-0.5 px-2 py-0.5 text-white text-[10px] font-black rounded shadow-2xs transition-colors" style="background:#0284c7" title="Lihat daftar warga profesi ini">
                                        <span>Lihat</span>
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                    </a>
                                </div>
                            </div>

                            <!-- Gender details -->
                            <div class="flex items-center justify-between text-[11px]">
                                <div class="flex items-center gap-2 font-bold">
                                    <span style="color:#1d4ed8">♂ <?= number_format($job['total_laki']) ?> L</span>
                                    <span class="text-slate-400">•</span>
                                    <span style="color:#7c3aed">♀ <?= number_format($job['total_perempuan']) ?> P</span>
                                </div>
                                <span class="text-[10px] font-bold text-slate-400">Proporsi Penduduk</span>
                            </div>

                            <!-- Progress Bar -->
                            <div class="w-full h-2 rounded-full overflow-hidden" style="background:rgba(255,255,255,0.9);border:1px solid rgba(186,230,253,0.6)">
                                <div class="h-full rounded-full transition-all duration-500" style="width:<?= min(100, max(2, $jobPct)) ?>%;background-color:#0ea5e9"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- SECTION 3: DEMOGRAFI KELOMPOK USIA / UMUR & STATUS KELUARGA / PERKAWINAN -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- STATISTIK RENTANG USIA / UMUR -->
                <div class="bg-white rounded-2xl shadow-xs border border-emerald-200/80 p-6 space-y-4 fade-in">
                    <div class="flex items-center justify-between border-b border-emerald-100 pb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="p-2 bg-emerald-100 text-emerald-900 rounded-xl">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-emerald-950">Distribusi Kelompok Usia / Umur</h3>
                                <p class="text-xs text-slate-500 font-semibold">Berdasarkan tanggal lahir & umur terdaftar</p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <?php
                        $ageGroups = [
                            [
                                'label'      => 'Balita (0 - 5 Tahun)',
                                'count'      => $ageGroupStats['balita'],
                                'bar_color'  => '#f43f5e',   /* rose-500 */
                                'card_bg'    => 'background:rgba(255,228,230,0.6);border-color:rgba(253,164,175,0.8);',
                                'dot_color'  => '#f43f5e',
                                'text_color' => '#4c0519',   /* rose-950 */
                            ],
                            [
                                'label'      => 'Anak-Anak (6 - 12 Tahun)',
                                'count'      => $ageGroupStats['anak'],
                                'bar_color'  => '#f59e0b',   /* amber-500 */
                                'card_bg'    => 'background:rgba(254,243,199,0.6);border-color:rgba(252,211,77,0.8);',
                                'dot_color'  => '#f59e0b',
                                'text_color' => '#451a03',   /* amber-950 */
                            ],
                            [
                                'label'      => 'Remaja (13 - 17 Tahun)',
                                'count'      => $ageGroupStats['remaja'],
                                'bar_color'  => '#0ea5e9',   /* sky-500 */
                                'card_bg'    => 'background:rgba(224,242,254,0.6);border-color:rgba(125,211,252,0.8);',
                                'dot_color'  => '#0ea5e9',
                                'text_color' => '#082f49',   /* sky-950 */
                            ],
                            [
                                'label'      => 'Dewasa / Usia Produktif (18 - 59 Tahun)',
                                'count'      => $ageGroupStats['dewasa'],
                                'bar_color'  => '#059669',   /* emerald-600 */
                                'card_bg'    => 'background:rgba(209,250,229,0.7);border-color:rgba(167,243,208,0.8);',
                                'dot_color'  => '#059669',
                                'text_color' => '#022c22',   /* emerald-950 */
                            ],
                            [
                                'label'      => 'Lansia (60+ Tahun)',
                                'count'      => $ageGroupStats['lansia'],
                                'bar_color'  => '#4f46e5',   /* indigo-600 */
                                'card_bg'    => 'background:rgba(238,242,255,0.6);border-color:rgba(199,210,254,0.8);',
                                'dot_color'  => '#4f46e5',
                                'text_color' => '#1e1b4b',   /* indigo-950 */
                            ],
                        ];
                        foreach ($ageGroups as $grp):
                            $grpPct = $overallStats['total_record'] > 0 ? round(($grp['count'] / $overallStats['total_record']) * 100, 1) : 0;
                        ?>
                            <div class="p-3.5 border rounded-xl space-y-1.5 shadow-2xs" style="<?= $grp['card_bg'] ?>">
                                <div class="flex items-center justify-between text-xs font-bold">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color:<?= $grp['dot_color'] ?>"></span>
                                        <span class="font-black" style="color:<?= $grp['text_color'] ?>"><?= $grp['label'] ?></span>
                                    </div>
                                    <span class="font-black" style="color:<?= $grp['text_color'] ?>">
                                        <?= number_format($grp['count']) ?> <span class="text-[11px] font-semibold text-slate-500">Jiwa</span> (<?= $grpPct ?>%)
                                    </span>
                                </div>
                                <div class="w-full h-2 rounded-full overflow-hidden border border-slate-200/70" style="background:rgba(255,255,255,0.9)">
                                    <div class="h-full rounded-full transition-all duration-500" style="width:<?= $grpPct ?>%;background-color:<?= $grp['bar_color'] ?>"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- STATISTIK TINGKAT PENDIDIKAN & PERKAWINAN -->
                <div class="bg-white rounded-2xl shadow-xs border border-emerald-200/80 p-6 space-y-4 fade-in flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between border-b border-emerald-100 pb-3">
                            <div class="flex items-center gap-2.5">
                                <div class="p-2 bg-emerald-100 text-emerald-900 rounded-xl">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path></svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-black text-emerald-950">Tingkat Pendidikan Warga</h3>
                                    <p class="text-xs text-slate-500 font-semibold">Jenjang pendidikan terakhir yang ditempuh</p>
                                </div>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100 text-xs mt-2">
                            <?php foreach (array_slice($pendidikanStats, 0, 6) as $edu): 
                                $eduPct = $overallStats['total_record'] > 0 ? round(($edu['total'] / $overallStats['total_record']) * 100, 1) : 0;
                            ?>
                                <div class="py-2.5 flex items-center justify-between">
                                    <span class="font-bold text-slate-800 uppercase"><?= Sanitizer::e($edu['nama_pendidikan']) ?></span>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-bold text-slate-900"><?= number_format($edu['total']) ?></span>
                                        <span class="text-[11px] font-semibold text-slate-400">(<?= $eduPct ?>%)</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- STATUS PERKAWINAN BADGES -->
                    <div class="pt-3 border-t border-emerald-100">
                        <span class="block text-[11px] font-black text-emerald-950 uppercase tracking-wider mb-2">Status Perkawinan:</span>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach ($perkawinanStats as $kawin): ?>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-950 rounded-xl text-xs font-bold border border-emerald-200">
                                    <span><?= Sanitizer::e($kawin['status_kawin']) ?>:</span>
                                    <strong class="text-emerald-950 font-black"><?= number_format($kawin['total']) ?></strong>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 4: BREAKDOWN PER WILAYAH / DUSUN -->
            <?php if (!empty($dusunStats)): ?>
                <div class="bg-white rounded-2xl shadow-xs border border-emerald-200/80 p-6 space-y-4 fade-in">
                    <div class="flex items-center justify-between border-b border-emerald-100 pb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="p-2 bg-emerald-100 text-emerald-900 rounded-xl">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-emerald-950">Rekapitulasi Total Berdasarkan Wilayah Dusun</h3>
                                <p class="text-xs text-slate-500 font-semibold">Rincian sebaran penduduk laki-laki & perempuan per dusun</p>
                            </div>
                        </div>
                        <span class="text-xs font-black text-emerald-950 bg-emerald-100 px-3 py-1 rounded-lg border border-emerald-200">
                            <?= count($dusunStats) ?> Wilayah
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        <?php foreach ($dusunStats as $dusun): ?>
                            <div class="p-4 bg-emerald-50/50 border border-emerald-200 hover:border-emerald-400 hover:bg-emerald-50/90 rounded-2xl transition-all space-y-2.5 shadow-2xs">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-black text-emerald-950 flex items-center gap-1.5 truncate max-w-[180px]" title="<?= Sanitizer::e($dusun['dusun_name']) ?>">
                                        <svg class="w-3.5 h-3.5 text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
                                        <?= Sanitizer::e($dusun['dusun_name']) ?>
                                    </span>
                                    <a href="list.php?filter_dusun=<?= urlencode($dusun['dusun_name']) ?>" class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-black rounded-lg shadow-2xs transition-colors">
                                        <span>Lihat Warga</span>
                                        <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                    </a>
                                </div>

                                <div class="flex items-center justify-between text-xs pt-2 border-t border-emerald-200/70">
                                    <span class="font-black text-slate-900 text-sm"><?= number_format($dusun['total_warga']) ?> Jiwa</span>
                                    <div class="flex items-center gap-1.5 text-[11px]">
                                        <span class="inline-flex items-center gap-1 font-bold text-blue-900 bg-blue-100 px-2 py-0.5 rounded-md border border-blue-200">
                                            <?= number_format($dusun['total_laki']) ?> L
                                        </span>
                                        <span class="inline-flex items-center gap-1 font-bold text-purple-900 bg-purple-100 px-2 py-0.5 rounded-md border border-purple-200">
                                            <?= number_format($dusun['total_perempuan']) ?> P
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- SECTION 5: DATASET EXCEL FILE MANAGEMENT -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div>
                        <p class="stat-title">Total Dataset Excel</p>
                        <p class="stat-value"><?= $totalDatasets ?></p>
                    </div>
                    <div class="stat-icon stat-icon-emerald shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    </div>
                </div>

                <div class="stat-card">
                    <div>
                        <p class="stat-title">Ukuran Penyimpanan</p>
                        <p class="stat-value"><?= $formattedTotalSize ?></p>
                    </div>
                    <div class="stat-icon stat-icon-blue shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 01-2-2V5a2 2 0 012-2h14a2 2 0 012 2v1a2 2 0 01-2 2M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                    </div>
                </div>

                <div class="stat-card">
                    <div>
                        <p class="stat-title">Pembaruan Terakhir</p>
                        <p class="text-sm font-bold text-slate-900 mt-2">
                            <?= Format::displayDateTime($latestUploadTime) ?>
                        </p>
                    </div>
                    <div class="stat-icon stat-icon-purple shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>
            </div>

            <!-- TABEL DATASET FILE EXCEL -->
            <div class="table-container fade-in">
                <div class="table-header flex items-center justify-between">
                    <div>
                        <h2 class="table-title">Daftar File Dataset Excel</h2>
                        <p class="table-description">Dataset Excel terunggah dan status sinkronisasi kolom ke database</p>
                    </div>
                    <a href="upload_excel.php" class="btn btn-primary text-xs font-bold">
                        + Unggah File Baru
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="excel-table">
                        <thead>
                            <tr>
                                <th class="w-12 text-center sticky-col">#</th>
                                <th>Nama File Dataset</th>
                                <th>Ukuran File</th>
                                <th>Waktu Terakhir Diunggah</th>
                                <th>Status Pemetaan</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($datasets)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-slate-400">
                                        <div class="max-w-xs mx-auto space-y-2">
                                            <p class="font-bold text-slate-600 text-sm">Belum Ada File Dataset</p>
                                            <p class="text-xs text-slate-400">Unggah file Excel untuk mulai mengelola dan memetakan data kependudukan.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($datasets as $idx => $file): ?>
                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                        <td class="text-center font-mono text-xs text-slate-400 font-bold sticky-col">
                                            <?= $idx + 1 ?>
                                        </td>
                                        <td class="font-semibold text-xs text-slate-900">
                                            <div class="flex items-center gap-2">
                                                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zM6 20V4h7v5h5v11H6z"/></svg>
                                                <span class="truncate max-w-xs font-mono font-bold" title="<?= Sanitizer::e($file['filename']) ?>">
                                                    <?= Sanitizer::e($file['filename']) ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td class="font-mono text-xs text-slate-600">
                                            <?= Format::fileSize((int)($file['size'] * 1024)) ?>
                                        </td>
                                        <td class="text-xs text-slate-600">
                                            <?= Format::displayDateTime($file['mtime']) ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($file['config_custom'])): ?>
                                                <span class="badge bg-emerald-100 text-emerald-900 border border-emerald-300 font-bold text-[10px]">
                                                    ⚡ Kustom Tersimpan
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-slate-100 text-slate-700 border border-slate-200 font-medium text-[10px]">
                                                    ✨ Otomatis
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                <a href="detail_dataset.php?file=<?= urlencode($file['filename']) ?>" class="btn btn-secondary text-xs py-1 px-2.5 font-bold text-emerald-800 border-emerald-300 hover:bg-emerald-50">
                                                    Detail & Sinkron
                                                </a>
                                                <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus dataset ini?');" class="inline">
                                                    <?= Security::renderCsrfInput() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="filename" value="<?= Sanitizer::e($file['filename']) ?>">
                                                    <button type="submit" class="btn btn-secondary text-xs py-1 px-2 text-rose-600 hover:bg-rose-50 border-rose-200">
                                                        ✕
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- COLLAPSIBLE ADD RESIDENT ANTI-DUPLICATE FORM (MODAL) -->
            <div id="modal-add-resident" class="hidden bg-white rounded-2xl shadow-xl border border-emerald-300 p-6 fade-in space-y-4">
                <div class="flex items-center justify-between border-b border-emerald-100 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-emerald-100 text-emerald-900 rounded-xl">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                        </div>
                        <div>
                            <h3 class="text-base font-black text-emerald-950">Form Tambah Warga Baru (Anti-Duplikat)</h3>
                            <p class="text-xs text-slate-500 font-semibold">Sistem memeriksa NIK ganda, relasi No. KK, dan kesamaan nama secara real-time.</p>
                        </div>
                    </div>
                    <button type="button" onclick="document.getElementById('modal-add-resident').classList.add('hidden')" class="btn btn-secondary text-xs font-bold py-1.5 px-3">
                        ✕ Tutup
                    </button>
                </div>

                <form method="POST" class="space-y-4">
                    <?= Security::renderCsrfInput() ?>
                    <input type="hidden" name="action" value="add_resident">
                    <input type="hidden" name="jumlah_jiwa" value="1">

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                        <div class="form-group">
                            <label class="form-label text-xs font-bold">No. Urut (Otomatis)</label>
                            <input type="number" name="no_urut" value="<?= $nextNoUrut ?>" class="form-control text-xs bg-slate-100 font-bold text-slate-900" readonly>
                        </div>
                        <div class="form-group">
                            <label class="form-label text-xs font-bold text-rose-700">No NIK (16 Digit - Wajib Unik)</label>
                            <input type="text" name="no_nik" placeholder="Contoh: 520101..." class="form-control text-xs font-mono font-bold text-slate-900 border-emerald-400" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label text-xs font-bold">No. KK (16 Digit)</label>
                            <input type="text" name="no_kk" placeholder="Contoh: 520101..." class="form-control text-xs font-mono font-bold text-slate-900">
                        </div>
                        <div class="form-group">
                            <label class="form-label text-xs font-bold">Nama Lengkap</label>
                            <input type="text" name="nama" placeholder="Nama Lengkap Warga" class="form-control text-xs font-bold text-slate-900" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label text-xs font-bold">Tanggal Lahir</label>
                            <input type="date" name="tgl_lahir" class="form-control text-xs font-semibold text-slate-900">
                        </div>
                        <div class="form-group">
                            <label class="form-label text-xs font-bold">Umur (Tahun)</label>
                            <input type="number" name="umur" placeholder="Contoh: 35" class="form-control text-xs font-semibold text-slate-900">
                        </div>
                        <div class="form-group">
                            <label class="form-label text-xs font-bold">Status Hubungan Keluarga</label>
                            <select name="status_dalam_keluarga" class="form-select text-xs font-bold text-slate-900">
                                <option value="KEPALA KELUARGA">KEPALA KELUARGA</option>
                                <option value="ISTRI">ISTRI</option>
                                <option value="ANAK">ANAK</option>
                                <option value="FAMILI LAIN">FAMILI LAIN</option>
                                <option value="CUCU">CUCU</option>
                                <option value="ORANGTUA">ORANGTUA</option>
                                <option value="LAINNYA">LAINNYA</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label text-xs font-bold">Jenis Kelamin</label>
                            <select name="jenis_kelamin" class="form-select text-xs font-bold text-slate-900">
                                <option value="Laki-laki">Laki-laki</option>
                                <option value="Perempuan">Perempuan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label text-xs font-bold">Pekerjaan</label>
                            <input type="text" name="pekerjaan" placeholder="Contoh: PETANI / WIRASWASTA" class="form-control text-xs text-slate-900">
                        </div>
                        <div class="form-group">
                            <label class="form-label text-xs font-bold">Dusun</label>
                            <input type="text" name="dusun" placeholder="Nama Dusun" class="form-control text-xs text-slate-900">
                        </div>
                        <div class="form-group">
                            <label class="form-label text-xs font-bold">Desa</label>
                            <input type="text" name="desa" value="GEGERUNG" class="form-control text-xs font-semibold text-slate-900">
                        </div>
                        <div class="form-group">
                            <label class="form-label text-xs font-bold">Kecamatan</label>
                            <input type="text" name="kecamatan" value="LINGSAR" class="form-control text-xs font-semibold text-slate-900">
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-3 border-t border-slate-100">
                        <button type="submit" class="btn btn-primary text-xs font-bold py-2.5 px-4 flex items-center gap-2 shadow-xs">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                            <span>Simpan Data Warga Baru</span>
                        </button>
                        <button type="button" onclick="document.getElementById('modal-add-resident').classList.add('hidden')" class="btn btn-secondary text-xs py-2.5 px-4">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
function openAndScrollToAddResident() {
    const modal = document.getElementById('modal-add-resident');
    if (!modal) return;
    
    // Tampilkan modal form
    modal.classList.remove('hidden');
    
    // Smooth scroll langsung turun mengarahkan ke form input
    modal.scrollIntoView({ behavior: 'smooth', block: 'start' });
    
    // Fokuskan kursor pada input field NIK
    setTimeout(function() {
        const nikInput = modal.querySelector('input[name="no_nik"]');
        if (nikInput) {
            nikInput.focus();
        }
    }, 450);
}
</script>

<?php require APP_ROOT . '/views/layouts/footer.php'; ?>
