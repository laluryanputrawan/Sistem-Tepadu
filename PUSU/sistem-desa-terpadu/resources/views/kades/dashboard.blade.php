<x-app-layout>
    <x-slot name="header">Dashboard Kepala Desa</x-slot>

    {{-- Gradient Header --}}
    <div style="box-shadow:0 1px 4px rgba(0,0,0,.08);background:#0f4c2a;border-radius:16px;overflow:hidden;margin-bottom:24px;position:relative">
        <div style="position:absolute;inset:0;opacity:.07;background-image:url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100' height='100'%3E%3Ccircle cx='50' cy='50' r='40' stroke='white' stroke-width='1' fill='none'/%3E%3C/svg%3E\");background-size:100px"></div>
        <div style="padding:28px 32px;position:relative;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px">
            <div>
                <p style="color:#86efac;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;margin-bottom:6px">Sistem Layanan Surat · Desa Karombo</p>
                <h1 style="color:#fff;font-size:1.55rem;font-weight:800;letter-spacing:-.02em;margin-bottom:6px">
                    Selamat Datang, {{ Auth::user()->name }}
                </h1>
                <p style="color:rgba(255,255,255,.72);font-size:.85rem;max-width:520px;line-height:1.5">
                    Pantau statistik surat dan setujui permohonan surat dari masyarakat dengan cepat dan praktis.
                </p>
            </div>
            <div style="background:#eab308;border-radius:14px;padding:14px;box-shadow:0 4px 12px rgba(234,179,8,.3)">
                <svg width="28" height="28" fill="#15803d" viewBox="0 0 20 20"><path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.838L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.838l-7-3z"/></svg>
            </div>
        </div>
    </div>

    {{-- Stat Cards --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(250px, 1fr));gap:16px;margin-bottom:24px">
        <div class="g-card" style="box-shadow:0 1px 4px rgba(0,0,0,.07);padding:24px;border-bottom:3px solid #eab308">
            <div style="display:flex;justify-content:space-between;align-items:flex-start">
                <div>
                    <h3 style="font-size:.75rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em">Tunggu Persetujuan</h3>
                    <p style="font-size:2rem;font-weight:800;color:#b45309;margin-top:4px">{{ $stats['perlu_ttd'] ?? 0 }}</p>
                </div>
                <div style="width:42px;height:42px;border-radius:12px;background:#fffbeb;display:flex;align-items:center;justify-content:center;color:#d97706">
                    <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </div>
            </div>
            <a href="{{ route('kades.persetujuan.index') }}" style="display:inline-block;margin-top:12px;font-size:.78rem;font-weight:700;color:#166534;text-decoration:none">Lihat Detail &rarr;</a>
        </div>

        <div class="g-card" style="box-shadow:0 1px 4px rgba(0,0,0,.07);padding:24px;border-bottom:3px solid #16a34a">
            <div style="display:flex;justify-content:space-between;align-items:flex-start">
                <div>
                    <h3 style="font-size:.75rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em">Surat Disetujui</h3>
                    <p style="font-size:2rem;font-weight:800;color:#15803d;margin-top:4px">{{ $stats['disetujui'] ?? 0 }}</p>
                </div>
                <div style="width:42px;height:42px;border-radius:12px;background:#f0fdf4;display:flex;align-items:center;justify-content:center;color:#16a34a">
                    <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div style="margin-top:12px;font-size:.78rem;color:#6b7280">Total surat yang telah Anda TTD</div>
        </div>

        <div class="g-card" style="box-shadow:0 1px 4px rgba(0,0,0,.07);padding:24px;border-bottom:3px solid #dc2626">
            <div style="display:flex;justify-content:space-between;align-items:flex-start">
                <div>
                    <h3 style="font-size:.75rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em">Surat Ditolak</h3>
                    <p style="font-size:2rem;font-weight:800;color:#b91c1c;margin-top:4px">{{ $stats['ditolak'] ?? 0 }}</p>
                </div>
                <div style="width:42px;height:42px;border-radius:12px;background:#fef2f2;display:flex;align-items:center;justify-content:center;color:#ef4444">
                    <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div style="margin-top:12px;font-size:.78rem;color:#6b7280">Total surat yang Anda tolak</div>
        </div>
    </div>

    {{-- Tabel Pengajuan Terbaru --}}
    <div class="g-card" style="box-shadow:0 1px 4px rgba(0,0,0,.07)">
        <div class="g-card-header">
            <div>
                <h3>Butuh Persetujuan Anda</h3>
                <p>Permohonan surat yang diteruskan admin untuk ditandatangani</p>
            </div>
            <a href="{{ route('kades.persetujuan.index') }}" class="btn btn-yellow btn-sm">Lihat Semua</a>
        </div>

        <div style="overflow-x:auto">
            <table class="g-table">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Pemohon</th>
                        <th>Jenis Surat</th>
                        <th style="text-align:center;width:130px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentPengajuan as $i => $p)
                        @php $pend = $p->resolved_penduduk; @endphp
                        <tr>
                            <td style="color:#9ca3af;font-weight:600">{{ $i + 1 }}</td>
                            <td style="font-size:.8rem;color:#6b7280;white-space:nowrap">{{ \Carbon\Carbon::parse($p->tanggal_pengajuan)->translatedFormat('d F Y, H:i') }}</td>
                            <td>
                                <div style="font-weight:600;color:#111827">{{ $pend?->nama ?? ($p->user?->name ?? '-') }}</div>
                            </td>
                            <td style="font-size:.85rem;font-weight:500;color:#374151">{{ $p->jenisSurat->nama_surat ?? '-' }}</td>
                            <td style="text-align:center">
                                <a href="{{ route('kades.persetujuan.show', $p->id_pengajuan_surat) }}" class="btn btn-sm btn-primary">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    Cek Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;padding:44px 0;color:#9ca3af">
                                <svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin:0 auto 8px;display:block;color:#d1d5db"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <p style="font-weight:500;color:#6b7280">Semua surat sudah diproses / ditandatangani.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
