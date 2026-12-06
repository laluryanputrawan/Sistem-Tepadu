<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\PengajuanSurat;
use App\Models\TemplateSurat;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalDanPengajuanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_portal_and_petugas_login_pages_render(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Sistem Informasi Layanan Surat')
            ->assertSee('Desa Karombo')
            ->assertSee('Masuk');

        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Masuk ke Layanan')
            ->assertDontSee('Portal Administrator Desa')
            ->assertDontSee('Database Admin');

        $this->get('/petugas')
            ->assertRedirect(route('login'));
    }

    public function test_guest_redirects_to_masyarakat_or_admin_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/pengajuan')->assertRedirect(route('login'));
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
    }

    public function test_citizen_pin_verification_creation_and_login_flow(): void
    {
        $penduduk = Penduduk::create([
            'no_nik'            => '5201020304050001',
            'nama'              => 'Siti Aminah',
            'tempat_lahir'      => 'Dompu',
            'tgl_lahir'         => '1995-08-17',
            'jenis_kelamin'     => 'Perempuan',
            'agama'             => 'Islam',
            'status_perkawinan' => 'Belum Kawin',
            'pekerjaan'         => 'Wiraswasta',
            'dusun'             => 'Karombo',
            'desa'              => 'Karombo',
            'kecamatan'         => 'Pekat',
            'status_warga'      => 'Aktif',
        ]);

        // Step 1: verify identity with wrong DOB fails
        $this->post('/pin/verifikasi', [
            'nik'           => '5201020304050001',
            'tanggal_lahir' => '1990-01-01',
        ])->assertSessionHasErrors('nik');

        // Step 1: verify identity with matching no_nik and tgl_lahir succeeds
        $this->post('/pin/verifikasi', [
            'nik'           => '5201020304050001',
            'tanggal_lahir' => '1995-08-17',
        ])->assertRedirect(route('pin.create'));

        $this->get('/pin/buat')->assertStatus(200)->assertSee('Siti Aminah');

        // Weak PIN blocked
        $this->post('/pin/simpan', [
            'pin'              => '123456',
            'pin_confirmation' => '123456',
        ])->assertSessionHasErrors('pin');

        // Save valid PIN
        $this->post('/pin/simpan', [
            'pin'              => '482910',
            'pin_confirmation' => '482910',
        ])->assertRedirect(route('login.masyarakat'));

        $penduduk->refresh();
        $this->assertTrue(Hash::check('482910', $penduduk->pin));

        // Login with NIK + PIN auto-creates linked masyarakat user & opens /dashboard
        $this->post('/login/masyarakat', [
            'nik' => '5201020304050001',
            'pin' => '482910',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'id_penduduk' => $penduduk->id_penduduk,
            'role'        => 'masyarakat',
            'email'       => '5201020304050001@desa.com',
        ]);

        $this->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Selamat Datang, Siti Aminah!')
            ->assertSee('5201020304050001')
            ->assertSee('Ajukan Surat Baru');
    }

    public function test_pindah_resident_and_wrong_pin_lockout_are_blocked(): void
    {
        Penduduk::create([
            'no_nik'       => '5201020304050002',
            'nama'         => 'Warga Pindah',
            'tgl_lahir'    => '1990-02-02',
            'status_warga' => 'Pindah',
            'pin'          => Hash::make('482910'),
        ]);

        $this->post('/login/masyarakat', [
            'nik' => '5201020304050002',
            'pin' => '482910',
        ])->assertSessionHasErrors('nik');

        $aktif = Penduduk::create([
            'no_nik'       => '5201020304050003',
            'nama'         => 'Warga Aktif',
            'tgl_lahir'    => '1991-03-03',
            'status_warga' => 'Aktif',
            'pin'          => Hash::make('482910'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login/masyarakat', [
                'nik' => '5201020304050003',
                'pin' => '999999',
            ])->assertSessionHasErrors('pin');
        }

        $aktif->refresh();
        $this->assertSame(5, $aktif->login_attempts);
        $this->assertNotNull($aktif->locked_until);

        // Even valid PIN is blocked while locked
        $this->post('/login/masyarakat', [
            'nik' => '5201020304050003',
            'pin' => '482910',
        ])->assertSessionHasErrors('pin');
    }

    public function test_eligibility_check_template_fetch_single_and_zip_store_and_perbaikan_update(): void
    {
        Storage::fake('public');

        $penduduk = Penduduk::create([
            'no_nik'            => '5201020304050004',
            'nama'              => 'Ahmad Fauzi',
            'tempat_lahir'      => 'Dompu',
            'tgl_lahir'         => '1992-05-10',
            'jenis_kelamin'     => 'Laki-laki',
            'agama'             => 'Islam',
            'status_perkawinan' => 'Kawin',
            'pekerjaan'         => 'Petani',
            'dusun'             => 'Karombo Barat',
            'desa'              => 'Karombo',
            'kecamatan'         => 'Pekat',
            'status_warga'      => 'Aktif',
        ]);

        $user = User::create([
            'name'        => $penduduk->nama,
            'email'       => '5201020304050004@desa.com',
            'password'    => bcrypt('secret'),
            'role'        => 'masyarakat',
            'id_penduduk' => $penduduk->id_penduduk,
        ]);

        $skd  = JenisSurat::where('kode_surat', 'SKD')->firstOrFail();
        $skbk = JenisSurat::where('kode_surat', 'SKBK')->firstOrFail();
        $skm  = JenisSurat::where('kode_surat', 'SKM')->firstOrFail();

        $this->actingAs($user);

        // Check SKD valid (address derived from dusun/desa/kecamatan fallback)
        $this->getJson("/pengajuan/check/{$skd->id_jenis_surat}")
            ->assertStatus(200)
            ->assertJson(['valid' => true, 'kode_surat' => 'SKD']);

        // Check SKBK invalid because status_perkawinan = Kawin
        $this->getJson("/pengajuan/check/{$skbk->id_jenis_surat}")
            ->assertStatus(200)
            ->assertJson(['valid' => false, 'kode_surat' => 'SKBK']);

        // Check template endpoint when active template exists
        TemplateSurat::create([
            'id_jenis_surat' => $skd->id_jenis_surat,
            'judul_surat'    => 'SURAT KETERANGAN DOMISILI',
            'isi_pembuka'    => 'Yang bertanda tangan di bawah ini menerangkan bahwa {$nama} ...',
            'isi_penutup'    => 'Demikian untuk {$keperluan}.',
            'persyaratan'    => "Fotokopi KTP\nFotokopi KK",
            'status'         => 'Aktif',
        ]);

        $this->getJson("/pengajuan/template/{$skd->id_jenis_surat}")
            ->assertStatus(200)
            ->assertJson(['found' => true, 'judul_surat' => 'SURAT KETERANGAN DOMISILI']);

        // Server-side block on ineligible SKBK submit
        $this->post('/pengajuan', [
            'id_jenis_surat'   => $skbk->id_jenis_surat,
            'keperluan'        => 'Keperluan nikah',
            'file_persyaratan' => [UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf')],
        ])->assertRedirect()->assertSessionHas('error');

        // Store valid single-file SKD submission
        $this->post('/pengajuan', [
            'id_jenis_surat'   => $skd->id_jenis_surat,
            'keperluan'        => 'Persyaratan melamar kerja di Dompu',
            'nama'             => 'Ahmad Fauzi',
            'nik'              => '5201020304050004',
            'file_persyaratan' => [UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf')],
        ])->assertRedirect(route('pengajuan.index'));

        $pengajuan = PengajuanSurat::where('id_user', $user->id_user)->firstOrFail();
        $this->assertSame($penduduk->id_penduduk, $pengajuan->id_penduduk);
        $this->assertSame('Menunggu', $pengajuan->status);
        Storage::disk('public')->assertExists($pengajuan->file_persyaratan);

        // Multi-file SKM bundles into .zip and records death + reporter metadata
        $this->post('/pengajuan', [
            'id_jenis_surat'    => $skm->id_jenis_surat,
            'keperluan'         => 'Urus akta kematian keluarga',
            'nama'              => 'Almarhum Budi',
            'nik'               => '5201020304050099',
            'kematian_hari'     => 'Senin',
            'kematian_tanggal'  => '2026-01-12',
            'kematian_tempat'   => 'RSUD Dompu',
            'kematian_penyebab' => 'Sakit',
            'kematian_jam'      => '10:00 WITA',
            'pelapor_hubungan'  => 'Anak',
            'file_persyaratan'  => [
                UploadedFile::fake()->image('rs.jpg'),
                UploadedFile::fake()->create('kk.pdf', 120, 'application/pdf'),
            ],
        ])->assertRedirect(route('pengajuan.index'));

        $skmPengajuan = PengajuanSurat::where('id_jenis_surat', $skm->id_jenis_surat)->latest('id_pengajuan_surat')->firstOrFail();
        $this->assertStringEndsWith('.zip', $skmPengajuan->file_persyaratan);
        $this->assertSame('Senin', $skmPengajuan->data_pemohon['kematian_hari']);
        $this->assertSame('Ahmad Fauzi', $skmPengajuan->data_pemohon['pelapor_nama']);
        $this->assertSame('5201020304050004', $skmPengajuan->data_pemohon['pelapor_nik']);

        // Cannot edit when status != Perbaikan
        $this->get("/pengajuan/{$pengajuan->id_pengajuan_surat}/edit")->assertStatus(404);

        // Admin requests Perbaikan -> citizen can edit and resubmit
        $pengajuan->update([
            'status'     => 'Perbaikan',
            'keterangan' => 'Mohon perjelas nama instansi tujuan.',
        ]);

        $this->get("/pengajuan/{$pengajuan->id_pengajuan_surat}/edit")
            ->assertStatus(200)
            ->assertSee('Mohon perjelas nama instansi tujuan.');

        $this->put("/pengajuan/{$pengajuan->id_pengajuan_surat}", [
            'id_jenis_surat' => $skd->id_jenis_surat,
            'keperluan'      => 'Persyaratan melamar kerja di PT Tambora Mandiri',
        ])->assertRedirect(route('pengajuan.index'));

        $pengajuan->refresh();
        $this->assertSame('Menunggu', $pengajuan->status);
        $this->assertNull($pengajuan->keterangan);
        $this->assertSame('Persyaratan melamar kerja di PT Tambora Mandiri', $pengajuan->keperluan);
    }

    public function test_admin_can_configure_portal_and_portal_services_follow_templates(): void
    {
        $admin = AdminUser::where('role', 'admin')->firstOrFail();

        // Initially seeded templates appear on portal; if deleted or inactive, they disappear from portal
        $skdTemplate = TemplateSurat::whereHas('jenisSurat', fn ($q) => $q->where('kode_surat', 'SKD'))->first();
        if (!$skdTemplate) {
            $skd = JenisSurat::where('kode_surat', 'SKD')->firstOrFail();
            $skdTemplate = TemplateSurat::create([
                'id_jenis_surat' => $skd->id_jenis_surat,
                'nama_surat'     => 'Surat Keterangan Domisili Uji',
                'judul_surat'    => 'SURAT KETERANGAN DOMISILI',
                'keterangan'     => 'Keterangan domisili portal.',
                'status'         => 'Aktif',
            ]);
        }
        $namaSkd = $skdTemplate->nama_surat ?: $skdTemplate->jenisSurat->nama_surat;

        $this->get('/')
            ->assertStatus(200)
            ->assertSee($namaSkd);

        // Deleting all templates removes all service cards from the portal
        TemplateSurat::query()->delete();

        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee($namaSkd)
            ->assertSee('Belum ada layanan surat yang tersedia saat ini.');

        // Create one active template and verify only that one appears on portal
        $sku = JenisSurat::where('kode_surat', 'SKU')->firstOrFail();
        $skuTemplate = TemplateSurat::create([
            'id_jenis_surat' => $sku->id_jenis_surat,
            'nama_surat'     => 'Surat Keterangan Usaha Khusus',
            'judul_surat'    => 'SURAT KETERANGAN USAHA',
            'keterangan'     => 'Khusus pelaku UMKM desa.',
            'status'         => 'Aktif',
        ]);

        // Admin updates portal configuration (pengumuman, layanan heading, footer)
        $this->actingAs($admin, 'admin')
            ->get(route('admin.portal_setting.edit'))
            ->assertStatus(200)
            ->assertSee('Konfigurasi Portal')
            ->assertSee('Surat Keterangan Usaha Khusus');

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.portal_setting.update'), [
                'nama_desa'          => 'Desa Karombo Baru',
                'hero_judul'         => 'Portal Layanan Mandiri',
                'hero_deskripsi'     => 'Deskripsi portal terbaru.',
                'pengumuman_aktif'   => '1',
                'pengumuman_label'   => 'INFO PENTING',
                'pengumuman_judul'   => 'Pelayanan Tutup Hari Libur Nasional',
                'pengumuman_hari'    => 'Senin - Kamis',
                'pengumuman_waktu'   => '08:00 - 14:00 WITA',
                'pengumuman_catatan' => 'Bawa KTP asli saat pengambilan surat.',
                'layanan_aktif'      => '1',
                'layanan_judul'      => 'Layanan Tersedia',
                'layanan_subjudul'   => 'Daftar template surat yang aktif saat ini',
                'footer_aktif'       => '1',
                'footer_nama'        => 'Pemerintah Desa Karombo Baru',
                'footer_alamat'      => 'Jl. Raya Karombo No. 99',
                'footer_copyright'   => 'Hak Cipta Pemerintah Desa Karombo Baru.',
            ])
            ->assertRedirect(route('admin.portal_setting.edit'));

        // Verify portal reflects edited announcement, dynamic template list, and footer
        auth()->logout();
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Portal Layanan Mandiri')
            ->assertSee('Desa Karombo Baru')
            ->assertSee('INFO PENTING')
            ->assertSee('Pelayanan Tutup Hari Libur Nasional')
            ->assertSee('Bawa KTP asli saat pengambilan surat.')
            ->assertSee('Layanan Tersedia')
            ->assertSee('Surat Keterangan Usaha Khusus')
            ->assertSee('Khusus pelaku UMKM desa.')
            ->assertSee('Pemerintah Desa Karombo Baru')
            ->assertSee('Jl. Raya Karombo No. 99');

        // Delete remaining template -> disappears again from portal
        $skuTemplate->delete();
        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('Surat Keterangan Usaha Khusus')
            ->assertSee('Belum ada layanan surat yang tersedia saat ini.');
    }
}
