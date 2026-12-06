<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\PengajuanSurat;
use App\Models\Surat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SistemSuratAdminTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;
    private User $stafDesa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = AdminUser::where('email', 'admin@desa.com')->firstOrFail();
        $this->stafDesa = User::where('email', 'stafdesa@desa.com')->firstOrFail();
    }

    public function test_admin_can_access_all_karombo_master_pages(): void
    {
        $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.jenis_surat.index'))->assertOk()->assertSee('SKD');
        $this->actingAs($this->admin, 'admin')->get(route('admin.template_surat.index'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.kop_surat.edit'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.tanda_tangan.edit'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.users.index'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.pengajuan_surat.index'))->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.laporan.index'))->assertOk();
    }

    public function test_admin_can_create_and_approve_letter_generating_pdf_and_qr_verification(): void
    {
        Storage::fake('public');

        $penduduk = Penduduk::create([
            'no_nik'            => '5201010101900099',
            'nama'              => 'Siti Aminah',
            'tempat_lahir'      => 'Dompu',
            'tgl_lahir'         => '1990-04-12',
            'jenis_kelamin'     => 'Perempuan',
            'status_perkawinan' => 'Kawin',
            'kewarganegaraan'   => 'WNI',
            'agama'             => 'Islam',
            'pekerjaan'         => 'Wiraswasta',
            'dusun'             => 'Karombo',
            'desa'              => 'Karombo',
            'kecamatan'         => 'Pekat',
            'alamat'            => 'Dusun Karombo, Desa Karombo, Kec. Pekat',
        ]);

        $jenisSkd = JenisSurat::where('kode_surat', 'SKD')->firstOrFail();

        $this->actingAs($this->admin, 'admin')->post(route('admin.pengajuan_surat.store'), [
            'id_penduduk'        => $penduduk->id_penduduk,
            'id_jenis_surat'     => $jenisSkd->id_jenis_surat,
            'nama'               => $penduduk->nama,
            'nik'                => $penduduk->no_nik,
            'tempat_lahir'       => $penduduk->tempat_lahir,
            'tanggal_lahir'      => '1990-04-12',
            'jenis_kelamin'      => $penduduk->jenis_kelamin,
            'status_perkawinan'  => $penduduk->status_perkawinan,
            'kewarganegaraan'    => $penduduk->kewarganegaraan,
            'agama'              => $penduduk->agama,
            'pekerjaan'          => $penduduk->pekerjaan,
            'alamat'             => $penduduk->alamat,
            'keperluan'          => 'Persyaratan Administrasi Bank',
            'terbitkan_langsung' => '1',
        ])->assertRedirect();

        $pengajuan = PengajuanSurat::firstOrFail();
        $this->assertSame('Disetujui', $pengajuan->status);

        $surat = Surat::where('id_pengajuan_surat', $pengajuan->id_pengajuan_surat)->firstOrFail();
        $this->assertStringContainsString('/Pem.DSK/', $surat->nomor_surat);
        Storage::disk('public')->assertExists($surat->file_pdf);

        $pdfBytes = Storage::disk('public')->get($surat->file_pdf);
        $this->assertStringStartsWith('%PDF-', $pdfBytes);

        // Halaman verifikasi publik QR code harus valid
        $this->get(route('verifikasi.surat', $surat->kode_verifikasi))
            ->assertOk()
            ->assertSee('Surat Terverifikasi')
            ->assertSee('Siti Aminah')
            ->assertSee($surat->nomor_surat);
    }

    public function test_laporan_cetak_and_excel_csv_output_match_karombo_reference(): void
    {
        $penduduk = Penduduk::create([
            'no_nik'        => '5201010505950003',
            'nama'          => 'Rahmat Hidayat',
            'tempat_lahir'  => 'Bima',
            'tgl_lahir'     => '1995-05-05',
            'jenis_kelamin' => 'Laki-laki',
            'agama'         => 'Islam',
            'pekerjaan'     => 'Petani',
            'alamat'        => 'Desa Karombo',
        ]);

        $jenis = JenisSurat::where('kode_surat', 'SKU')->firstOrFail();
        PengajuanSurat::create([
            'id_user'           => $this->admin->id_user,
            'id_penduduk'       => $penduduk->id_penduduk,
            'id_jenis_surat'    => $jenis->id_jenis_surat,
            'keperluan'         => 'Izin Usaha Dagang',
            'data_pemohon'      => ['nama' => 'Rahmat Hidayat', 'nik' => '5201010505950003'],
            'status'            => 'Menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        $bulan = now()->month;
        $tahun = now()->year;

        // Verifikasi Cetak Laporan Print View
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.laporan.cetak', ['bulan' => $bulan, 'tahun' => $tahun]))
            ->assertOk()
            ->assertSee('Laporan Bulanan Pengajuan Surat')
            ->assertSee('Rahmat Hidayat')
            ->assertSee(str_pad((string) $bulan, 2, '0', STR_PAD_LEFT) . '/LAP-SURAT/' . $tahun);

        // Verifikasi Ekspor Excel/CSV Laporan
        $csvResponse = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.laporan.excel', ['bulan' => $bulan, 'tahun' => $tahun]));

        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBFsep=;\n", $csv);
        $this->assertStringContainsString("No;\"Tanggal Pengajuan\";\"Nama Pemohon\";\"NIK Pemohon\";\"Jenis Surat\";Keperluan;Status", $csv);
        $this->assertStringContainsString("'5201010505950003", $csv);
        $this->assertStringContainsString('Rahmat Hidayat', $csv);
    }

    public function test_admin_login_skm_pdf_and_crud_master_surat(): void
    {
        Storage::fake('public');

        // Login flow Admin via Single Login 1 Pintu
        $this->post(route('login.post'), [
            'identifier' => 'admin@desa.com',
            'secret'     => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        // CRUD Jenis Surat & Template Surat oleh Staf Desa (Admin read-only)
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.jenis_surat.index'))
            ->assertOk()
            ->assertDontSee('Tambah Jenis Surat');

        $this->actingAs($this->stafDesa)
            ->get(route('staf.jenis_surat.create'))
            ->assertOk();

        $this->actingAs($this->stafDesa)->post(route('staf.jenis_surat.store'), [
            'kode_surat' => 'SK-TEST',
            'nama_surat' => 'Surat Keterangan Pengujian',
        ])->assertRedirect(route('staf.jenis_surat.index'));
        $this->assertDatabaseHas('jenis_surats', ['kode_surat' => 'SK-TEST']);

        $jenisBaru = JenisSurat::where('kode_surat', 'SK-TEST')->firstOrFail();

        $this->actingAs($this->stafDesa)->post(route('staf.template_surat.store'), [
            'nama_surat'     => 'Template Uji Staf',
            'judul_surat'    => 'SURAT UJI',
            'id_jenis_surat' => $jenisBaru->id_jenis_surat,
            'isi_pembuka'    => 'Dengan ini menerangkan bahwa:',
            'isi_penutup'    => 'Demikian surat uji ini.',
            'status'         => 'Aktif',
        ])->assertRedirect(route('staf.template_surat.index'));
        $this->assertDatabaseHas('template_surats', ['nama_surat' => 'Template Uji Staf']);

        $templateBaru = \App\Models\TemplateSurat::where('nama_surat', 'Template Uji Staf')->firstOrFail();

        // Admin hanya bisa melihat daftar dan detail pratinjau template (read-only)
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.template_surat.index'))
            ->assertOk()
            ->assertDontSee('Tambah Template')
            ->assertSee('Lihat Detail');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.template_surat.show', $templateBaru->id_template_surat))
            ->assertOk()
            ->assertSee('Template Uji Staf');

        // Admin tidak bisa mengakses form/aksi mutasi milik Staf Desa
        $this->actingAs($this->admin, 'admin')
            ->get(route('staf.template_surat.create'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($this->admin, 'admin')->patch(route('admin.kop_surat.update'), [
            'baris_1' => 'PEMERINTAH KABUPATEN DOMPU',
            'baris_2' => 'KECAMATAN PEKAT',
            'baris_3' => 'KANTOR DESA KAROMBO',
            'baris_4' => 'Jalan Lintas Tambora',
        ])->assertRedirect(route('admin.kop_surat.edit'));

        $this->actingAs($this->admin, 'admin')->patch(route('admin.tanda_tangan.update'), [
            'nama' => 'H. Ahmad Karombo',
            'nipd' => '198001012010011001',
        ])->assertRedirect(route('admin.tanda_tangan.edit'));

        // SKM PDF generation via verify()
        $penduduk = Penduduk::create([
            'no_nik'        => '5201010808800001',
            'nama'          => 'Almarhum Fulani',
            'tempat_lahir'  => 'Dompu',
            'tgl_lahir'     => '1980-08-08',
            'jenis_kelamin' => 'Laki-laki',
            'agama'         => 'Islam',
            'alamat'        => 'Dusun Karombo',
        ]);
        $skm = JenisSurat::where('kode_surat', 'SKM')->firstOrFail();

        $this->actingAs($this->admin, 'admin')->post(route('admin.pengajuan_surat.store'), [
            'id_penduduk'        => $penduduk->id_penduduk,
            'id_jenis_surat'     => $skm->id_jenis_surat,
            'nama'               => $penduduk->nama,
            'nik'                => $penduduk->no_nik,
            'keperluan'          => 'Pembuatan Akta Kematian',
            'kematian_hari'      => 'Senin',
            'kematian_tanggal'   => '2026-11-30',
            'kematian_jam'       => '10:00 WITA',
            'kematian_tempat'    => 'Rumah Duka',
            'kematian_penyebab'  => 'Sakit',
            'pelapor_nama'       => 'Putra Fulani',
            'pelapor_nik'        => '5201010101010002',
            'pelapor_hubungan'   => 'Anak Kandung',
            'terbitkan_langsung' => '0',
        ])->assertRedirect();

        $pengajuan = PengajuanSurat::where('id_jenis_surat', $skm->id_jenis_surat)->firstOrFail();
        $this->assertSame('Menunggu', $pengajuan->status);

        $this->actingAs($this->admin, 'admin')->put(route('admin.pengajuan_surat.verify', $pengajuan->id_pengajuan_surat), [
            'status' => 'Disetujui',
        ])->assertRedirect();

        $pengajuan->refresh();
        $this->assertSame('Disetujui', $pengajuan->status);
        $this->assertNotNull($pengajuan->surat);
        Storage::disk('public')->assertExists($pengajuan->surat->file_pdf);
    }
}
