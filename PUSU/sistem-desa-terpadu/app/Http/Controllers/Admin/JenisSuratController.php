<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesMasterSuratContext;
use App\Http\Controllers\Controller;
use App\Models\JenisSurat;
use Illuminate\Http\Request;

class JenisSuratController extends Controller
{
    use ResolvesMasterSuratContext;

    public function index(Request $request)
    {
        $search = $request->input('search');

        $jenisSurats = JenisSurat::when($search, function ($query) use ($search) {
            $query->where('kode_surat', 'like', '%' . $search . '%')
                ->orWhere('nama_surat', 'like', '%' . $search . '%');
        })->latest()->paginate(10)->appends($request->query());

        return view('admin.jenis_surat.index', [
            'jenisSurats' => $jenisSurats,
            'search'      => $search,
            'routePrefix' => $this->masterSuratRoutePrefix('jenis_surat'),
            'isReadOnly'  => $this->isMasterSuratReadOnly(),
        ]);
    }

    public function create()
    {
        $this->abortIfMasterSuratReadOnly();
        $routePrefix = $this->masterSuratRoutePrefix('jenis_surat');

        return view('admin.jenis_surat.create', compact('routePrefix'));
    }

    public function store(Request $request)
    {
        $this->abortIfMasterSuratReadOnly();
        $validatedData = $request->validate([
            'kode_surat' => 'required|string|max:20|unique:jenis_surats,kode_surat',
            'nama_surat' => 'required|string|max:150',
        ]);

        JenisSurat::create($validatedData);

        return redirect()->route($this->masterSuratRoutePrefix('jenis_surat') . '.index')
            ->with('success', 'Jenis Surat berhasil ditambahkan.');
    }

    public function edit(string $id)
    {
        $this->abortIfMasterSuratReadOnly();
        $jenisSurat = JenisSurat::findOrFail($id);
        $routePrefix = $this->masterSuratRoutePrefix('jenis_surat');

        return view('admin.jenis_surat.edit', compact('jenisSurat', 'routePrefix'));
    }

    public function update(Request $request, string $id)
    {
        $this->abortIfMasterSuratReadOnly();
        $validatedData = $request->validate([
            'kode_surat' => 'required|string|max:20|unique:jenis_surats,kode_surat,' . $id . ',id_jenis_surat',
            'nama_surat' => 'required|string|max:150',
        ]);

        JenisSurat::findOrFail($id)->update($validatedData);

        return redirect()->route($this->masterSuratRoutePrefix('jenis_surat') . '.index')
            ->with('success', 'Jenis Surat berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $this->abortIfMasterSuratReadOnly();
        JenisSurat::findOrFail($id)->delete();

        return redirect()->route($this->masterSuratRoutePrefix('jenis_surat') . '.index')
            ->with('success', 'Jenis Surat berhasil dihapus.');
    }
}
