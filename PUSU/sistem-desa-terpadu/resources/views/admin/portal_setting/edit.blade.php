<x-app-layout>
    <x-slot name="header">Konfigurasi Portal</x-slot>

    @if(session('success'))
        <div class="alert-success">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert-error">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ $errors->first() }}
        </div>
    @endif

    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px">
        <div>
            <h2 style="font-size:1.1rem;font-weight:800;color:#111827">Pengaturan Tampilan Portal Publik</h2>
            <p style="font-size:.82rem;color:#6b7280">Atur pengumuman berjalan, judul portal, tampilan seksi jenis surat (dari template aktif), dan footer.</p>
        </div>
        <a href="{{ route('portal') }}" target="_blank" class="btn btn-outline">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            Lihat Portal
        </a>
    </div>

    <form action="{{ route('admin.portal_setting.update') }}" method="POST">
        @csrf
        @method('PATCH')

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5" style="margin-bottom:20px">

            {{-- 1. Pengumuman (Running Text) --}}
            <div class="g-card" style="box-shadow:0 1px 4px rgba(0,0,0,.07)">
                <div class="g-card-header">
                    <div>
                        <h3>Pengumuman Portal</h3>
                        <p>Teks berjalan (marquee) di bawah navbar portal</p>
                    </div>
                    <label style="display:flex;align-items:center;gap:6px;font-size:.78rem;font-weight:700;color:#15803d;cursor:pointer">
                        <input type="checkbox" name="pengumuman_aktif" value="1" {{ old('pengumuman_aktif', $portal->pengumuman_aktif) ? 'checked' : '' }}>
                        Tampilkan
                    </label>
                </div>
                <div style="padding:20px;display:flex;flex-direction:column;gap:14px">
                    <div>
                        <label class="f-label">Label Badge Kiri</label>
                        <input type="text" name="pengumuman_label" class="f-input" value="{{ old('pengumuman_label', $portal->pengumuman_label) }}" placeholder="Pengumuman">
                    </div>
                    <div>
                        <label class="f-label">Judul / Pembuka Pengumuman</label>
                        <input type="text" name="pengumuman_judul" class="f-input" value="{{ old('pengumuman_judul', $portal->pengumuman_judul) }}" placeholder="Jam Operasional Pelayanan Kantor Desa Karombo:">
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label class="f-label">Hari Layanan (Opsional)</label>
                            <input type="text" name="pengumuman_hari" class="f-input" value="{{ old('pengumuman_hari', $portal->pengumuman_hari) }}" placeholder="Senin - Jumat">
                        </div>
                        <div>
                            <label class="f-label">Jam Layanan (Opsional)</label>
                            <input type="text" name="pengumuman_waktu" class="f-input" value="{{ old('pengumuman_waktu', $portal->pengumuman_waktu) }}" placeholder="08:00 - 15:30 WITA">
                        </div>
                    </div>
                    <div>
                        <label class="f-label">Catatan / Isi Pengumuman Tambahan</label>
                        <textarea name="pengumuman_catatan" rows="3" class="f-input" style="resize:vertical" placeholder="Pengajuan surat online dapat dilakukan 24 jam via portal ini...">{{ old('pengumuman_catatan', $portal->pengumuman_catatan) }}</textarea>
                        <p style="font-size:.72rem;color:#9ca3af;margin-top:4px">Kolom yang dikosongkan tidak akan ditampilkan di teks berjalan.</p>
                    </div>
                </div>
            </div>

            {{-- 2. Header & Footer Portal --}}
            <div style="display:flex;flex-direction:column;gap:20px">
                <div class="g-card" style="box-shadow:0 1px 4px rgba(0,0,0,.07)">
                    <div class="g-card-header">
                        <div>
                            <h3>Identitas &amp; Hero Portal</h3>
                            <p>Teks utama bagian atas halaman depan</p>
                        </div>
                    </div>
                    <div style="padding:20px;display:flex;flex-direction:column;gap:14px">
                        <div>
                            <label class="f-label">Nama Desa <span style="color:#dc2626">*</span></label>
                            <input type="text" name="nama_desa" class="f-input" value="{{ old('nama_desa', $portal->nama_desa) }}" required>
                        </div>
                        <div>
                            <label class="f-label">Judul Hero <span style="color:#dc2626">*</span></label>
                            <input type="text" name="hero_judul" class="f-input" value="{{ old('hero_judul', $portal->hero_judul) }}" required>
                        </div>
                        <div>
                            <label class="f-label">Deskripsi Hero</label>
                            <textarea name="hero_deskripsi" rows="2" class="f-input" style="resize:vertical">{{ old('hero_deskripsi', $portal->hero_deskripsi) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="g-card" style="box-shadow:0 1px 4px rgba(0,0,0,.07)">
                    <div class="g-card-header">
                        <div>
                            <h3>Footer Portal</h3>
                            <p>Informasi kantor &amp; hak cipta di bagian bawah portal</p>
                        </div>
                        <label style="display:flex;align-items:center;gap:6px;font-size:.78rem;font-weight:700;color:#15803d;cursor:pointer">
                            <input type="checkbox" name="footer_aktif" value="1" {{ old('footer_aktif', $portal->footer_aktif) ? 'checked' : '' }}>
                            Tampilkan
                        </label>
                    </div>
                    <div style="padding:20px;display:flex;flex-direction:column;gap:14px">
                        <div>
                            <label class="f-label">Nama Kantor / Instansi Footer <span style="color:#dc2626">*</span></label>
                            <input type="text" name="footer_nama" class="f-input" value="{{ old('footer_nama', $portal->footer_nama) }}" required>
                        </div>
                        <div>
                            <label class="f-label">Alamat Footer</label>
                            <input type="text" name="footer_alamat" class="f-input" value="{{ old('footer_alamat', $portal->footer_alamat) }}">
                        </div>
                        <div>
                            <label class="f-label">Teks Copyright</label>
                            <input type="text" name="footer_copyright" class="f-input" value="{{ old('footer_copyright', $portal->footer_copyright) }}">
                            <p style="font-size:.72rem;color:#9ca3af;margin-top:4px">Tahun (&copy; {{ date('Y') }}) ditambahkan otomatis di depan teks.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Jenis Surat (Otomatis dari Template Surat) --}}
        <div class="g-card" style="box-shadow:0 1px 4px rgba(0,0,0,.07);margin-bottom:20px">
            <div class="g-card-header">
                <div>
                    <h3>Seksi Jenis Layanan Surat (Otomatis dari Template Surat)</h3>
                    <p>Daftar kartu di portal mengikuti Template Surat berstatus <strong>Aktif</strong> ({{ $activeTemplates->count() }} aktif dari {{ $totalTemplates }} total template)</p>
                </div>
                <div style="display:flex;align-items:center;gap:14px">
                    <label style="display:flex;align-items:center;gap:6px;font-size:.78rem;font-weight:700;color:#15803d;cursor:pointer">
                        <input type="checkbox" name="layanan_aktif" value="1" {{ old('layanan_aktif', $portal->layanan_aktif) ? 'checked' : '' }}>
                        Tampilkan Seksi Ini
                    </label>
                    <a href="{{ route('admin.template_surat.index') }}" class="btn btn-sm btn-yellow">Kelola Template Surat</a>
                </div>
            </div>
            <div style="padding:20px">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4" style="margin-bottom:18px">
                    <div>
                        <label class="f-label">Judul Seksi Jenis Surat <span style="color:#dc2626">*</span></label>
                        <input type="text" name="layanan_judul" class="f-input" value="{{ old('layanan_judul', $portal->layanan_judul) }}" required>
                    </div>
                    <div>
                        <label class="f-label">Subjudul Seksi Jenis Surat</label>
                        <input type="text" name="layanan_subjudul" class="f-input" value="{{ old('layanan_subjudul', $portal->layanan_subjudul) }}">
                    </div>
                </div>

                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px">
                    <p style="font-size:.75rem;font-weight:700;color:#475569;margin-bottom:10px;text-transform:uppercase;letter-spacing:.05em">
                        Preview Kartu Layanan yang Tampil di Portal ({{ $activeTemplates->count() }} Template Aktif)
                    </p>
                    @if($activeTemplates->isEmpty())
                        <p style="font-size:.82rem;color:#94a3b8;font-style:italic">Belum ada Template Surat aktif. Tambahkan template di menu Template Surat agar kartu jenis surat muncul di portal.</p>
                    @else
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px">
                            @foreach($activeTemplates as $tpl)
                                <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px">
                                    <span style="display:inline-block;font-size:.65rem;font-weight:700;color:#15803d;background:#dcfce7;padding:2px 8px;border-radius:99px;text-transform:uppercase">
                                        {{ $tpl->jenisSurat->kode_surat ?? 'SURAT' }}
                                    </span>
                                    <p style="font-size:.82rem;font-weight:700;color:#111827;margin-top:6px">
                                        {{ $tpl->nama_surat ?: ($tpl->jenisSurat->nama_surat ?? $tpl->judul_surat) }}
                                    </p>
                                    <p style="font-size:.72rem;color:#6b7280;margin-top:3px;line-height:1.4">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($tpl->keterangan ?: 'Layanan pembuatan surat desa.'), 75) }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px">
            <button type="submit" class="btn btn-primary" style="padding:11px 24px">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                Simpan Konfigurasi Portal
            </button>
        </div>
    </form>
</x-app-layout>
