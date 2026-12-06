<?php

namespace App\Http\Controllers\Masyarakat;

use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Models\KopSurat;
use App\Models\Penduduk;
use App\Models\PengajuanSurat;
use App\Models\TandaTangan;
use App\Models\TemplateSurat;
use App\Services\ValidasiSuratService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PengajuanController extends Controller
{
    public function index()
    {
        $pengajuans = PengajuanSurat::with(['jenisSurat', 'surat'])
            ->where('id_user', Auth::id())
            ->latest('id_pengajuan_surat')
            ->paginate(10);

        return view('masyarakat.pengajuan.index', compact('pengajuans'));
    }

    public function create()
    {
        if (!Auth::user()->id_penduduk) {
            return redirect()->route('dashboard')
                ->with('error', 'Silakan hubungi Admin Desa untuk menautkan akun Anda dengan data NIK sebelum mengajukan surat.');
        }

        $jenisSurats = JenisSurat::all();
        $kop = KopSurat::getSettings();
        $ttd = TandaTangan::getSettings();

        return view('masyarakat.pengajuan.create', compact('jenisSurats', 'kop', 'ttd'));
    }

    public function getTemplate($jenisSuratId)
    {
        $template = TemplateSurat::where('id_jenis_surat', $jenisSuratId)
            ->where('status', 'Aktif')
            ->first();

        if (!$template) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found'       => true,
            'judul_surat' => $template->judul_surat,
            'isi_pembuka' => $template->isi_pembuka,
            'isi_penutup' => $template->isi_penutup,
            'persyaratan' => $template->persyaratan,
        ]);
    }

    public function checkEligibility($jenisSuratId)
    {
        if (!Auth::user()->id_penduduk) {
            return response()->json([
                'valid'    => false,
                'errors'   => ['Akun Anda belum ditautkan dengan data NIK. Hubungi admin desa.'],
                'warnings' => [],
                'info'     => [],
                'status'   => 'Tidak Memenuhi Syarat',
            ]);
        }

        $jenisSurat = JenisSurat::find($jenisSuratId);
        if (!$jenisSurat) {
            return response()->json([
                'valid'    => true,
                'errors'   => [],
                'warnings' => [],
                'info'     => [],
                'status'   => 'OK',
            ]);
        }

        $penduduk = Auth::user()->penduduk;
        $service  = new ValidasiSuratService();
        $result   = $service->validate($penduduk, $jenisSurat->kode_surat);
        $result['status']     = $service->getStatusLabel($result);
        $result['kode_surat'] = $jenisSurat->kode_surat;

        return response()->json($result);
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_jenis_surat'     => 'required|exists:jenis_surats,id_jenis_surat',
            'keperluan'          => 'required|string|min:5',
            'file_persyaratan'   => 'required|array|min:1|max:5',
            'file_persyaratan.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'keperluan.min'             => 'Keperluan minimal harus 5 karakter.',
            'file_persyaratan.required' => 'Anda wajib melampirkan minimal 1 berkas persyaratan.',
            'file_persyaratan.min'      => 'Anda wajib melampirkan minimal 1 berkas persyaratan.',
            'file_persyaratan.*.mimes'  => 'Format berkas harus PDF, JPG, atau PNG.',
            'file_persyaratan.*.max'    => 'Ukuran setiap berkas maksimal 5 MB.',
        ]);

        if (!Auth::user()->id_penduduk) {
            return redirect()->route('dashboard')
                ->with('error', 'Akun belum ditautkan dengan NIK.');
        }

        $jenisSurat = JenisSurat::findOrFail($request->id_jenis_surat);
        $penduduk   = Auth::user()->penduduk;
        $service    = new ValidasiSuratService();
        $validasi   = $service->validate($penduduk, $jenisSurat->kode_surat);

        if (!$validasi['valid']) {
            return redirect()->back()
                ->withInput()
                ->with('validasi_errors', $validasi['errors'])
                ->with('error', 'Pengajuan ditolak: ' . implode(' ', $validasi['errors']));
        }

        $dataPemohon = $this->buildDataPemohon($request, $penduduk, $jenisSurat);

        $filePath = $request->hasFile('file_persyaratan')
            ? $this->storePersyaratanFiles($request->file('file_persyaratan'))
            : null;

        PengajuanSurat::create([
            'id_user'           => Auth::id(),
            'id_penduduk'       => $penduduk?->id_penduduk,
            'id_jenis_surat'    => $request->id_jenis_surat,
            'keperluan'         => $request->keperluan,
            'data_pemohon'      => $dataPemohon,
            'file_persyaratan'  => $filePath,
            'status'            => 'Menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        return redirect()->route('pengajuan.index')
            ->with('success', 'Pengajuan surat berhasil dikirim dan sedang menunggu verifikasi admin.');
    }

    public function show($id)
    {
        $pengajuan = PengajuanSurat::with(['jenisSurat', 'surat', 'user.penduduk'])
            ->where('id_user', Auth::id())
            ->findOrFail($id);

        return view('masyarakat.pengajuan.show', compact('pengajuan'));
    }

    public function edit($id)
    {
        $pengajuan = PengajuanSurat::where('id_user', Auth::id())
            ->where('status', 'Perbaikan')
            ->findOrFail($id);

        $jenisSurats = JenisSurat::all();
        $kop = KopSurat::getSettings();
        $ttd = TandaTangan::getSettings();

        return view('masyarakat.pengajuan.edit', compact('pengajuan', 'jenisSurats', 'kop', 'ttd'));
    }

    public function update(Request $request, $id)
    {
        $pengajuan = PengajuanSurat::where('id_user', Auth::id())
            ->where('status', 'Perbaikan')
            ->findOrFail($id);

        $request->validate([
            'id_jenis_surat'     => 'required|exists:jenis_surats,id_jenis_surat',
            'keperluan'          => 'required|string|min:5',
            'file_persyaratan'   => 'nullable|array|max:5',
            'file_persyaratan.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'keperluan.min'            => 'Keperluan minimal harus 5 karakter.',
            'file_persyaratan.*.mimes' => 'Format berkas harus PDF, JPG, atau PNG.',
            'file_persyaratan.*.max'   => 'Ukuran setiap berkas maksimal 5 MB.',
        ]);

        if (!Auth::user()->id_penduduk) {
            return redirect()->route('dashboard')->with('error', 'Akun belum ditautkan dengan NIK.');
        }

        $jenisSurat = JenisSurat::findOrFail($request->id_jenis_surat);
        $penduduk   = Auth::user()->penduduk;
        $service    = new ValidasiSuratService();
        $validasi   = $service->validate($penduduk, $jenisSurat->kode_surat);

        if (!$validasi['valid']) {
            return redirect()->back()
                ->withInput()
                ->with('validasi_errors', $validasi['errors'])
                ->with('error', 'Pengajuan ditolak: ' . implode(' ', $validasi['errors']));
        }

        $dataPemohonBaru = $this->buildDataPemohon($request, $penduduk, $jenisSurat, $pengajuan->data_pemohon ?? []);

        $filePath = $pengajuan->file_persyaratan;
        if ($request->hasFile('file_persyaratan')) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
            $filePath = $this->storePersyaratanFiles($request->file('file_persyaratan'));
        }

        $pengajuan->update([
            'id_penduduk'       => $penduduk?->id_penduduk,
            'id_jenis_surat'    => $request->id_jenis_surat,
            'keperluan'         => $request->keperluan,
            'data_pemohon'      => $dataPemohonBaru,
            'file_persyaratan'  => $filePath,
            'status'            => 'Menunggu',
            'keterangan'        => null,
            'tanggal_pengajuan' => now(),
        ]);

        return redirect()->route('pengajuan.index')
            ->with('success', 'Perbaikan pengajuan berhasil dikirim kembali untuk diverifikasi admin.');
    }

    private function buildDataPemohon(Request $request, ?Penduduk $penduduk, JenisSurat $jenisSurat, array $fallback = []): array
    {
        $defaultAlamat = $penduduk?->alamat ?: ($penduduk && $penduduk->alamat_lengkap !== '-' ? $penduduk->alamat_lengkap : null);
        $defaultTgl    = $penduduk?->tgl_lahir?->format('Y-m-d');

        $data = [
            'nama'              => $request->input('nama', $fallback['nama'] ?? $penduduk?->nama),
            'nik'               => $request->input('nik', $fallback['nik'] ?? $penduduk?->no_nik),
            'tempat_lahir'      => $request->input('tempat_lahir', $fallback['tempat_lahir'] ?? $penduduk?->tempat_lahir),
            'tanggal_lahir'     => $request->input('tanggal_lahir', $fallback['tanggal_lahir'] ?? $defaultTgl),
            'jenis_kelamin'     => $request->input('jenis_kelamin', $fallback['jenis_kelamin'] ?? $penduduk?->jenis_kelamin),
            'status_perkawinan' => $request->input('status_perkawinan', $fallback['status_perkawinan'] ?? $penduduk?->status_perkawinan ?? 'Belum Kawin'),
            'kewarganegaraan'   => $fallback['kewarganegaraan'] ?? $penduduk?->kewarganegaraan ?? 'WNI',
            'agama'             => $request->input('agama', $fallback['agama'] ?? $penduduk?->agama),
            'pekerjaan'         => $request->input('pekerjaan', $fallback['pekerjaan'] ?? $penduduk?->pekerjaan),
            'alamat'            => $request->input('alamat', $fallback['alamat'] ?? $defaultAlamat),
        ];

        $isSkm = strtoupper($jenisSurat->kode_surat ?? '') === 'SKM'
            || (int) $jenisSurat->id_jenis_surat === 4;

        if ($isSkm) {
            $data['kematian_hari']     = $request->input('kematian_hari');
            $data['kematian_tanggal']  = $request->input('kematian_tanggal');
            $data['kematian_tempat']   = $request->input('kematian_tempat');
            $data['kematian_penyebab'] = $request->input('kematian_penyebab');
            $data['kematian_jam']      = $request->input('kematian_jam');

            $data['pelapor_nama'] = $penduduk?->nama ?? Auth::user()->name;
            $data['pelapor_nik']  = $penduduk?->no_nik;

            $ttl = '-';
            if ($penduduk) {
                $tglLahir = $penduduk->tgl_lahir
                    ? Carbon::parse($penduduk->tgl_lahir)->translatedFormat('d F Y')
                    : '';
                $ttl = trim(($penduduk->tempat_lahir ? $penduduk->tempat_lahir . ', ' : '') . $tglLahir);
            }

            $data['pelapor_ttl']       = $ttl ?: '-';
            $data['pelapor_pekerjaan'] = $penduduk?->pekerjaan ?? '-';
            $data['pelapor_alamat']    = $defaultAlamat ?? '-';
            $data['pelapor_hubungan']  = $request->input('pelapor_hubungan', 'Keluarga');
        }

        return $data;
    }

    private function storePersyaratanFiles(array $files): string
    {
        if (count($files) === 1) {
            return $files[0]->store('persyaratan', 'public');
        }

        $zipName = 'persyaratan/' . uniqid('syarat_', true) . '.zip';
        $zipPath = storage_path('app/public/' . $zipName);

        if (!file_exists(dirname($zipPath))) {
            mkdir(dirname($zipPath), 0775, true);
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE) === true) {
            foreach ($files as $file) {
                $zip->addFile($file->getRealPath(), $file->getClientOriginalName());
            }
            $zip->close();
            return $zipName;
        }

        return $files[0]->store('persyaratan', 'public');
    }
}
