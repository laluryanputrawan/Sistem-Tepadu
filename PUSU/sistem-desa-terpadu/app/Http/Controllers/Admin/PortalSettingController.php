<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortalSetting;
use App\Models\TemplateSurat;
use Illuminate\Http\Request;

class PortalSettingController extends Controller
{
    public function edit()
    {
        $portal = PortalSetting::getSettings();
        $activeTemplates = TemplateSurat::with('jenisSurat')
            ->where('status', 'Aktif')
            ->orderBy('id_template_surat')
            ->get();
        $totalTemplates = TemplateSurat::count();

        return view('admin.portal_setting.edit', compact('portal', 'activeTemplates', 'totalTemplates'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'nama_desa'          => 'required|string|max:150',
            'hero_judul'         => 'required|string|max:255',
            'hero_deskripsi'     => 'nullable|string|max:1000',
            'pengumuman_label'   => 'nullable|string|max:60',
            'pengumuman_judul'   => 'nullable|string|max:255',
            'pengumuman_hari'    => 'nullable|string|max:150',
            'pengumuman_waktu'   => 'nullable|string|max:150',
            'pengumuman_catatan' => 'nullable|string|max:1000',
            'layanan_judul'      => 'required|string|max:255',
            'layanan_subjudul'   => 'nullable|string|max:500',
            'footer_nama'        => 'required|string|max:255',
            'footer_alamat'      => 'nullable|string|max:255',
            'footer_copyright'   => 'nullable|string|max:255',
        ]);

        $portal = PortalSetting::getSettings();
        $portal->update([
            'nama_desa'          => $validated['nama_desa'],
            'hero_judul'         => $validated['hero_judul'],
            'hero_deskripsi'     => $validated['hero_deskripsi'] ?? null,
            'pengumuman_aktif'   => $request->boolean('pengumuman_aktif'),
            'pengumuman_label'   => $validated['pengumuman_label'] ?: 'Pengumuman',
            'pengumuman_judul'   => $validated['pengumuman_judul'] ?? null,
            'pengumuman_hari'    => $validated['pengumuman_hari'] ?? null,
            'pengumuman_waktu'   => $validated['pengumuman_waktu'] ?? null,
            'pengumuman_catatan' => $validated['pengumuman_catatan'] ?? null,
            'layanan_aktif'      => $request->boolean('layanan_aktif'),
            'layanan_judul'      => $validated['layanan_judul'],
            'layanan_subjudul'   => $validated['layanan_subjudul'] ?? null,
            'footer_aktif'       => $request->boolean('footer_aktif'),
            'footer_nama'        => $validated['footer_nama'],
            'footer_alamat'      => $validated['footer_alamat'] ?? null,
            'footer_copyright'   => $validated['footer_copyright'] ?? null,
        ]);

        return redirect()->route('admin.portal_setting.edit')
            ->with('success', 'Konfigurasi tampilan portal berhasil diperbarui.');
    }
}
