<?php

namespace App\Http\Controllers\KepalaDesa;

use App\Http\Controllers\Controller;
use App\Models\KopSurat;
use App\Models\TandaTangan;
use App\Models\TemplateSurat;
use Illuminate\Http\Request;

class TemplateSuratController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $templates = TemplateSurat::with('jenisSurat')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_surat', 'like', '%' . $search . '%')
                        ->orWhere('keterangan', 'like', '%' . $search . '%')
                        ->orWhereHas('jenisSurat', function ($sub) use ($search) {
                            $sub->where('nama_surat', 'like', '%' . $search . '%');
                        });
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(10)
            ->appends($request->query());

        return view('admin.template_surat.index', [
            'templates'   => $templates,
            'search'      => $search,
            'status'      => $status,
            'routePrefix' => 'kades.template_surat',
            'isReadOnly'  => true,
        ]);
    }

    public function show(string $id)
    {
        $template = TemplateSurat::with('jenisSurat')->findOrFail($id);
        $kopSurat = KopSurat::getSettings();
        $tandaTangan = TandaTangan::getSettings();

        return view('kades.template_surat.show', compact('template', 'kopSurat', 'tandaTangan'));
    }
}
