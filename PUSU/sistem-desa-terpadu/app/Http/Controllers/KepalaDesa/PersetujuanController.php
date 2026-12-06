<?php

namespace App\Http\Controllers\KepalaDesa;

use App\Http\Controllers\Controller;
use App\Models\PengajuanSurat;
use App\Services\SuratGeneratorService;
use Illuminate\Http\Request;

class PersetujuanController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $pengajuans = PengajuanSurat::with(['user', 'user.penduduk', 'penduduk', 'jenisSurat', 'surat'])
            ->whereIn('status', ['Menunggu Kades', 'Disetujui', 'Ditolak'])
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
            ->latest('updated_at')
            ->paginate(10)
            ->appends($request->query());

        return view('kades.persetujuan.index', compact('pengajuans', 'search', 'status'));
    }

    public function show($id)
    {
        $pengajuan = PengajuanSurat::with(['user', 'user.penduduk', 'penduduk', 'jenisSurat', 'surat'])
            ->whereIn('status', ['Menunggu Kades', 'Disetujui', 'Ditolak'])
            ->findOrFail($id);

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

        return view('kades.persetujuan.show', compact('pengajuan', 'zipEntries'));
    }

    public function downloadSyarat($id, int $index)
    {
        $pengajuan = PengajuanSurat::findOrFail($id);
        $filePath = $pengajuan->file_persyaratan;

        abort_if(!$filePath, 404);
        $zipAbsPath = storage_path('app/public/' . $filePath);
        abort_if(!file_exists($zipAbsPath), 404);

        $zip = new \ZipArchive();
        abort_if($zip->open($zipAbsPath) !== true, 500);

        $stat = $zip->statIndex($index);
        abort_if(!$stat, 404);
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

    public function setuju(Request $request, $id, SuratGeneratorService $generator)
    {
        $pengajuan = PengajuanSurat::with(['user', 'user.penduduk', 'penduduk', 'jenisSurat'])
            ->findOrFail($id);

        if ($pengajuan->status !== 'Menunggu Kades') {
            return back()->with('error', 'Status pengajuan tidak valid untuk disetujui.');
        }

        $surat = $generator->generateAndApprove($pengajuan);

        return redirect()->route('kades.persetujuan.index')
            ->with('success', "Surat berhasil disetujui dan ditandatangani (Nomor: {$surat->nomor_surat}).");
    }

    public function tolak(Request $request, $id)
    {
        $request->validate([
            'keterangan' => 'required|string|min:5',
        ], [
            'keterangan.required' => 'Alasan penolakan wajib diisi.',
            'keterangan.min'      => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $pengajuan = PengajuanSurat::findOrFail($id);

        if ($pengajuan->status !== 'Menunggu Kades') {
            return back()->with('error', 'Status pengajuan tidak valid untuk ditolak.');
        }

        $pengajuan->status = 'Ditolak';
        $pengajuan->keterangan = $request->keterangan;
        $pengajuan->save();

        return redirect()->route('kades.persetujuan.index')
            ->with('success', 'Pengajuan surat telah ditolak.');
    }
}
