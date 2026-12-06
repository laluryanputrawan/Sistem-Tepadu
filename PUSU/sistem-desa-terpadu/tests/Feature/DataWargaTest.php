<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DataWargaTest extends TestCase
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

        // Bersihkan dataset test di storage/app/datasets agar isolasi terjamin
        $dir = rtrim(config('excel.upload_dir'), '/');
        if (is_dir($dir)) {
            foreach (glob($dir . '/*') as $f) {
                if (is_file($f)) {
                    @unlink($f);
                }
            }
        }
    }

    public function test_dashboard_and_list_render_and_anti_duplicate_live_check_works(): void
    {
        Penduduk::create([
            'no_urut'               => 1,
            'no_kk'                 => '5201010101010001',
            'jumlah_jiwa'           => 1,
            'nama'                  => 'Budi Santoso',
            'no_nik'                => '5201010101900001',
            'umur'                  => 35,
            'tgl_lahir'             => '1990-01-01',
            'jenis_kelamin'         => 'Laki-laki',
            'pekerjaan'             => 'PETANI',
            'dusun'                 => 'Dasansari',
            'desa'                  => 'GEGERUNG',
            'kecamatan'             => 'LINGSAR',
            'status_dalam_keluarga' => 'KEPALA KELUARGA',
        ]);

        $this->actingAs($this->stafDesa)
            ->get(route('staf.warga.dashboard', ['search_nik' => 'Budi']))
            ->assertOk()
            ->assertSee('Budi Santoso', false)
            ->assertSee('PETANI');

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.warga.dashboard', ['search_nik' => 'Budi']))
            ->assertOk()
            ->assertSee('Budi Santoso', false)
            ->assertDontSee('+ Tambah Warga')
            ->assertDontSee('Unggah Excel');

        $this->actingAs($this->stafDesa)
            ->get(route('staf.warga.list', [
                'ajax'   => 'check_duplicate_live',
                'no_nik' => '5201010101900001',
                'no_kk'  => '5201010101010001',
                'nama'   => 'Budi Santoso',
            ]))
            ->assertOk()
            ->assertJsonPath('nik.exists', true)
            ->assertJsonPath('nik.color', 'red')
            ->assertJsonPath('kk.exists', true)
            ->assertJsonPath('kk.color', 'green')
            ->assertJsonPath('nama.exists', true)
            ->assertJsonPath('nama.color', 'yellow');
    }

    public function test_add_resident_syncs_jumlah_jiwa_and_rejects_duplicate_nik(): void
    {
        $this->actingAs($this->stafDesa)->post(route('staf.warga.list.action'), [
            'action'                => 'add',
            'no_nik'                => '5201010202900001',
            'no_kk'                 => '5201010202020001',
            'nama'                  => 'Ahmad Kepala',
            'jenis_kelamin'         => 'Laki-laki',
            'status_dalam_keluarga' => 'KEPALA KELUARGA',
            'dusun'                 => 'Karombo',
        ])->assertRedirect();

        $this->actingAs($this->stafDesa)->post(route('staf.warga.list.action'), [
            'action'                => 'add',
            'no_nik'                => '5201010202920002',
            'no_kk'                 => '5201010202020001',
            'nama'                  => 'Siti Istri',
            'jenis_kelamin'         => 'Perempuan',
            'status_dalam_keluarga' => 'ISTRI',
            'dusun'                 => 'Karombo',
        ])->assertRedirect();

        // jumlah_jiwa otomatis menjadi 2 untuk kedua anggota KK
        $this->assertDatabaseHas('penduduks', [
            'no_nik'      => '5201010202900001',
            'jumlah_jiwa' => 2,
            'alamat'      => 'Dusun Karombo',
        ]);
        $this->assertDatabaseHas('penduduks', [
            'no_nik'      => '5201010202920002',
            'jumlah_jiwa' => 2,
        ]);

        // NIK duplikat harus ditolak
        $this->actingAs($this->stafDesa)->post(route('staf.warga.list.action'), [
            'action' => 'add',
            'no_nik' => '5201010202900001',
            'nama'   => 'Duplikat NIK',
        ])->assertSessionHas('dw_error');

        $this->assertSame(2, Penduduk::count());
    }

    public function test_excel_upload_sync_and_exact_xlsx_export_output(): void
    {
        // Buat file Excel uji dengan format header standar + nomor urut kolom
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $headers = array_values(config('excel.excel_headers'));
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray([
            [1, '5201011111110001', 2, 'Warga Satu', 'Dompu', '5201011111900001', 35, '1990-05-10', 'ISLAM', 'SLTA/SEDERAJAT', 'O', 'KAWIN', '', 'WNI', '', '', 'Ayah 1', 'Ibu 1', 'KEPALA KELUARGA', 'Laki-laki', 'PETANI', 'Karombo', 'KAROMBO', 'PEKAT'],
            [2, '', 2, 'Warga Dua', 'Dompu', '5201011111920002', 33, '1992-07-15', 'ISLAM', 'SLTA/SEDERAJAT', 'A', 'KAWIN', '', 'WNI', '', '', 'Ayah 2', 'Ibu 2', 'ISTRI', 'Perempuan', 'IRT', '', '', ''],
        ], null, 'A2');

        $tmpExcel = sys_get_temp_dir() . '/test_warga_' . uniqid() . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpExcel);

        $uploadedFile = new UploadedFile($tmpExcel, 'test_warga.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->stafDesa)
            ->post(route('staf.warga.upload.store'), ['excel_files' => [$uploadedFile]])
            ->assertRedirect(route('staf.warga.upload'))
            ->assertSessionHas('dw_upload_status', true);

        $datasets = app(\App\Repositories\DatasetRepository::class)->getDatasets();
        $this->assertCount(1, $datasets);
        $filename = $datasets[0]['filename'];

        // Preview dataset harus mendeteksi forward-fill No KK & Dusun pada baris ke-2
        $this->actingAs($this->stafDesa)
            ->get(route('staf.warga.dataset', ['id' => $filename]))
            ->assertOk()
            ->assertSee('Warga Satu')
            ->assertSee('Warga Dua');

        // Mass Sync ke database
        $syncResponse = $this->actingAs($this->stafDesa)
            ->post(route('staf.warga.dataset.action', ['id' => $filename]), ['action' => 'upload_excel_json']);
        $syncResponse->assertRedirect();
        $this->assertTrue((bool) session('dw_dataset_status'), (string) session('dw_dataset_message'));

        $this->assertDatabaseHas('penduduks', [
            'no_nik' => '5201011111920002',
            'no_kk'  => '5201011111110001',
            'dusun'  => 'Karombo',
        ]);

        // Verifikasi Export .xlsx identik dengan referensi (dapat diunduh Staf Desa & Admin read-only)
        $response = $this->actingAs($this->stafDesa)->get(route('staf.warga.export'));
        $response->assertOk();
        $this->actingAs($this->admin, 'admin')->get(route('admin.warga.export'))->assertOk();
        $exportedFile = $response->getFile()->getPathname();

        $exportedSpreadsheet = IOFactory::load($exportedFile);
        $exportedSheet = $exportedSpreadsheet->getActiveSheet();

        $this->assertSame('Data Penduduk', $exportedSheet->getTitle());
        $this->assertSame('NO URUT', $exportedSheet->getCell('A1')->getValue());
        $this->assertSame('NO KK', $exportedSheet->getCell('B1')->getValue());
        $this->assertSame('KECAMATAN', $exportedSheet->getCell('X1')->getValue());
        $this->assertSame('1E293B', $exportedSheet->getStyle('A1')->getFill()->getStartColor()->getRGB());

        // NIK & KK ditulis sebagai string eksplisit
        $this->assertSame('5201011111900001', $exportedSheet->getCell('F2')->getValue());
        $this->assertSame('5201011111110001', $exportedSheet->getCell('B2')->getValue());
        // KK sama (>1 anggota) berwarna hijau C6EFCE
        $this->assertSame('C6EFCE', $exportedSheet->getStyle('B2')->getFill()->getStartColor()->getRGB());

        @unlink($tmpExcel);
    }

    public function test_tandai_pindah_and_batalkan_pindah_and_duplicate_export_colors(): void
    {
        $w1 = Penduduk::create([
            'no_nik'        => '5201012222900001',
            'no_kk'         => '5201012222000001',
            'nama'          => 'Nama Kembar',
            'jenis_kelamin' => 'Laki-laki',
        ]);
        Penduduk::create([
            'no_nik'        => '5201012222920002',
            'no_kk'         => '5201012222000002',
            'nama'          => 'Nama Kembar',
            'jenis_kelamin' => 'Perempuan',
        ]);

        // Tandai pindah & batalkan pindah (khusus Staf Desa)
        $this->actingAs($this->stafDesa)->post(route('staf.warga.pindah', $w1->id_penduduk), [
            'alamat_tujuan_pindah' => 'Mataram',
            'tanggal_pindah'       => '2026-12-01',
            'keterangan_pindah'    => 'Pindah kerja',
        ])->assertRedirect();

        $this->assertDatabaseHas('penduduks', [
            'id_penduduk'          => $w1->id_penduduk,
            'status_warga'         => 'Pindah',
            'alamat_tujuan_pindah' => 'Mataram',
        ]);

        $this->actingAs($this->stafDesa)->patch(route('staf.warga.batalkan-pindah', $w1->id_penduduk))
            ->assertRedirect();

        $this->assertDatabaseHas('penduduks', [
            'id_penduduk'  => $w1->id_penduduk,
            'status_warga' => 'Aktif',
        ]);

        // Filter duplikat pada list & export
        $this->actingAs($this->stafDesa)
            ->get(route('staf.warga.list', ['filter_duplicate' => 1]))
            ->assertOk()
            ->assertSee('Nama Kembar');

        // Export dengan nama duplikat -> warna kuning FFEB9C di kolom D (nama)
        $response = $this->actingAs($this->stafDesa)->get(route('staf.warga.export', ['highlight_duplicates' => '1']));
        $response->assertOk();
        $exportedSheet = IOFactory::load($response->getFile()->getPathname())->getActiveSheet();
        $this->assertSame('FFEB9C', $exportedSheet->getStyle('D2')->getFill()->getStartColor()->getRGB());
    }

    public function test_staf_desa_login_and_exclusive_warga_permissions_vs_admin_readonly(): void
    {
        $resident = Penduduk::create([
            'no_nik'        => '5201013333900001',
            'no_kk'         => '5201013333000001',
            'nama'          => 'Warga Uji Akses',
            'jenis_kelamin' => 'Laki-laki',
        ]);

        // Login Staf Desa via single login /login mengarah ke /staf-desa/dashboard
        $this->post(route('login.post'), [
            'identifier' => 'stafdesa@desa.com',
            'secret'     => 'password123',
        ])->assertRedirect(route('staf.dashboard', [], false));

        $this->assertAuthenticatedAs($this->stafDesa, 'web');

        // Staf Desa tidak bisa mengakses panel admin surat
        $this->get(route('admin.dashboard'))->assertRedirect(route('staf.dashboard'));
        $this->get(route('admin.pengajuan_surat.index'))->assertRedirect(route('staf.dashboard'));

        // Admin bisa melihat Data Penduduk (read-only), tidak ada tombol Tambah/Edit/Hapus
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.warga.list'))
            ->assertOk()
            ->assertSee('Warga Uji Akses')
            ->assertDontSee('Hapus Semua Data');

        // Admin dilarang menghapus lewat query GET ?action=delete ataupun ?action=delete_all
        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.warga.list', ['action' => 'delete', 'id' => $resident->id_penduduk]))
            ->assertForbidden();

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.warga.list', ['action' => 'delete_all', 'confirm' => 'yes']))
            ->assertForbidden();

        // Admin diarahkan keluar jika mengakses rute staf-desa
        $this->actingAs($this->admin, 'admin')
            ->post(route('staf.warga.list.action'), ['action' => 'add', 'no_nik' => '5201014444900001', 'nama' => 'Bypass'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('penduduks', ['no_nik' => '5201013333900001']);
        $this->assertDatabaseMissing('penduduks', ['no_nik' => '5201014444900001']);
    }
}
