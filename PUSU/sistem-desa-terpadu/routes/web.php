<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\JenisSuratController;
use App\Http\Controllers\Admin\KopSuratController;
use App\Http\Controllers\Admin\LaporanController as AdminLaporanController;
use App\Http\Controllers\Admin\PengajuanSuratController;
use App\Http\Controllers\Admin\PortalSettingController;
use App\Http\Controllers\Admin\TandaTanganController;
use App\Http\Controllers\Admin\TemplateSuratController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\MasyarakatLoginController;
use App\Http\Controllers\Auth\MasyarakatPinController;
use App\Http\Controllers\Auth\SsoLoginController;
use App\Http\Controllers\DataWarga\DashboardController as WargaDashboardController;
use App\Http\Controllers\DataWarga\DatasetController as WargaDatasetController;
use App\Http\Controllers\DataWarga\ExportController as WargaExportController;
use App\Http\Controllers\DataWarga\ResidentController as WargaResidentController;
use App\Http\Controllers\DataWarga\UploadController as WargaUploadController;
use App\Http\Controllers\KepalaDesa\DashboardController as KadesDashboardController;
use App\Http\Controllers\KepalaDesa\LaporanController as KadesLaporanController;
use App\Http\Controllers\KepalaDesa\PendudukController as KadesPendudukController;
use App\Http\Controllers\KepalaDesa\PersetujuanController as KadesPersetujuanController;
use App\Http\Controllers\KepalaDesa\TemplateSuratController as KadesTemplateSuratController;
use App\Http\Controllers\Masyarakat\PengajuanController;
use App\Http\Controllers\StorageFileController;
use App\Http\Controllers\VerifikasiSuratController;
use App\Models\PengajuanSurat;
use App\Models\PortalSetting;
use App\Models\TemplateSurat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ── Public Portal & Verifikasi QR ──
Route::get('/', function (\Illuminate\Http\Request $request) {
    if ($request->filled(['token', 'email', 'ts', 'sig'])) {
        return app(SsoLoginController::class)->login($request);
    }

    $portal = PortalSetting::getSettings();
    $layananTemplates = \Illuminate\Support\Facades\Schema::hasTable('template_surats')
        ? TemplateSurat::with('jenisSurat')
            ->where('status', 'Aktif')
            ->orderBy('id_template_surat')
            ->get()
        : collect();

    return view('welcome', compact('portal', 'layananTemplates'));
})->name('portal');

Route::get('/verifikasi/{kode}', [VerifikasiSuratController::class, 'show'])->name('verifikasi.surat');

// ── Fallback penyajian file storage/app/public jika symlink cPanel tidak aktif ──
Route::get('/storage/{path}', [StorageFileController::class, 'show'])
    ->where('path', '.*')
    ->name('storage.serve');

// ── SSO Handoff dari Portal SaaS (PESE) langsung ke Dashboard Admin ──
Route::get('/sso-login', [SsoLoginController::class, 'login'])->name('sso.login');

// ── Guest Authentication (Single Login Multi-Role: Warga, Admin, Staf Desa, Kepala Desa) ──
Route::middleware('guest:web,admin')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.post');

    // Alias URL lama diarahkan ke halaman login 1 pintu (/login)
    Route::get('/petugas', fn () => redirect()->route('login'))->name('landing.petugas');
    Route::get('/login/kades', fn () => redirect()->route('login'))->name('login.kades');
    Route::get('/login/masyarakat', [MasyarakatLoginController::class, 'showLoginForm'])->name('login.masyarakat');
    Route::post('/login/masyarakat', [MasyarakatLoginController::class, 'login'])->name('login.masyarakat.post');

    // Buat / Ubah PIN Masyarakat
    Route::get('/pin/verifikasi', [MasyarakatPinController::class, 'showVerifyIdentity'])->name('pin.verify-identity');
    Route::post('/pin/verifikasi', [MasyarakatPinController::class, 'verifyIdentity'])->name('pin.verify-identity.post');
    Route::get('/pin/buat', [MasyarakatPinController::class, 'showCreatePin'])->name('pin.create');
    Route::post('/pin/simpan', [MasyarakatPinController::class, 'savePin'])->name('pin.save');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth:web,admin')
    ->name('logout');

Route::post('/logout/masyarakat', [MasyarakatLoginController::class, 'logout'])
    ->middleware('auth:web,admin')
    ->name('logout.masyarakat');

// ── Dashboard & Pengajuan Surat Masyarakat ──
Route::get('/dashboard', function () {
    if (Auth::guard('admin')->check()) {
        return redirect()->route('admin.dashboard');
    }

    if (Auth::guard('web')->user()->role === 'kepala_desa') {
        return redirect()->route('kades.dashboard');
    }

    if (Auth::guard('web')->user()->role === 'staf_desa') {
        return redirect()->route('staf.dashboard');
    }

    Auth::shouldUse('web');
    $userId = Auth::guard('web')->id();
    $stats = [
        'total'     => PengajuanSurat::where('id_user', $userId)->count(),
        'disetujui' => PengajuanSurat::where('id_user', $userId)->where('status', 'Disetujui')->count(),
        'menunggu'  => PengajuanSurat::where('id_user', $userId)->where('status', 'Menunggu')->count(),
    ];

    return view('dashboard', compact('stats'));
})->middleware('auth:web,admin')->name('dashboard');

Route::middleware(['auth:web,admin', 'role:masyarakat'])->prefix('pengajuan')->name('pengajuan.')->group(function () {
    Route::get('/', [PengajuanController::class, 'index'])->name('index');
    Route::get('/create', [PengajuanController::class, 'create'])->name('create');
    Route::post('/', [PengajuanController::class, 'store'])->name('store');
    Route::get('/template/{jenisSuratId}', [PengajuanController::class, 'getTemplate'])->name('template');
    Route::get('/check/{jenisSuratId}', [PengajuanController::class, 'checkEligibility'])->name('check');
    Route::get('/{id}', [PengajuanController::class, 'show'])->name('show');
    Route::get('/{id}/edit', [PengajuanController::class, 'edit'])->name('edit');
    Route::put('/{id}', [PengajuanController::class, 'update'])->name('update');
});

// ── Panel Kepala Desa ──
Route::middleware(['auth:web,admin', 'role:kepala_desa'])->prefix('kepala-desa')->name('kades.')->group(function () {
    Route::get('/dashboard', [KadesDashboardController::class, 'index'])->name('dashboard');
    Route::get('/persetujuan', [KadesPersetujuanController::class, 'index'])->name('persetujuan.index');
    Route::get('/persetujuan/{id}', [KadesPersetujuanController::class, 'show'])->name('persetujuan.show');
    Route::patch('/persetujuan/{id}/setuju', [KadesPersetujuanController::class, 'setuju'])->name('persetujuan.setuju');
    Route::patch('/persetujuan/{id}/tolak', [KadesPersetujuanController::class, 'tolak'])->name('persetujuan.tolak');
    Route::get('/persetujuan/{id}/syarat/{index}', [KadesPersetujuanController::class, 'downloadSyarat'])->name('persetujuan.syarat.download');

    Route::get('/laporan', [KadesLaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/cetak', [KadesLaporanController::class, 'cetak'])->name('laporan.cetak');
    Route::get('/laporan/excel', [KadesLaporanController::class, 'eksporExcel'])->name('laporan.excel');

    // Data Penduduk (Read-Only + Export Excel seperti Admin)
    Route::get('/data-penduduk', [KadesPendudukController::class, 'index'])->name('warga.list');
    Route::get('/data-penduduk/export', [KadesPendudukController::class, 'export'])->name('warga.export');

    // Template Surat (Read-Only + Preview Dokumen seperti Admin)
    Route::get('/template-surat', [KadesTemplateSuratController::class, 'index'])->name('template_surat.index');
    Route::get('/template-surat/{id}', [KadesTemplateSuratController::class, 'show'])->name('template_surat.show');
});

// ── Panel Staf Desa (Pengelola Eksklusif Manajemen Data Warga) ──
Route::middleware(['auth:web,admin', 'role:staf_desa'])->prefix('staf-desa')->name('staf.')->group(function () {
    Route::get('/dashboard', [WargaDashboardController::class, 'index'])->name('dashboard');

    Route::prefix('warga')->name('warga.')->group(function () {
        Route::get('/', [WargaDashboardController::class, 'index'])->name('dashboard');
        Route::post('/', [WargaDashboardController::class, 'action'])->name('dashboard.action');

        Route::get('/data', [WargaResidentController::class, 'index'])->name('list');
        Route::post('/data', [WargaResidentController::class, 'action'])->name('list.action');
        Route::post('/data/{id}/pindah', [WargaResidentController::class, 'tandaiPindah'])->name('pindah');
        Route::patch('/data/{id}/batalkan-pindah', [WargaResidentController::class, 'batalkanPindah'])->name('batalkan-pindah');

        Route::get('/upload', [WargaUploadController::class, 'index'])->name('upload');
        Route::post('/upload', [WargaUploadController::class, 'store'])->name('upload.store');

        Route::get('/dataset', [WargaDatasetController::class, 'show'])->name('dataset');
        Route::post('/dataset', [WargaDatasetController::class, 'action'])->name('dataset.action');

        Route::get('/export', [WargaExportController::class, 'export'])->name('export');
    });

    // ── Master Surat (Pengelolaan Penuh oleh Staf Desa) ──
    Route::resource('jenis_surat', JenisSuratController::class)->except(['show']);

    Route::get('/template_surat', [TemplateSuratController::class, 'index'])->name('template_surat.index');
    Route::get('/template_surat/create', [TemplateSuratController::class, 'create'])->name('template_surat.create');
    Route::post('/template_surat', [TemplateSuratController::class, 'store'])->name('template_surat.store');
    Route::get('/template_surat/{id}/edit', [TemplateSuratController::class, 'edit'])->name('template_surat.edit');
    Route::patch('/template_surat/{id}', [TemplateSuratController::class, 'update'])->name('template_surat.update');
    Route::delete('/template_surat/{id}', [TemplateSuratController::class, 'destroy'])->name('template_surat.destroy');
});

// ── Panel Admin (Autentikasi dari Database Admin Terpisah) ──
Route::middleware(['auth:web,admin', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    // ── Dashboard Admin (Sistem Surat Karombo) ──
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // ── Data Warga (Read-Only untuk Admin; Pengelolaan Penuh oleh Staf Desa) ──
    Route::prefix('warga')->name('warga.')->group(function () {
        Route::get('/', [WargaDashboardController::class, 'index'])->name('dashboard');
        Route::get('/data', [WargaResidentController::class, 'index'])->name('list');
        Route::get('/export', [WargaExportController::class, 'export'])->name('export');
    });

    // ── Master Surat (Read-Only untuk Admin; Pengelolaan Penuh oleh Staf Desa) ──
    Route::get('/jenis_surat', [JenisSuratController::class, 'index'])->name('jenis_surat.index');

    Route::get('/kop_surat', [KopSuratController::class, 'edit'])->name('kop_surat.edit');
    Route::patch('/kop_surat', [KopSuratController::class, 'update'])->name('kop_surat.update');

    Route::get('/tanda_tangan', [TandaTanganController::class, 'edit'])->name('tanda_tangan.edit');
    Route::patch('/tanda_tangan', [TandaTanganController::class, 'update'])->name('tanda_tangan.update');

    Route::get('/portal_setting', [PortalSettingController::class, 'edit'])->name('portal_setting.edit');
    Route::patch('/portal_setting', [PortalSettingController::class, 'update'])->name('portal_setting.update');

    Route::get('/template_surat', [TemplateSuratController::class, 'index'])->name('template_surat.index');
    Route::get('/template_surat/{id}', [TemplateSuratController::class, 'show'])->name('template_surat.show');

    // ── Pengajuan & Penerbitan Surat (Karombo) ──
    Route::get('/pengajuan_surat', [PengajuanSuratController::class, 'index'])->name('pengajuan_surat.index');
    Route::get('/pengajuan_surat/create', [PengajuanSuratController::class, 'create'])->name('pengajuan_surat.create');
    Route::post('/pengajuan_surat', [PengajuanSuratController::class, 'store'])->name('pengajuan_surat.store');
    Route::get('/pengajuan_surat/{id}', [PengajuanSuratController::class, 'show'])->name('pengajuan_surat.show');
    Route::put('/pengajuan_surat/{id}/verify', [PengajuanSuratController::class, 'verify'])->name('pengajuan_surat.verify');
    Route::get('/pengajuan_surat/{id}/syarat/{index}', [PengajuanSuratController::class, 'downloadSyarat'])->name('pengajuan_surat.syarat.download');

    // ── Kelola Pengguna (Karombo) ──
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::patch('/users/{id}/link', [UserController::class, 'linkPenduduk'])->name('users.link');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');

    // ── Laporan Surat (Karombo) ──
    Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/cetak', [AdminLaporanController::class, 'cetak'])->name('laporan.cetak');
    Route::get('/laporan/excel', [AdminLaporanController::class, 'eksporExcel'])->name('laporan.excel');
});
