<x-app-layout>
    <x-slot name="header">Persetujuan Surat</x-slot>

    @if(session('success'))
        <div class="alert-success">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert-error">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            {{ session('error') }}
        </div>
    @endif

    <div class="g-card" style="box-shadow:0 1px 4px rgba(0,0,0,.07)">
        <div class="g-card-header">
            <div>
                <h3>Daftar Pengajuan Surat</h3>
                <p>Kelola dan tandatangani permohonan surat dari masyarakat</p>
            </div>
        </div>

        <div style="padding:14px 18px;border-bottom:1px solid #f3f4f6">
            <form method="GET" action="{{ route('kades.persetujuan.index') }}"
                  style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <div style="position:relative;flex:1;min-width:200px">
                    <span style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#9ca3af;pointer-events:none">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
                        </svg>
                    </span>
                    <input type="text" name="search" value="{{ $search }}"
                           placeholder="Cari nama / NIK pemohon atau jenis surat..."
                           class="f-input" style="padding-left:34px;font-size:.82rem">
                </div>

                <select name="status" class="f-input" style="width:auto;min-width:175px;font-size:.82rem" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="Menunggu Kades" {{ $status == 'Menunggu Kades' ? 'selected' : '' }}>Butuh TTD Kades</option>
                    <option value="Disetujui"      {{ $status == 'Disetujui'      ? 'selected' : '' }}>Disetujui</option>
                    <option value="Ditolak"        {{ $status == 'Ditolak'        ? 'selected' : '' }}>Ditolak</option>
                </select>

                <button type="submit" class="btn btn-primary">Cari</button>
                @if($search || $status)
                    <a href="{{ route('kades.persetujuan.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>

            @if($search || $status)
                <div style="margin-top:8px;font-size:.78rem;color:#6b7280">
                    Ditemukan <strong style="color:#166534">{{ $pengajuans->total() }}</strong> hasil
                    @if($search) untuk kata kunci "<strong>{{ $search }}</strong>" @endif
                    @if($status) dengan status "<strong>{{ $status }}</strong>" @endif
                </div>
            @endif
        </div>

        <div style="overflow-x:auto">
            <table class="g-table">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Pemohon</th>
                        <th>NIK</th>
                        <th>Jenis Surat</th>
                        <th>Status</th>
                        <th>Waktu Update</th>
                        <th style="text-align:center;width:110px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pengajuans as $i => $p)
                        @php $pend = $p->resolved_penduduk; @endphp
                        <tr>
                            <td style="color:#9ca3af;font-weight:600">{{ $pengajuans->firstItem() + $i }}</td>
                            <td>
                                <div style="font-weight:600;color:#111827">
                                    {{ $pend?->nama ?? ($p->user?->name ?? '-') }}
                                </div>
                            </td>
                            <td>
                                @if($pend && $pend->no_nik)
                                    <span style="font-size:.78rem;font-family:monospace;color:#374151;background:#f3f4f6;padding:2px 8px;border-radius:5px;white-space:nowrap">
                                        {{ $pend->no_nik }}
                                    </span>
                                @else
                                    <span style="font-size:.78rem;color:#d1d5db">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                <div style="font-size:.82rem;color:#374151">{{ $p->jenisSurat->nama_surat ?? '-' }}</div>
                            </td>
                            <td>
                                @if($p->status == 'Menunggu Kades')
                                    <span class="badge-yellow"><span class="badge-dot" style="background:#d97706"></span>Butuh TTD Kades</span>
                                @elseif($p->status == 'Disetujui')
                                    <span class="badge-green"><span class="badge-dot" style="background:#16a34a"></span>Disetujui</span>
                                @else
                                    <span class="badge-red"><span class="badge-dot" style="background:#dc2626"></span>Ditolak</span>
                                @endif
                            </td>
                            <td style="font-size:.78rem;color:#6b7280;white-space:nowrap">
                                {{ \Carbon\Carbon::parse($p->updated_at)->translatedFormat('d F Y, H:i') }}
                            </td>
                            <td style="text-align:center">
                                <a href="{{ route('kades.persetujuan.show', $p->id_pengajuan_surat) }}" class="btn btn-sm btn-primary">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:60px 0;color:#9ca3af">
                                <p style="font-weight:600;color:#6b7280">
                                    {{ ($search || $status) ? 'Tidak ada hasil yang ditemukan' : 'Belum ada pengajuan surat untuk Kepala Desa' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pengajuans->hasPages())
            <div style="padding:14px 18px;border-top:1px solid #f3f4f6">
                {{ $pengajuans->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
