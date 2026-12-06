<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Penduduk;
use App\Models\PengajuanSurat;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_penduduk'      => Penduduk::count(),
            'total_pengajuan'     => PengajuanSurat::count(),
            'pengajuan_disetujui' => PengajuanSurat::where('status', 'Disetujui')->count(),
            'pengajuan_menunggu'  => PengajuanSurat::where('status', 'Menunggu')->count(),
        ];

        return view('admin.dashboard', compact('stats'));
    }
}
