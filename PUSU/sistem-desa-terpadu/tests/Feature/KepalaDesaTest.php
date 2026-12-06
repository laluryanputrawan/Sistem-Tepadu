<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\PengajuanSurat;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KepalaDesaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_kades_login_page_and_authentication_redirects_to_kades_dashboard(): void
    {
        $this->get('/login/kades')
            ->assertStatus(200)
            ->assertSee('Portal Petugas & Kades');

        $this->get('/kepala-desa/dashboard')
            ->assertRedirect(route('landing.petugas'));

        $this->post('/login', [
            'email'    => 'kades@desa.com',
            'password' => 'password123',
        ])->assertRedirect(route('kades.dashboard'));

        $this->assertAuthenticated();

        $this->get('/kepala-desa/dashboard')
            ->assertStatus(200)
            ->assertSee('Dashboard Kades')
            ->assertSee('Kepala Desa Karombo');

        // Kades hitting /dashboard redirects cleanly to /kepala-desa/dashboard
        $this->get('/dashboard')->assertRedirect(route('kades.dashboard'));

        // Kades cannot open admin panel (redirected to kades dashboard)
        $this->get('/admin/dashboard')->assertRedirect(route('kades.dashboard'));

        // Logout redirects kades back to /petugas
        $this->post('/logout')->assertRedirect(route('landing.petugas'));
    }

    public function test_kades_can_approve_and_reject_forwarded_submissions_and_view_laporan(): void
    {
        Storage::fake('public');

        $admin = User::where('role', 'admin')->firstOrFail();
        $kades = User::where('role', 'kepala_desa')->firstOrFail();

        $penduduk = Penduduk::create([
            'no_nik'       => '5201020304050088',
            'nama'         => 'Warga Kades Uji',
            'tempat_lahir' => 'Dompu',
            'tgl_lahir'    => '1990-04-12',
            'dusun'        => 'Karombo',
            'desa'         => 'Karombo',
            'kecamatan'    => 'Pekat',
            'status_warga' => 'Aktif',
        ]);

        $skd = JenisSurat::where('kode_surat', 'SKD')->firstOrFail();

        $p1 = PengajuanSurat::create([
            'id_user'           => $admin->id_user,
            'id_penduduk'       => $penduduk->id_penduduk,
            'id_jenis_surat'    => $skd->id_jenis_surat,
            'keperluan'         => 'Pengajuan SKD untuk uji TTD Kades',
            'status'            => 'Menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        $p2 = PengajuanSurat::create([
            'id_user'           => $admin->id_user,
            'id_penduduk'       => $penduduk->id_penduduk,
            'id_jenis_surat'    => $skd->id_jenis_surat,
            'keperluan'         => 'Pengajuan kedua untuk uji tolak Kades',
            'status'            => 'Menunggu Kades',
            'tanggal_pengajuan' => now(),
        ]);

        // Admin forwards p1 to Kades
        $this->actingAs($admin)
            ->put(route('admin.pengajuan_surat.verify', $p1->id_pengajuan_surat), [
                'status' => 'Menunggu Kades',
            ])
            ->assertRedirect(route('admin.pengajuan_surat.index'));

        $p1->refresh();
        $this->assertSame('Menunggu Kades', $p1->status);

        // Kades lists & views detail & approves p1
        $this->actingAs($kades)
            ->get(route('kades.persetujuan.index'))
            ->assertStatus(200)
            ->assertSee('Warga Kades Uji');

        $this->actingAs($kades)
            ->get(route('kades.persetujuan.show', $p1->id_pengajuan_surat))
            ->assertStatus(200)
            ->assertSee('5201020304050088');

        $this->actingAs($kades)
            ->patch(route('kades.persetujuan.setuju', $p1->id_pengajuan_surat))
            ->assertRedirect(route('kades.persetujuan.index'));

        $p1->refresh();
        $this->assertSame('Disetujui', $p1->status);
        $this->assertNotNull($p1->surat);
        Storage::disk('public')->assertExists($p1->surat->file_pdf);

        // Kades rejects p2
        $this->actingAs($kades)
            ->patch(route('kades.persetujuan.tolak', $p2->id_pengajuan_surat), [
                'keterangan' => 'Data lampiran belum lengkap.',
            ])
            ->assertRedirect(route('kades.persetujuan.index'));

        $p2->refresh();
        $this->assertSame('Ditolak', $p2->status);
        $this->assertSame('Data lampiran belum lengkap.', $p2->keterangan);

        // Kades laporan, print view & excel export
        $this->actingAs($kades)
            ->get(route('kades.laporan.index'))
            ->assertStatus(200)
            ->assertSee('Laporan Pengajuan Surat')
            ->assertSee('Warga Kades Uji');

        $this->actingAs($kades)
            ->get(route('kades.laporan.cetak'))
            ->assertStatus(200)
            ->assertSee('Laporan Bulanan Pengajuan Surat');

        $this->actingAs($kades)
            ->get(route('kades.laporan.excel'))
            ->assertStatus(200);
    }

    public function test_kades_can_view_template_surat_and_data_penduduk_read_only(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kades = User::where('role', 'kepala_desa')->firstOrFail();

        $penduduk = Penduduk::create([
            'no_nik'        => '5201020304050099',
            'no_kk'         => '5201020304050001',
            'nama'          => 'Penduduk Terlihat Kades',
            'jenis_kelamin' => 'Laki-laki',
            'tempat_lahir'  => 'Dompu',
            'tgl_lahir'     => '1988-08-17',
            'dusun'         => 'Karombo',
            'desa'          => 'Karombo',
            'kecamatan'     => 'Pekat',
            'status_warga'  => 'Aktif',
        ]);

        // Dashboard Kades sidebar includes Template Surat & Data Penduduk
        $this->actingAs($kades)
            ->get(route('kades.dashboard'))
            ->assertStatus(200)
            ->assertSee(route('kades.template_surat.index'))
            ->assertSee(route('kades.warga.list'));

        // Kades can list and preview Template Surat (read-only)
        $this->actingAs($kades)
            ->get(route('kades.template_surat.index'))
            ->assertStatus(200)
            ->assertSee('Daftar Template Surat')
            ->assertDontSee('Tambah Template');

        $template = \App\Models\TemplateSurat::firstOrFail();
        $this->actingAs($kades)
            ->get(route('kades.template_surat.show', $template->id_template_surat))
            ->assertStatus(200)
            ->assertSee($template->nama_surat)
            ->assertSee('Preview Dokumen Surat');

        // Kades can view & filter Data Penduduk and export Excel (read-only, no admin mutations)
        $this->actingAs($kades)
            ->get(route('kades.warga.list', ['q' => 'Penduduk Terlihat Kades']))
            ->assertStatus(200)
            ->assertSee('Penduduk Terlihat Kades')
            ->assertSee('5201020304050099')
            ->assertDontSee('Tambah Data Baru')
            ->assertDontSee('Hapus Semua');

        $this->actingAs($kades)
            ->get(route('kades.warga.export'))
            ->assertStatus(200);

        // Read-only guarantee: ?action=delete on kades route must NOT delete resident
        $this->actingAs($kades)
            ->get(route('kades.warga.list', ['action' => 'delete', 'id' => $penduduk->id_penduduk]))
            ->assertStatus(200);
        $this->assertNotNull(Penduduk::find($penduduk->id_penduduk));

        // Role isolation preserved
        $this->actingAs($kades)
            ->get(route('admin.warga.list'))
            ->assertRedirect(route('kades.dashboard'));
        $this->actingAs($kades)
            ->get(route('admin.template_surat.index'))
            ->assertRedirect(route('kades.dashboard'));
        $this->actingAs($admin)
            ->get(route('kades.warga.list'))
            ->assertRedirect(route('admin.dashboard'));
    }
}
