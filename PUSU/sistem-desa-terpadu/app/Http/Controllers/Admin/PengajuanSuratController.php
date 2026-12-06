<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Models\Penduduk;
use App\Models\PengajuanSurat;
use App\Services\SuratGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PengajuanSuratController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $pengajuans = PengajuanSurat::with(['user', 'user.penduduk', 'penduduk', 'jenisSurat', 'surat'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('penduduk', function ($pq) use ($search) {
                        $pq->where('nama', 'like', '%' . $search . '%')
                            ->orWhere('no_nik', 'like', '%' . $search . '%');
                    })->orWhereHas('user.penduduk', function ($pq) use ($search) {
                        $pq->where('nama', 'like', '%' . $search . '%')
                            ->orWhere('no_nik', 'like', '%' . $search . '%');
                    })->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', '%' . $search . '%');
                    })->orWhereHas('jenisSurat', function ($jq) use ($search) {
                        $jq->where('nama_surat', 'like', '%' . $search . '%');
                    });
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest('id_pengajuan_surat')
            ->paginate(10)
            ->appends($request->query());

        return view('admin.pengajuan_surat.index', compact('pengajuans', 'search', 'status'));
    }

    public function create()
    {
        $penduduks = Penduduk::orderBy('nama')->get();
        $jenisSurats = JenisSurat::orderBy('id_jenis_surat')->get();

        return view('admin.pengajuan_surat.create', compact('penduduks', 'jenisSurats'));
    }

    public function store(Request $request, SuratGeneratorService $generator)
    {
        $request->validate([
            'id_penduduk'      => 'required|exists:penduduks,id_penduduk',
            'id_jenis_surat'   => 'required|exists:jenis_surats,id_jenis_surat',
            'keperluan'        => 'required|string|min:3',
            'file_persyaratan.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $penduduk = Penduduk::findOrFail($request->id_penduduk);
        $jenisSurat = JenisSurat::findOrFail($request->id_jenis_surat);

        $dataPemohon = [
            'nama'              => $request->input('nama', $penduduk->nama),
            'nik'               => $request->input('nik', $penduduk->no_nik),
            'tempat_lahir'      => $request->input('tempat_lahir', $penduduk->tempat_lahir),
            'tanggal_lahir'     => $request->input('tanggal_lahir', optional($penduduk->tgl_lahir)->format('Y-m-d')),
            'jenis_kelamin'     => $request->input('jenis_kelamin', $penduduk->jenis_kelamin),
            'status_perkawinan' => $request->input('status_perkawinan', $penduduk->status_perkawinan ?? 'Belum Kawin'),
            'kewarganegaraan'   => $request->input('kewarganegaraan', $penduduk->kewarganegaraan ?? 'WNI'),
            'agama'             => $request->input('agama', $penduduk->agama),
            'pekerjaan'         => $request->input('pekerjaan', $penduduk->pekerjaan),
            'alamat'            => $request->input('alamat', $penduduk->alamat_lengkap),
        ];

        if ($jenisSurat->kode_surat === 'SKM' || (int) $jenisSurat->id_jenis_surat === 4) {
            foreach ([
                'kematian_hari', 'kematian_tanggal', 'kematian_jam', 'kematian_tempat', 'kematian_penyebab',
                'pelapor_nama', 'pelapor_nik', 'pelapor_ttl', 'pelapor_pekerjaan', 'pelapor_alamat', 'pelapor_hubungan',
            ] as $field) {
                $dataPemohon[$field] = $request->input($field);
            }
        }

        $filePath = null;
        $files = $request->file('file_persyaratan', []);
        if (!is_array($files)) {
            $files = $files ? [$files] : [];
        }
        $files = array_values(array_filter($files));

        if (count($files) === 1) {
            $filePath = $files[0]->store('persyaratan', 'public');
        } elseif (count($files) > 1) {
            $zipName = 'persyaratan/syarat_' . time() . '_' . uniqid() . '.zip';
            $zipAbsPath = storage_path('app/public/' . $zipName);
            if (!is_dir(dirname($zipAbsPath))) {
                mkdir(dirname($zipAbsPath), 0775, true);
            }
            $zip = new \ZipArchive();
            if ($zip->open($zipAbsPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                foreach ($files as $idx => $file) {
                    $zip->addFile($file->getRealPath(), ($idx + 1) . '_' . $file->getClientOriginalName());
                }
                $zip->close();
                $filePath = $zipName;
            }
        }

        $pengajuan = PengajuanSurat::create([
            'id_user'           => $penduduk->user?->id_user ?? (Auth::guard('web')->check() ? Auth::guard('web')->id() : null),
            'id_penduduk'       => $penduduk->id_penduduk,
            'id_jenis_surat'    => $jenisSurat->id_jenis_surat,
            'keperluan'         => $request->keperluan,
            'data_pemohon'      => $dataPemohon,
            'file_persyaratan'  => $filePath,
            'status'            => 'Menunggu',
            'tanggal_pengajuan' => now(),
        ]);

        if ($request->boolean('terbitkan_langsung')) {
            $surat = $generator->generateAndApprove($pengajuan);

            return redirect()->route('admin.pengajuan_surat.show', $pengajuan->id_pengajuan_surat)
                ->with('success', "Surat berhasil dibuat & diterbitkan (Nomor: {$surat->nomor_surat}).");
        }

        return redirect()->route('admin.pengajuan_surat.show', $pengajuan->id_pengajuan_surat)
            ->with('success', 'Pengajuan surat berhasil ditambahkan.');
    }

    public function show(string $id)
    {
        $pengajuan = PengajuanSurat::with(['user', 'user.penduduk', 'penduduk', 'jenisSurat', 'surat'])->findOrFail($id);

        $zipEntries = [];
        $filePath = $pengajuan->file_persyaratan;
        if ($filePath && str_ends_with(strtolower($filePath), '.zip')) {
            $zipAbsPath = storage_path('app/public/' . $filePath);
            if (file_exists($zipAbsPath)) {
                $zip = new \ZipArchive();
                if ($zip->open($zipAbsPath) === true) {
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $stat = $zip->statIndex($i);
                        $zipEntries[] = [
                            'index' => $i,
                            'name'  => $stat['name'],
                            'size'  => $stat['size'],
                        ];
                    }
                    $zip->close();
                }
            }
        }

        return view('admin.pengajuan_surat.show', compact('pengajuan', 'zipEntries'));
    }

    public function downloadSyarat(string $id, int $index)
    {
        $pengajuan = PengajuanSurat::findOrFail($id);
        $filePath = $pengajuan->file_persyaratan;

        abort_if(!$filePath, 404, 'File tidak ditemukan.');

        $zipAbsPath = storage_path('app/public/' . $filePath);
        abort_if(!file_exists($zipAbsPath), 404, 'Arsip tidak ditemukan.');

        $zip = new \ZipArchive();
        abort_if($zip->open($zipAbsPath) !== true, 500, 'Gagal membuka arsip.');

        $stat = $zip->statIndex($index);
        abort_if(!$stat, 404, 'File dalam arsip tidak ditemukan.');

        $content = $zip->getFromIndex($index);
        $fileName = $stat['name'];
        $zip->close();

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf'         => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            default       => 'application/octet-stream',
        };

        return response($content, 200)
            ->header('Content-Type', $mime)
            ->header('Content-Disposition', 'inline; filename="' . $fileName . '"');
    }

    public function verify(Request $request, string $id, SuratGeneratorService $generator)
    {
        $request->validate([
            'status'     => 'required|in:Disetujui,Menunggu Kades,Ditolak,Perbaikan',
            'keterangan' => 'nullable|string',
        ]);

        $pengajuan = PengajuanSurat::with(['user', 'user.penduduk', 'penduduk', 'jenisSurat'])->findOrFail($id);

        if ($request->status === 'Disetujui') {
            $pengajuan->keterangan = $request->keterangan;
            $surat = $generator->generateAndApprove($pengajuan);

            return redirect()->route('admin.pengajuan_surat.show', $pengajuan->id_pengajuan_surat)
                ->with('success', "Surat berhasil disetujui & diterbitkan PDF resmi (Nomor: {$surat->nomor_surat}).");
        }

        $pengajuan->status = $request->status;
        $pengajuan->keterangan = $request->keterangan;
        $pengajuan->save();

        if ($request->status === 'Menunggu Kades') {
            return redirect()->route('admin.pengajuan_surat.index')->with('success', 'Pengajuan diteruskan ke Kepala Desa untuk ditandatangani.');
        }

        if ($request->status === 'Perbaikan') {
            return redirect()->route('admin.pengajuan_surat.index')->with('success', 'Status pengajuan dikembalikan ke warga untuk perbaikan.');
        }

        return redirect()->route('admin.pengajuan_surat.index')->with('success', 'Status pengajuan surat berhasil ditolak.');
    }
}
