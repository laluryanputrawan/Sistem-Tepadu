<?php

namespace App\Http\Controllers\KepalaDesa;

use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use App\Models\KopSurat;
use App\Models\PengajuanSurat;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);
        $nama = trim((string) $request->input('nama', ''));
        $status = (string) $request->input('status', '');
        $jenisSuratId = (string) $request->input('id_jenis_surat', '');

        $periode = Carbon::createFromDate($tahun, $bulan, 1);
        $jenisSurats = JenisSurat::orderBy('nama_surat')->get();

        $laporanPerJenis = $this->buildLaporanQuery($bulan, $tahun, $nama, $status, $jenisSuratId)->get();
        $summary = $this->buildSummary($bulan, $tahun, $jenisSuratId);

        $driver = DB::getDriverName();
        $yearExpr = $driver === 'sqlite' ? "CAST(strftime('%Y', tanggal_pengajuan) AS INTEGER)" : 'YEAR(tanggal_pengajuan)';

        $tahunList = PengajuanSurat::selectRaw("{$yearExpr} as tahun")
            ->groupBy('tahun')
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->toArray();

        if (!in_array((int) now()->year, $tahunList, true)) {
            array_unshift($tahunList, (int) now()->year);
        }

        return view('kades.laporan.index', compact(
            'laporanPerJenis',
            'summary',
            'bulan',
            'tahun',
            'tahunList',
            'periode',
            'nama',
            'status',
            'jenisSurats',
            'jenisSuratId'
        ));
    }

    public function cetak(Request $request)
    {
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);
        $nama = trim((string) $request->input('nama', ''));
        $status = (string) $request->input('status', '');
        $jenisSuratId = (string) $request->input('id_jenis_surat', '');
        $periode = Carbon::createFromDate($tahun, $bulan, 1);

        $laporanPerJenis = $this->buildLaporanQuery($bulan, $tahun, $nama, $status, $jenisSuratId)->get();
        $summary = $this->buildSummary($bulan, $tahun, $jenisSuratId, $status);

        $jenisSuratNama = $jenisSuratId ? JenisSurat::find($jenisSuratId)?->nama_surat : null;
        $kopSurat = KopSurat::getSettings();

        return view('kades.laporan.cetak', compact(
            'laporanPerJenis',
            'summary',
            'bulan',
            'tahun',
            'periode',
            'kopSurat',
            'nama',
            'status',
            'jenisSuratId',
            'jenisSuratNama'
        ));
    }

    public function eksporExcel(Request $request)
    {
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);
        $nama = trim((string) $request->input('nama', ''));
        $status = (string) $request->input('status', '');
        $jenisSuratId = (string) $request->input('id_jenis_surat', '');
        $periode = Carbon::createFromDate($tahun, $bulan, 1);

        $pengajuans = PengajuanSurat::whereMonth('tanggal_pengajuan', $bulan)
            ->whereYear('tanggal_pengajuan', $tahun)
            ->whereIn('status', ['Menunggu Kades', 'Disetujui', 'Ditolak'])
            ->with(['user.penduduk', 'penduduk', 'jenisSurat'])
            ->orderBy('tanggal_pengajuan')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($jenisSuratId, fn ($q) => $q->where('id_jenis_surat', $jenisSuratId))
            ->when($nama, fn ($q) => $this->applyNamaFilter($q, $nama))
            ->get();

        $namaBulan = $periode->translatedFormat('F');
        $filename = "Laporan_Surat_Kades_{$namaBulan}_{$tahun}.csv";

        $headers = [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($pengajuans) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");
            fputs($file, "sep=;\n");

            fputcsv($file, [
                'No',
                'Tanggal Pengajuan',
                'Nama Pemohon',
                'NIK Pemohon',
                'Jenis Surat',
                'Keperluan',
                'Status',
            ], ';');

            foreach ($pengajuans as $i => $p) {
                $penduduk = $p->resolved_penduduk;
                $dp = $p->data_pemohon ?? [];
                $namaPemohon = $dp['nama'] ?? ($penduduk?->nama ?? ($p->user?->name ?? '-'));
                $nikPemohon = $dp['nik'] ?? ($penduduk?->no_nik ?? '-');

                if ($nikPemohon !== '-' && strlen($nikPemohon) > 10) {
                    $nikPemohon = "'" . $nikPemohon;
                }

                fputcsv($file, [
                    $i + 1,
                    Carbon::parse($p->tanggal_pengajuan)->format('d-m-Y H:i'),
                    $namaPemohon,
                    $nikPemohon,
                    $p->jenisSurat->nama_surat ?? '-',
                    $p->keperluan,
                    $p->status,
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function buildLaporanQuery(int $bulan, int $tahun, string $nama, string $status, string $jenisSuratId)
    {
        return JenisSurat::withCount([
            'pengajuanSurats as total' => function ($q) use ($bulan, $tahun) {
                $q->whereMonth('tanggal_pengajuan', $bulan)
                    ->whereYear('tanggal_pengajuan', $tahun)
                    ->whereIn('status', ['Menunggu Kades', 'Disetujui', 'Ditolak']);
            },
            'pengajuanSurats as disetujui' => function ($q) use ($bulan, $tahun) {
                $q->whereMonth('tanggal_pengajuan', $bulan)
                    ->whereYear('tanggal_pengajuan', $tahun)
                    ->where('status', 'Disetujui');
            },
            'pengajuanSurats as menunggu' => function ($q) use ($bulan, $tahun) {
                $q->whereMonth('tanggal_pengajuan', $bulan)
                    ->whereYear('tanggal_pengajuan', $tahun)
                    ->where('status', 'Menunggu Kades');
            },
            'pengajuanSurats as ditolak' => function ($q) use ($bulan, $tahun) {
                $q->whereMonth('tanggal_pengajuan', $bulan)
                    ->whereYear('tanggal_pengajuan', $tahun)
                    ->where('status', 'Ditolak');
            },
        ])->with([
            'pengajuanSurats' => function ($q) use ($bulan, $tahun, $nama, $status) {
                $q->whereMonth('tanggal_pengajuan', $bulan)
                    ->whereYear('tanggal_pengajuan', $tahun)
                    ->whereIn('status', ['Menunggu Kades', 'Disetujui', 'Ditolak'])
                    ->with(['user.penduduk', 'penduduk'])
                    ->orderBy('tanggal_pengajuan')
                    ->when($status, fn ($sq) => $sq->where('status', $status))
                    ->when($nama, fn ($sq) => $this->applyNamaFilter($sq, $nama));
            },
        ])->when($jenisSuratId, fn ($q) => $q->where('id_jenis_surat', $jenisSuratId));
    }

    private function buildSummary(int $bulan, int $tahun, string $jenisSuratId, string $status = '')
    {
        return PengajuanSurat::whereMonth('tanggal_pengajuan', $bulan)
            ->whereYear('tanggal_pengajuan', $tahun)
            ->whereIn('status', ['Menunggu Kades', 'Disetujui', 'Ditolak'])
            ->when($jenisSuratId, fn ($q) => $q->where('id_jenis_surat', $jenisSuratId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'Disetujui' THEN 1 ELSE 0 END) as disetujui,
                SUM(CASE WHEN status = 'Menunggu Kades' THEN 1 ELSE 0 END) as menunggu,
                SUM(CASE WHEN status = 'Ditolak' THEN 1 ELSE 0 END) as ditolak
            ")
            ->first();
    }

    private function applyNamaFilter($query, string $nama): void
    {
        $query->where(function ($outer) use ($nama) {
            $outer->whereHas('penduduk', fn ($pq) => $pq->where('nama', 'like', "%{$nama}%")->orWhere('no_nik', 'like', "%{$nama}%"))
                ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$nama}%")
                    ->orWhereHas('penduduk', fn ($pq) => $pq->where('nama', 'like', "%{$nama}%")->orWhere('no_nik', 'like', "%{$nama}%")));
        });
    }
}
