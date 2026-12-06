<?php

namespace App\Http\Controllers\KepalaDesa;

use App\Http\Controllers\Controller;
use App\Models\PengajuanSurat;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'perlu_ttd' => PengajuanSurat::where('status', 'Menunggu Kades')->count(),
            'disetujui' => PengajuanSurat::where('status', 'Disetujui')->count(),
            'ditolak'   => PengajuanSurat::where('status', 'Ditolak')->count(),
        ];

        $recentPengajuan = PengajuanSurat::with(['user.penduduk', 'penduduk', 'jenisSurat'])
            ->where('status', 'Menunggu Kades')
            ->latest('updated_at')
            ->limit(5)
            ->get();

        return view('kades.dashboard', compact('stats', 'recentPengajuan'));
    }
}
