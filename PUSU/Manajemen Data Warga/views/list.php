<?php

use App\Helpers\Sanitizer;
use App\Helpers\Security;

$pageTitle = "Data Penduduk & Statistik Database - DataHub";
$headerTitle = "Data Penduduk Database";
$headerSubtitle = "Kelola data warga, informasi statistik kolom, serta filter tingkat lanjut";

require APP_ROOT . '/views/layouts/header.php';
require APP_ROOT . '/views/components/sidebar.php';
?>

<div class="app-wrapper">
    <?php require APP_ROOT . '/views/components/navbar.php'; ?>

    <main class="main-content">
        <div class="container-xl space-y-6">

            <!-- Header Action Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-slate-200 pb-4 gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">Data Penduduk & Statistik Database</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola data, informasi statistik kolom, serta filter tingkat lanjut</p>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="toggleAddForm()" class="btn btn-primary text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Tambah Data Baru
                    </button>
                    <!-- Hapus Semua Data Button -->
                    <a href="?action=delete_all&confirm=yes" onclick="return confirmDeleteAll();" class="btn btn-danger text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        Hapus Semua Data
                    </a>
                </div>
            </div>

            <!-- Alerts (Red / Yellow / Green) -->
            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-danger fade-in flex items-start justify-between gap-3 p-4 rounded-xl">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-5 h-5 text-rose-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <div class="text-xs font-semibold leading-relaxed"><?= $errorMessage ?></div>
                    </div>
                    <button type="button" onclick="this.closest('.alert').remove()" class="text-slate-400 hover:text-slate-700 text-sm font-black p-0.5 rounded transition-colors shrink-0" title="Tutup Notifikasi">
                        ✕
                    </button>
                </div>
                <script>document.addEventListener('DOMContentLoaded', function() { if (typeof AppToast !== 'undefined') AppToast.show(<?= json_encode($errorMessage) ?>, 'red', 7000); });</script>
            <?php endif; ?>
            <?php if (!empty($warningMessage)): ?>
                <div class="alert bg-amber-50 border border-amber-300 text-amber-950 fade-in flex items-start justify-between gap-3 p-4 rounded-xl">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-5 h-5 text-amber-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        <div class="text-xs font-semibold leading-relaxed"><?= $warningMessage ?></div>
                    </div>
                    <button type="button" onclick="this.closest('.alert').remove()" class="text-slate-400 hover:text-slate-700 text-sm font-black p-0.5 rounded transition-colors shrink-0" title="Tutup Notifikasi">
                        ✕
                    </button>
                </div>
                <script>document.addEventListener('DOMContentLoaded', function() { if (typeof AppToast !== 'undefined') AppToast.show(<?= json_encode($warningMessage) ?>, 'yellow', 7000); });</script>
            <?php endif; ?>
            <?php if (!empty($successMessage)): ?>
                <div class="alert alert-success fade-in flex items-start justify-between gap-3 p-4 rounded-xl">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-5 h-5 text-emerald-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <div class="text-xs font-semibold leading-relaxed"><?= $successMessage ?></div>
                    </div>
                    <button type="button" onclick="this.closest('.alert').remove()" class="text-slate-400 hover:text-slate-700 text-sm font-black p-0.5 rounded transition-colors shrink-0" title="Tutup Notifikasi">
                        ✕
                    </button>
                </div>
                <script>document.addEventListener('DOMContentLoaded', function() { if (typeof AppToast !== 'undefined') AppToast.show(<?= json_encode($successMessage) ?>, 'green', 7000); });</script>
            <?php endif; ?>

            <!-- STATS SUMMARY CARDS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon stat-icon-blue">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </div>
                    <div>
                        <p class="stat-title">Total Penduduk & KK</p>
                        <p class="stat-value"><?= number_format($overallStats['total_record']) ?> <span class="text-xs font-normal text-slate-500">Jiwa</span></p>
                        <p class="text-xs text-slate-500"><?= number_format($overallStats['total_kk']) ?> No. Keluarga (KK)</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-purple">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </div>
                    <div>
                        <p class="stat-title">Jenis Kelamin</p>
                        <div class="text-xs font-medium text-slate-700 mt-1 space-y-0.5">
                            <p><span class="font-bold text-blue-600"><?= number_format($overallStats['total_laki']) ?></span> Laki-laki</p>
                            <p><span class="font-bold text-pink-600"><?= number_format($overallStats['total_perempuan']) ?></span> Perempuan</p>
                        </div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-emerald">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    </div>
                    <div>
                        <p class="stat-title">Cakupan Wilayah</p>
                        <p class="text-sm font-bold text-slate-800 mt-1">Desa Gegerung</p>
                        <p class="text-xs text-slate-500">Kec. Lingsar, Lombok Barat</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-amber">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                    </div>
                    <div>
                        <p class="stat-title">Hasil Pencarian</p>
                        <p class="stat-value"><?= number_format($totalRows) ?> <span class="text-xs font-normal text-slate-500">Record</span></p>
                        <p class="text-xs text-slate-500">Dari total <?= number_format($overallStats['total_record']) ?> data</p>
                    </div>
                </div>
            </div>

            <!-- ADD NEW RESIDENT FORM PANEL -->
            <div id="addFormPanel" class="hidden bg-emerald-50 border border-emerald-200 rounded-xl p-6 shadow-sm fade-in">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-base font-bold text-emerald-900">Form Tambah Data Penduduk Baru</h2>
                    <button onclick="toggleAddForm()" class="text-xs text-emerald-700 hover:underline font-semibold">Tutup Form</button>
                </div>
                <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    <?= Security::renderCsrfInput() ?>
                    <input type="hidden" name="action" value="add">
                    <?php foreach ($dbFieldOrder as $field): ?>
                        <?php if ($field === 'jumlah_jiwa'): ?>
                            <input type="hidden" id="add_jumlah_jiwa" name="<?= $field ?>" value="1">
                            <?php continue; ?>
                        <?php endif; ?>
                        <div class="form-group">
                            <label class="form-label"><?= Sanitizer::e(str_replace('_', ' ', $field)) ?></label>
                            <?php if ($field === 'no_urut'): ?>
                                <input type="number" name="<?= $field ?>" value="<?= $nextNoUrut ?>" readonly class="form-control bg-slate-100 font-semibold cursor-not-allowed">
                            <?php elseif ($field === 'jenis_kelamin'): ?>
                                <select name="<?= $field ?>" class="form-select">
                                    <option value="Laki-laki">Laki-laki</option>
                                    <option value="Perempuan">Perempuan</option>
                                </select>
                            <?php elseif ($field === 'status_dalam_keluarga'): ?>
                                <select name="<?= $field ?>" class="form-select">
                                    <option value="KEPALA KELUARGA">KEPALA KELUARGA</option>
                                    <option value="ISTRI">ISTRI</option>
                                    <option value="ANAK">ANAK</option>
                                    <option value="LAINNYA">LAINNYA</option>
                                </select>
                            <?php elseif ($field === 'agama'): ?>
                                <select name="<?= $field ?>" class="form-select">
                                    <option value="ISLAM">ISLAM</option>
                                    <option value="KRISTEN">KRISTEN</option>
                                    <option value="KATHOLIK">KATHOLIK</option>
                                    <option value="HINDU">HINDU</option>
                                    <option value="BUDDHA">BUDDHA</option>
                                    <option value="KHONGHUCU">KHONGHUCU</option>
                                    <option value="LAINNYA">LAINNYA</option>
                                </select>
                            <?php elseif ($field === 'pendidikan'): ?>
                                <select name="<?= $field ?>" class="form-select">
                                    <option value="TIDAK/BELUM SEKOLAH">TIDAK/BELUM SEKOLAH</option>
                                    <option value="SD/SEDERAJAT">SD/SEDERAJAT</option>
                                    <option value="SLTP/SEDERAJAT">SLTP/SEDERAJAT</option>
                                    <option value="SLTA/SEDERAJAT">SLTA/SEDERAJAT</option>
                                    <option value="DIPLOMA I / II">DIPLOMA I / II</option>
                                    <option value="AKADEMI/ DIPLOMA III/S. MUDA">AKADEMI/ DIPLOMA III/S. MUDA</option>
                                    <option value="DIPLOMA IV/ STRATA I">DIPLOMA IV/ STRATA I</option>
                                    <option value="STRATA II">STRATA II</option>
                                    <option value="STRATA III">STRATA III</option>
                                    <option value="LAINNYA">LAINNYA</option>
                                </select>
                            <?php elseif ($field === 'golongan_darah'): ?>
                                <select name="<?= $field ?>" class="form-select">
                                    <option value="-">-</option>
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="AB">AB</option>
                                    <option value="O">O</option>
                                    <option value="A+">A+</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B-">B-</option>
                                    <option value="AB+">AB+</option>
                                    <option value="AB-">AB-</option>
                                    <option value="O+">O+</option>
                                    <option value="O-">O-</option>
                                </select>
                            <?php elseif ($field === 'status_perkawinan'): ?>
                                <select name="<?= $field ?>" class="form-select">
                                    <option value="BELUM KAWIN">BELUM KAWIN</option>
                                    <option value="KAWIN">KAWIN</option>
                                    <option value="CERAI HIDUP">CERAI HIDUP</option>
                                    <option value="CERAI MATI">CERAI MATI</option>
                                </select>
                            <?php elseif ($field === 'tanggal_perkawinan'): ?>
                                <input type="date" name="<?= $field ?>" class="form-control">
                            <?php elseif ($field === 'kewarganegaraan'): ?>
                                <input type="text" name="<?= $field ?>" value="WNI" class="form-control">
                            <?php elseif ($field === 'tgl_lahir'): ?>
                                <input type="date" id="add_tgl_lahir" name="<?= $field ?>" class="form-control">
                            <?php elseif ($field === 'umur'): ?>
                                <input type="number" id="add_umur" name="<?= $field ?>" placeholder="Otomatis / Isi Umur" class="form-control font-semibold">
                            <?php elseif ($field === 'no_kk'): ?>
                                <input type="text" id="add_no_kk" name="<?= $field ?>" oninput="cekJumlahJiwa(this.value)" placeholder="Masukkan No KK" class="form-control">
                            <?php elseif ($field === 'kecamatan'): ?>
                                <input type="text" name="<?= $field ?>" value="LINGSAR" class="form-control">
                            <?php elseif ($field === 'desa'): ?>
                                <input type="text" name="<?= $field ?>" value="GEGERUNG" class="form-control">
                            <?php else: ?>
                                <input type="text" name="<?= $field ?>" placeholder="Masukkan <?= Sanitizer::e(str_replace('_', ' ', $field)) ?>" class="form-control">
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <div class="col-span-full flex items-center gap-3 mt-2">
                        <button type="submit" class="btn btn-primary text-xs">Simpan Data Baru</button>
                        <button type="button" onclick="toggleAddForm()" class="btn btn-secondary text-xs">Batal</button>
                    </div>
                </form>
            </div>

            <!-- EDIT RESIDENT FORM PANEL -->
            <?php if ($editData): ?>
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-6 shadow-sm fade-in">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-base font-bold text-blue-900">Edit Data Penduduk (ID: <?= $editData['id'] ?>)</h2>
                        <a href="list.php" class="text-xs text-blue-600 hover:underline font-semibold">Tutup Form Edit</a>
                    </div>
                    <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                        <?= Security::renderCsrfInput() ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                        <?php foreach ($dbFieldOrder as $field): ?>
                            <?php if ($field === 'jumlah_jiwa'): ?>
                                <input type="hidden" name="<?= $field ?>" value="<?= Sanitizer::e($editData[$field] ?? '1') ?>">
                                <?php continue; ?>
                            <?php endif; ?>
                            <div class="form-group">
                                <label class="form-label"><?= Sanitizer::e(str_replace('_', ' ', $field)) ?></label>
                                <?php if ($field === 'no_urut'): ?>
                                    <input type="number" name="<?= $field ?>" value="<?= Sanitizer::e($editData[$field] ?? '') ?>" readonly class="form-control bg-slate-100 font-semibold cursor-not-allowed">
                                <?php elseif ($field === 'jenis_kelamin'): ?>
                                    <select name="<?= $field ?>" class="form-select">
                                        <option value="Laki-laki" <?= ($editData[$field] ?? '') === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                                        <option value="Perempuan" <?= ($editData[$field] ?? '') === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                                    </select>
                                <?php elseif ($field === 'status_dalam_keluarga'): ?>
                                    <?php $currentStatus = strtoupper($editData[$field] ?? ''); ?>
                                    <select name="<?= $field ?>" class="form-select">
                                        <option value="KEPALA KELUARGA" <?= $currentStatus === 'KEPALA KELUARGA' ? 'selected' : '' ?>>KEPALA KELUARGA</option>
                                        <option value="ISTRI" <?= $currentStatus === 'ISTRI' ? 'selected' : '' ?>>ISTRI</option>
                                        <option value="ANAK" <?= $currentStatus === 'ANAK' ? 'selected' : '' ?>>ANAK</option>
                                        <option value="LAINNYA" <?= !in_array($currentStatus, ['KEPALA KELUARGA', 'ISTRI', 'ANAK']) ? 'selected' : '' ?>>LAINNYA</option>
                                    </select>
                                <?php elseif ($field === 'agama'): ?>
                                    <?php $currAgama = strtoupper($editData[$field] ?? ''); ?>
                                    <select name="<?= $field ?>" class="form-select">
                                        <?php foreach (['ISLAM', 'KRISTEN', 'KATHOLIK', 'HINDU', 'BUDDHA', 'KHONGHUCU', 'LAINNYA'] as $optAgama): ?>
                                            <option value="<?= $optAgama ?>" <?= $currAgama === $optAgama ? 'selected' : '' ?>><?= $optAgama ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($field === 'pendidikan'): ?>
                                    <?php $currPddk = strtoupper($editData[$field] ?? ''); ?>
                                    <select name="<?= $field ?>" class="form-select">
                                        <?php foreach (['TIDAK/BELUM SEKOLAH', 'SD/SEDERAJAT', 'SLTP/SEDERAJAT', 'SLTA/SEDERAJAT', 'DIPLOMA I / II', 'AKADEMI/ DIPLOMA III/S. MUDA', 'DIPLOMA IV/ STRATA I', 'STRATA II', 'STRATA III', 'LAINNYA'] as $optPddk): ?>
                                            <option value="<?= $optPddk ?>" <?= $currPddk === $optPddk ? 'selected' : '' ?>><?= $optPddk ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($field === 'golongan_darah'): ?>
                                    <?php $currGol = strtoupper($editData[$field] ?? ''); ?>
                                    <select name="<?= $field ?>" class="form-select">
                                        <?php foreach (['-', 'A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $optGol): ?>
                                            <option value="<?= $optGol ?>" <?= $currGol === $optGol ? 'selected' : '' ?>><?= $optGol ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($field === 'status_perkawinan'): ?>
                                    <?php $currKawin = strtoupper($editData[$field] ?? ''); ?>
                                    <select name="<?= $field ?>" class="form-select">
                                        <?php foreach (['BELUM KAWIN', 'KAWIN', 'CERAI HIDUP', 'CERAI MATI'] as $optKawin): ?>
                                            <option value="<?= $optKawin ?>" <?= $currKawin === $optKawin ? 'selected' : '' ?>><?= $optKawin ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($field === 'tanggal_perkawinan'): ?>
                                    <input type="date" name="<?= $field ?>" value="<?= Sanitizer::e($editData[$field] ?? '') ?>" class="form-control">
                                <?php elseif ($field === 'kewarganegaraan'): ?>
                                    <input type="text" name="<?= $field ?>" value="<?= Sanitizer::e($editData[$field] ?? 'WNI') ?>" class="form-control">
                                <?php elseif ($field === 'tgl_lahir'): ?>
                                    <input type="date" id="edit_tgl_lahir" name="<?= $field ?>" min="1900-01-01" max="<?= date('Y-m-d') ?>" value="<?= Sanitizer::e($editData[$field] ?? '') ?>" onchange="hitungUmurEdit()" class="form-control">
                                <?php elseif ($field === 'umur'): ?>
                                    <input type="number" id="edit_umur" name="<?= $field ?>" value="<?= Sanitizer::e($editData[$field] ?? '') ?>" readonly class="form-control bg-slate-100 cursor-not-allowed">
                                <?php else: ?>
                                    <input type="text" name="<?= $field ?>" value="<?= Sanitizer::e($editData[$field] ?? '') ?>" class="form-control">
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <div class="col-span-full flex items-center gap-3 mt-2">
                            <button type="submit" class="btn btn-primary text-xs">Simpan Perubahan</button>
                            <a href="list.php" class="btn btn-secondary text-xs">Batal</a>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <!-- ADVANCED FILTER & SEARCH PANEL -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                <form method="GET" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                        <!-- General Search -->
                        <div class="lg:col-span-2 form-group">
                            <label class="form-label">Pencarian Universal</label>
                            <input type="text" name="q" value="<?= Sanitizer::e($filters['search']) ?>" placeholder="Nama, NIK, No KK..." class="form-control px-3.5">
                        </div>
                        <!-- Gender Filter -->
                        <div class="form-group">
                            <label class="form-label">Jenis Kelamin</label>
                            <select name="filter_jenis_kelamin" class="form-select">
                                <option value="">-- Semua --</option>
                                <?php foreach ($listJenisKelamin as $jk): ?>
                                    <option value="<?= Sanitizer::e($jk) ?>" <?= $filters['jenis_kelamin'] === $jk ? 'selected' : '' ?>><?= Sanitizer::e($jk) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <!-- Dusun Filter -->
                        <div class="form-group">
                            <label class="form-label">Dusun</label>
                            <select name="filter_dusun" class="form-select">
                                <option value="">-- Semua --</option>
                                <?php foreach ($listDusun as $dsn): ?>
                                    <option value="<?= Sanitizer::e($dsn) ?>" <?= $filters['dusun'] === $dsn ? 'selected' : '' ?>><?= Sanitizer::e($dsn) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <!-- Desa Filter -->
                        <div class="form-group">
                            <label class="form-label">Desa</label>
                            <select name="filter_desa" class="form-select">
                                <option value="">-- Semua --</option>
                                <?php foreach ($listDesa as $ds): ?>
                                    <option value="<?= Sanitizer::e($ds) ?>" <?= $filters['desa'] === $ds ? 'selected' : '' ?>><?= Sanitizer::e($ds) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <!-- Pekerjaan Filter -->
                        <div class="form-group">
                            <label class="form-label">Pekerjaan</label>
                            <select name="filter_pekerjaan" class="form-select">
                                <option value="">-- Semua --</option>
                                <?php foreach ($listPekerjaan as $pkj): ?>
                                    <option value="<?= Sanitizer::e($pkj) ?>" <?= $filters['pekerjaan'] === $pkj ? 'selected' : '' ?>><?= Sanitizer::e($pkj) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-3 border-t border-slate-100">
                        <div class="flex items-center gap-2">
                            <button type="submit" class="btn btn-primary text-xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                                Terapkan Filter
                            </button>
                            <?php if (!empty($filters['search']) || !empty($filters['jenis_kelamin']) || !empty($filters['dusun']) || !empty($filters['desa']) || !empty($filters['pekerjaan']) || !empty($filters['only_duplicates'])): ?>
                                <a href="list.php" class="btn btn-secondary text-xs">Reset Filter</a>
                            <?php endif; ?>

                            <!-- QUICK FILTER DUPLIKAT BUTTON -->
                            <?php
                            $isOnlyDup = !empty($filters['only_duplicates']);
                            $dupFilterQuery = $_GET;
                            if ($isOnlyDup) {
                                unset($dupFilterQuery['filter_duplicate'], $dupFilterQuery['page']);
                                $dupFilterUrl = 'list.php' . (!empty($dupFilterQuery) ? '?' . http_build_query($dupFilterQuery) : '');
                                $dupBtnClass = 'bg-rose-600 text-white font-black border-rose-700 shadow-md';
                                $dupBtnLabel = '✓ Menampilkan Hanya Data Duplikat (Reset Filter)';
                            } else {
                                $dupFilterQuery['filter_duplicate'] = '1';
                                $dupFilterQuery['page'] = 1;
                                $dupFilterUrl = 'list.php?' . http_build_query($dupFilterQuery);
                                $dupBtnClass = 'bg-amber-100 hover:bg-amber-200 text-amber-950 border-amber-300 font-extrabold';
                                $dupBtnLabel = '⚠️ Filter Data Duplikat Saja';
                            }
                            ?>
                            <a href="<?= $dupFilterUrl ?>" class="btn text-xs py-1.5 px-3 rounded-lg border transition-all flex items-center gap-1.5 <?= $dupBtnClass ?>">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                <?= $dupBtnLabel ?>
                            </a>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <!-- Toggle Option for Excel Export Coloring -->
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-slate-100 px-3 py-2 rounded-lg border border-slate-200 cursor-pointer transition-colors shadow-2xs">
                                <input type="checkbox" id="chk_export_highlight" name="highlight_duplicates" value="1" <?= $highlightDuplicates ? 'checked' : '' ?> onchange="syncExportUrl()" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span>Warnai Data Duplikat saat Export Excel</span>
                            </label>

                            <?php
                            $exportQueryParams = $_GET;
                            $exportQueryParams['highlight_duplicates'] = $highlightDuplicates ? '1' : '0';
                            $exportUrl = 'export.php?' . http_build_query($exportQueryParams);
                            ?>
                            <a id="btn_export_excel" href="<?= $exportUrl ?>" download onclick="if(window.AppUtils) AppUtils.hideLoading();" class="btn btn-secondary text-xs text-emerald-700 border-emerald-300 hover:bg-emerald-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                Export Excel Sesuai Filter
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <script>
            function syncExportUrl() {
                const chk = document.getElementById('chk_export_highlight');
                const btn = document.getElementById('btn_export_excel');
                if (!btn || !chk) return;
                try {
                    let url = new URL(btn.href, window.location.origin);
                    url.searchParams.set('highlight_duplicates', chk.checked ? '1' : '0');
                    btn.href = url.pathname + url.search;
                } catch(e) {
                    console.error(e);
                }
            }
            </script>

            <!-- LEGEND DATA DUPLIKAT -->
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 bg-white rounded-xl border border-slate-200 shadow-2xs text-xs">
                <div class="flex flex-wrap items-center gap-2 font-medium text-slate-700">
                    <span class="font-bold text-slate-900 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Pewarnaan Data Duplikat / Sama:
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-black" style="background-color: #fecdd3 !important; color: #881337 !important; border: 1px solid #fda4af !important;">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background-color: #e11d48; display: inline-block;"></span> NIK Duplikat (Merah)
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-black" style="background-color: #a7f3d0 !important; color: #022c22 !important; border: 1px solid #6ee7b7 !important;">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background-color: #059669; display: inline-block;"></span> No KK Sama / >1 Warga (Hijau)
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-black" style="background-color: #fde68a !important; color: #451a03 !important; border: 1px solid #fcd34d !important;">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background-color: #d97706; display: inline-block;"></span> Nama Sama (Kuning)
                    </span>
                </div>
                <div class="text-[11px] text-slate-500 italic font-semibold">
                    *Tersedia total <?= count($duplicateMaps['nik']) ?> NIK duplikat, <?= count($duplicateMaps['kk']) ?> KK ganda, dan <?= count($duplicateMaps['nama']) ?> nama sama
                </div>
            </div>

            <!-- MAIN DATA TABLE -->
            <div class="table-container">
                <?php if (empty($dataPenduduk)): ?>
                    <div class="p-12 text-center text-slate-500">
                        <svg class="w-12 h-12 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                        <p class="font-medium text-slate-700">Data tidak ditemukan</p>
                        <p class="text-xs text-slate-400 mt-1">Belum ada data di database atau filter yang Anda pilih tidak cocok.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="excel-table">
                            <thead>
                                <tr>
                                    <th class="px-4 py-3 sticky-col">#</th>
                                    <th class="px-4 py-3 text-center">Aksi</th>
                                    <?php foreach ($dbFieldOrder as $field): ?>
                                        <th class="px-4 py-3"><?= Sanitizer::e(strtoupper(str_replace('_', ' ', $field))) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dataPenduduk as $index => $row): ?>
                                    <?php
                                    $rowNikTrim  = !empty($row['no_nik']) ? trim((string)$row['no_nik']) : '';
                                    $rowKkTrim   = !empty($row['no_kk']) ? trim((string)$row['no_kk']) : '';
                                    $rowNamaTrim = !empty($row['nama']) ? mb_strtolower(trim((string)$row['nama'])) : '';

                                    $hasNikDup  = ($rowNikTrim !== '' && isset($duplicateMaps['nik'][$rowNikTrim]));
                                    $hasKkDup   = ($rowKkTrim !== '' && isset($duplicateMaps['kk'][$rowKkTrim]));
                                    $hasNamaDup = ($rowNamaTrim !== '' && isset($duplicateMaps['nama'][$rowNamaTrim]));

                                    $trAttr = '';
                                    if ($hasNikDup) {
                                        $trAttr = 'style="border-left: 5px solid #e11d48 !important; background-color: #fff1f2 !important;"';
                                    } elseif ($hasKkDup) {
                                        $trAttr = 'style="border-left: 5px solid #059669 !important; background-color: #ecfdf5 !important;"';
                                    } elseif ($hasNamaDup) {
                                        $trAttr = 'style="border-left: 5px solid #d97706 !important; background-color: #fffbeb !important;"';
                                    }
                                    ?>
                                    <tr <?= $trAttr ?>>
                                        <td class="px-4 py-3 sticky-col font-mono text-slate-500">
                                            <?= $offset + $index + 1 ?>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <div class="flex items-center justify-center gap-1.5">
                                                <a href="?action=edit&id=<?= $row['id'] ?><?= !empty($_SERVER['QUERY_STRING']) ? '&' . $_SERVER['QUERY_STRING'] : '' ?>" class="btn btn-secondary text-[11px] py-1 px-2">
                                                    Edit
                                                </a>
                                                <a href="?action=delete&id=<?= $row['id'] ?><?= !empty($_SERVER['QUERY_STRING']) ? '&' . $_SERVER['QUERY_STRING'] : '' ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus data atas nama <?= Sanitizer::e($row['nama']) ?>?');" class="btn btn-danger text-[11px] py-1 px-2">
                                                    Hapus
                                                </a>
                                            </div>
                                        </td>
                                        <?php foreach ($dbFieldOrder as $field): ?>
                                            <?php
                                            $val = $row[$field] ?? null;
                                            $strVal = $val !== null ? (string)$val : '';
                                            $trimmedVal = trim($strVal);
                                            
                                            $isNikDup  = ($field === 'no_nik' && $trimmedVal !== '' && isset($duplicateMaps['nik'][$trimmedVal]));
                                            $isKkDup   = ($field === 'no_kk' && $trimmedVal !== '' && isset($duplicateMaps['kk'][$trimmedVal]));
                                            $isNamaDup = ($field === 'nama' && $trimmedVal !== '' && isset($duplicateMaps['nama'][mb_strtolower($trimmedVal)]));

                                            $tdStyle = '';
                                            if ($isNikDup) {
                                                $tdStyle = 'style="background-color: #fecdd3 !important; color: #881337 !important; font-weight: 800;"';
                                            } elseif ($isKkDup) {
                                                $tdStyle = 'style="background-color: #d1fae5 !important; color: #064e3b !important; font-weight: 800;"';
                                            } elseif ($isNamaDup) {
                                                $tdStyle = 'style="background-color: #fef3c7 !important; color: #78350f !important; font-weight: 800;"';
                                            }
                                            ?>
                                            <td class="px-4 py-3 font-medium" <?= $tdStyle ?>>
                                                <?php
                                                if ($isNikDup) {
                                                    echo '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-black shadow-xs" style="background-color: #fda4af !important; color: #4c0519 !important; border: 1px solid #e11d48 !important;" title="NIK Duplikat di Database">'
                                                        . '<span style="width: 7px; height: 7px; border-radius: 50%; background-color: #e11d48; display: inline-block;"></span>'
                                                        . Sanitizer::e($strVal)
                                                        . '</span>';
                                                } elseif ($isKkDup) {
                                                    echo '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-black shadow-xs" style="background-color: #a7f3d0 !important; color: #022c22 !important; border: 1px solid #10b981 !important;" title="No KK Sama / >1 Warga">'
                                                        . '<span style="width: 7px; height: 7px; border-radius: 50%; background-color: #059669; display: inline-block;"></span>'
                                                        . Sanitizer::e($strVal)
                                                        . '</span>';
                                                } elseif ($isNamaDup) {
                                                    echo '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-black shadow-xs" style="background-color: #fde68a !important; color: #451a03 !important; border: 1px solid #f59e0b !important;" title="Nama Sama di Database">'
                                                        . '<span style="width: 7px; height: 7px; border-radius: 50%; background-color: #d97706; display: inline-block;"></span>'
                                                        . Sanitizer::e($strVal)
                                                        . '</span>';
                                                } elseif ($field === 'jenis_kelamin' && !empty($strVal)) {
                                                    $badgeClass = $strVal === 'Laki-laki' ? 'badge-info' : 'badge-purple';
                                                    echo '<span class="badge ' . $badgeClass . '">' . Sanitizer::e($strVal) . '</span>';
                                                } elseif ($strVal !== '') {
                                                    echo Sanitizer::e($strVal);
                                                } else {
                                                    echo '<span class="text-slate-300">-</span>';
                                                }
                                                ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- PAGINATION BAR & DIRECT PAGE JUMPER -->
                    <?php
                    $queryPagination = $_GET;
                    unset($queryPagination['page']);
                    $baseQueryString = !empty($queryPagination) ? '&' . http_build_query($queryPagination) : '';
                    ?>
                    <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex flex-col lg:flex-row items-center justify-between gap-4">
                        <!-- Record Range & Limit Info -->
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600 font-medium">
                            <div>
                                Menampilkan <strong class="text-slate-950 font-bold"><?= number_format($startRow) ?></strong> - <strong class="text-slate-950 font-bold"><?= number_format($endRow) ?></strong> dari <strong class="text-emerald-800 font-black"><?= number_format($totalRows) ?></strong> Total Data
                            </div>
                            <div class="flex items-center gap-1.5 border-l border-slate-200 pl-3">
                                <span>Tampilkan:</span>
                                <select onchange="location = this.value;" class="form-select py-1 px-2 text-xs font-bold text-slate-800 rounded bg-white border-slate-300 cursor-pointer shadow-2xs">
                                    <?php foreach ([10, 25, 50, 100, 500, 10000] as $limOpt): ?>
                                        <?php 
                                            $optLabel = $limOpt === 10000 ? "Semua ({$totalRows} Data)" : "{$limOpt} Data / Hal";
                                            $limQuery = $_GET;
                                            $limQuery['limit'] = $limOpt;
                                            $limQuery['page'] = 1;
                                            $limUrl = '?' . http_build_query($limQuery);
                                        ?>
                                        <option value="<?= $limUrl ?>" <?= $limit == $limOpt ? 'selected' : '' ?>><?= $optLabel ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Page Jumper & Numbered Buttons -->
                        <div class="flex flex-wrap items-center gap-2">
                            <!-- Direct Page Jumper Dropdown -->
                            <?php if ($totalPages > 1): ?>
                                <div class="flex items-center gap-1 text-xs text-slate-500 mr-2">
                                    <span>Lompat ke:</span>
                                    <select onchange="location = this.value;" class="form-select py-1 px-2 text-xs font-extrabold text-blue-900 bg-blue-50 border-blue-200 rounded cursor-pointer shadow-2xs">
                                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                            <option value="?page=<?= $p ?><?= $baseQueryString ?>" <?= $p == $page ? 'selected' : '' ?>>
                                                Hal <?= $p ?> dari <?= $totalPages ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            <?php endif; ?>

                            <!-- Navigation Buttons -->
                            <div class="inline-flex rounded-lg shadow-2xs">
                                <?php if ($page > 1): ?>
                                    <a href="?page=1<?= $baseQueryString ?>" class="btn btn-secondary text-xs rounded-r-none border-r-0" title="Halaman Pertama">« Awal</a>
                                    <a href="?page=<?= $page - 1 ?><?= $baseQueryString ?>" class="btn btn-secondary text-xs rounded-none">‹ Prev</a>
                                <?php else: ?>
                                    <span class="btn btn-secondary text-xs rounded-r-none border-r-0 opacity-40 cursor-not-allowed">« Awal</span>
                                    <span class="btn btn-secondary text-xs rounded-none opacity-40 cursor-not-allowed">‹ Prev</span>
                                <?php endif; ?>

                                <!-- Page Range Numbers -->
                                <?php
                                $startPage = max(1, $page - 2);
                                $endPage   = min($totalPages, $page + 2);
                                if ($startPage > 1) {
                                    echo '<span class="px-2.5 py-1 bg-white border border-slate-200 text-xs font-bold text-slate-400">...</span>';
                                }
                                for ($p = $startPage; $p <= $endPage; $p++):
                                    $activeClass = ($p == $page) ? 'bg-emerald-600 text-white font-black border-emerald-600' : 'bg-white text-slate-800 hover:bg-slate-100 border-slate-200 font-bold';
                                ?>
                                    <a href="?page=<?= $p ?><?= $baseQueryString ?>" class="px-3 py-1 text-xs border transition-colors <?= $activeClass ?>">
                                        <?= $p ?>
                                    </a>
                                <?php endfor; ?>
                                <?php if ($endPage < $totalPages): ?>
                                    <span class="px-2.5 py-1 bg-white border border-slate-200 text-xs font-bold text-slate-400">...</span>
                                <?php endif; ?>

                                <?php if ($page < $totalPages): ?>
                                    <a href="?page=<?= $page + 1 ?><?= $baseQueryString ?>" class="btn btn-secondary text-xs rounded-none border-l-0">Next ›</a>
                                    <a href="?page=<?= $totalPages ?><?= $baseQueryString ?>" class="btn btn-secondary text-xs rounded-l-none" title="Halaman Terakhir">Akhir »</a>
                                <?php else: ?>
                                    <span class="btn btn-secondary text-xs rounded-none border-l-0 opacity-40 cursor-not-allowed">Next ›</span>
                                    <span class="btn btn-secondary text-xs rounded-l-none opacity-40 cursor-not-allowed">Akhir »</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </main>
</div>

<?php require APP_ROOT . '/views/layouts/footer.php'; ?>
