<x-app-layout>
    <x-slot name="header">Laporan Surat</x-slot>

    <style>
        @media print {
            #sidebar, #topbar, #mob-overlay, .no-print { display: none !important; }
            #main { margin-left: 0 !important; padding-top: 0 !important; }
            .page-body { padding: 0 !important; }
            body { background: #fff !important; font-size: 11pt; }
            .print-header { display: block !important; }
            .g-card, [style*="box-shadow"] { box-shadow: none !important; border: 1px solid #d1d5db !important; }
            tr { page-break-inside: avoid; }
            thead { display: table-header-group; }
        }
        .print-header { display: none; }
    </style>

    <div class="print-header" style="text-align:center;margin-bottom:20px;padding-bottom:12px;border-bottom:2px solid #111">
        <div style="font-size:13pt;font-weight:800;text-transform:uppercase;letter-spacing:.05em">PEMERINTAH DESA KAROMBO</div>
        <div style="font-size:10pt;margin-top:2px">Laporan Pengajuan Surat — Periode: <strong>{{ $periode->translatedFormat('F Y') }}</strong></div>
        <div style="font-size:9pt;color:#555;margin-top:2px">Dicetak pada: {{ now()->translatedFormat('d F Y, H:i') }} WITA</div>
    </div>

    {{-- Header Banner --}}
    <div class="no-print" style="background:linear-gradient(135deg,#0f4c2a 0%,#15803d 60%,#16a34a 100%);border-radius:16px;overflow:visible;margin-bottom:24px;position:relative;padding:28px 32px;">
        <div style="position:relative;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px">
            <div>
                <p style="color:rgba(255,255,255,.65);font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;margin-bottom:6px">Sistem Layanan Surat · Desa Karombo</p>
                <h1 style="color:#fff;font-size:1.5rem;font-weight:800;letter-spacing:-.02em;margin-bottom:6px">Laporan Pengajuan Surat</h1>
                <p style="color:rgba(255,255,255,.75);font-size:.85rem">Rekap jumlah pengajuan surat beserta nama pemohon per periode.</p>
            </div>

            <div class="no-print" style="position:relative;display:inline-block" id="dropdown-laporan-container">
                <button type="button" id="btn-dropdown-trigger" onclick="toggleDropdown()"
                    style="display:flex;align-items:center;gap:8px;background:#eab308;color:#713f12;border:none;border-radius:10px;padding:10px 20px;font-size:.85rem;font-weight:800;cursor:pointer;white-space:nowrap;box-shadow:0 4px 12px rgba(0,0,0,.2)">
                    <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Cetak Laporan
                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" id="dropdown-arrow"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div id="dropdown-menu" style="display:none;position:absolute;right:0;top:100%;margin-top:6px;background:#fff;border-radius:8px;box-shadow:0 10px 15px -3px rgba(0,0,0,0.1);border:1px solid #e5e7eb;z-index:50;min-width:180px;overflow:hidden">
                    <a href="{{ route('admin.laporan.cetak', array_filter(['bulan'=>$bulan,'tahun'=>$tahun,'nama'=>$nama,'status'=>$status,'id_jenis_surat'=>$jenisSuratId])) }}"
                       target="_blank" onclick="closeDropdown()"
                       style="display:flex;align-items:center;gap:8px;padding:10px 14px;color:#374151;text-decoration:none;font-size:.82rem;font-weight:700"
                       onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='#fff'">
                        Cetak PDF
                    </a>
                    <a href="{{ route('admin.laporan.excel', array_filter(['bulan'=>$bulan,'tahun'=>$tahun,'nama'=>$nama,'status'=>$status,'id_jenis_surat'=>$jenisSuratId])) }}"
                       onclick="closeDropdown()"
                       style="display:flex;align-items:center;gap:8px;padding:10px 14px;color:#374151;text-decoration:none;font-size:.82rem;font-weight:700;border-top:1px solid #f3f4f6"
                       onmouseover="this.style.background='#f3f4f6'" onmouseout="this.style.background='#fff'">
                        Ekspor Excel
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Form --}}
    <div class="g-card no-print" style="border:none;box-shadow:0 1px 4px rgba(0,0,0,.07);margin-bottom:20px;padding:20px 24px">
        <form method="GET" action="{{ route('admin.laporan.index') }}" style="display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap">
            <div style="display:flex;flex-direction:column;gap:4px;min-width:150px">
                <label class="f-label">Bulan</label>
                <select name="bulan" class="f-input">
                    @foreach(range(1,12) as $m)
                        <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>{{ \Carbon\Carbon::createFromDate(null, $m, 1)->translatedFormat('F') }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:4px;min-width:110px">
                <label class="f-label">Tahun</label>
                <select name="tahun" class="f-input">
                    @foreach($tahunList as $t)
                        <option value="{{ $t }}" {{ $tahun == $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:4px;flex:1;min-width:180px">
                <label class="f-label">Nama / NIK Pemohon</label>
                <input type="text" name="nama" value="{{ $nama }}" placeholder="Cari nama atau NIK pemohon..." class="f-input">
            </div>
            <div style="display:flex;flex-direction:column;gap:4px;min-width:200px">
                <label class="f-label">Jenis Surat</label>
                <select name="id_jenis_surat" class="f-input">
                    <option value="">— Semua Jenis Surat —</option>
                    @foreach($jenisSurats as $js)
                        <option value="{{ $js->id_jenis_surat }}" {{ $jenisSuratId == $js->id_jenis_surat ? 'selected' : '' }}>{{ $js->nama_surat }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:4px;min-width:160px">
                <label class="f-label">Status</label>
                <select name="status" class="f-input">
                    <option value="">— Semua Status —</option>
                    <option value="Menunggu" {{ $status == 'Menunggu' ? 'selected' : '' }}>Menunggu</option>
                    <option value="Menunggu Kades" {{ $status == 'Menunggu Kades' ? 'selected' : '' }}>Menunggu Kades</option>
                    <option value="Disetujui" {{ $status == 'Disetujui' ? 'selected' : '' }}>Disetujui</option>
                    <option value="Ditolak" {{ $status == 'Ditolak' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
            <div style="display:flex;gap:8px;align-items:flex-end">
                <button type="submit" class="btn btn-primary" style="padding:9px 18px">Tampilkan</button>
                @if($nama || $status || $jenisSuratId)
                    <a href="{{ route('admin.laporan.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn btn-outline">Reset</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        @php
        $cards = [
            ['label'=>'Total Pengajuan', 'value'=>$summary->total ?? 0, 'color'=>'#7c3aed'],
            ['label'=>'Disetujui', 'value'=>$summary->disetujui ?? 0, 'color'=>'#16a34a'],
            ['label'=>'Menunggu', 'value'=>$summary->menunggu ?? 0, 'color'=>'#d97706'],
            ['label'=>'Ditolak', 'value'=>$summary->ditolak ?? 0, 'color'=>'#dc2626'],
        ];
        @endphp
        @foreach($cards as $c)
        <div class="g-card" style="padding:20px 22px;border:none;box-shadow:0 1px 4px rgba(0,0,0,.07)">
            <p style="font-size:.68rem;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;margin-bottom:6px">{{ $c['label'] }}</p>
            <p style="font-size:2rem;font-weight:900;color:{{ $c['color'] }};line-height:1">{{ $c['value'] }}</p>
            <p style="font-size:.72rem;color:#9ca3af;margin-top:4px">{{ $periode->translatedFormat('F Y') }}</p>
        </div>
        @endforeach
    </div>

    {{-- Tabel Detail Per Jenis Surat --}}
    <div class="g-card" style="border:none;box-shadow:0 1px 4px rgba(0,0,0,.07)">
        <div style="padding:16px 20px;border-bottom:1px solid #f3f4f6">
            <h3 style="font-weight:800;color:#111827;font-size:.95rem">Rincian Per Jenis Surat</h3>
            <p style="font-size:.75rem;color:#6b7280;margin-top:2px" class="no-print">Periode: {{ $periode->translatedFormat('F Y') }} — klik baris untuk melihat daftar pemohon</p>
        </div>

        <div style="overflow-x:auto">
            <table class="g-table">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Jenis Surat</th>
                        <th class="no-print">Nama Pemohon</th>
                        <th style="text-align:center">Total</th>
                        <th style="text-align:center">Disetujui</th>
                        <th style="text-align:center">Menunggu</th>
                        <th style="text-align:center">Ditolak</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $noUrut = 1;
                        $dataAktif = $laporanPerJenis
                            ->where('total', '>', 0)
                            ->when($nama || $status, fn($c) => $c->filter(fn($j) => $j->pengajuanSurats->count() > 0))
                            ->sortByDesc('total');
                    @endphp
                    @forelse($dataAktif as $j)
                        @php $rowId = 'pemohon-' . $j->id_jenis_surat; @endphp
                        <tr onclick="togglePemohon('{{ $rowId }}')" style="cursor:pointer">
                            <td style="color:#9ca3af;font-weight:600;vertical-align:top">{{ $noUrut++ }}</td>
                            <td style="vertical-align:top">
                                <div style="font-weight:700;color:#111827">{{ $j->nama_surat }}</div>
                                <div style="font-size:.72rem;color:#9ca3af">{{ $j->kode_surat }}</div>
                            </td>
                            <td style="vertical-align:top" class="no-print">
                                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                                    @foreach($j->pengajuanSurats->take(2) as $pv)
                                        @php $nm = $pv->data_pemohon['nama'] ?? $pv->resolved_penduduk?->nama ?? $pv->user?->name ?? '-'; @endphp
                                        <span style="font-size:.75rem;background:#f3f4f6;border-radius:6px;padding:2px 8px;color:#374151;font-weight:500">{{ $nm }}</span>
                                    @endforeach
                                    @if($j->pengajuanSurats->count() > 2)
                                        <span style="font-size:.72rem;color:#9ca3af">+{{ $j->pengajuanSurats->count() - 2 }} lainnya</span>
                                    @endif
                                </div>
                                <div id="{{ $rowId }}" style="display:none;margin-top:8px">
                                    <div style="display:flex;flex-direction:column;gap:3px">
                                        @foreach($j->pengajuanSurats as $idx => $p)
                                            @php
                                                $dp = $p->data_pemohon ?? [];
                                                $pend = $p->resolved_penduduk;
                                                $namaPemohon = $dp['nama'] ?? ($pend?->nama ?? ($p->user?->name ?? '-'));
                                                $nikPemohon = $dp['nik'] ?? ($pend?->no_nik ?? null);
                                                $sc = match($p->status) {
                                                    'Disetujui' => ['bg'=>'#dcfce7','text'=>'#15803d'],
                                                    'Ditolak' => ['bg'=>'#fee2e2','text'=>'#b91c1c'],
                                                    'Menunggu Kades' => ['bg'=>'#dbeafe','text'=>'#1d4ed8'],
                                                    default => ['bg'=>'#fef3c7','text'=>'#b45309'],
                                                };
                                            @endphp
                                            <div style="display:flex;align-items:center;gap:7px;padding:5px 8px;background:#f9fafb;border-radius:7px;border:1px solid #f3f4f6">
                                                <span style="width:18px;height:18px;background:#e5e7eb;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.58rem;font-weight:800">{{ $idx + 1 }}</span>
                                                <div style="flex:1;min-width:0">
                                                    <div style="font-size:.79rem;font-weight:600;color:#111827">{{ $namaPemohon }}</div>
                                                    @if($nikPemohon)<div style="font-size:.67rem;color:#9ca3af;font-family:monospace">{{ $nikPemohon }}</div>@endif
                                                </div>
                                                <span style="font-size:.65rem;color:#9ca3af">{{ \Carbon\Carbon::parse($p->tanggal_pengajuan)->format('d M Y') }}</span>
                                                <span style="font-size:.65rem;font-weight:700;padding:1px 7px;border-radius:99px;background:{{ $sc['bg'] }};color:{{ $sc['text'] }}">{{ $p->status }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </td>
                            <td style="text-align:center;vertical-align:top"><span style="font-size:1.1rem;font-weight:800;color:#7c3aed">{{ $j->total }}</span></td>
                            <td style="text-align:center;vertical-align:top"><span style="display:inline-block;padding:2px 10px;border-radius:99px;font-size:.78rem;font-weight:700;background:#dcfce7;color:#15803d">{{ $j->disetujui }}</span></td>
                            <td style="text-align:center;vertical-align:top"><span style="display:inline-block;padding:2px 10px;border-radius:99px;font-size:.78rem;font-weight:700;background:#fef3c7;color:#b45309">{{ $j->menunggu }}</span></td>
                            <td style="text-align:center;vertical-align:top"><span style="display:inline-block;padding:2px 10px;border-radius:99px;font-size:.78rem;font-weight:700;background:#fee2e2;color:#b91c1c">{{ $j->ditolak }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:56px 0;color:#9ca3af">
                                <p style="font-weight:600;font-size:.9rem">Tidak ada pengajuan surat pada periode ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function togglePemohon(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.style.display = el.style.display !== 'none' ? 'none' : 'block';
        }
        function toggleDropdown() {
            const menu = document.getElementById('dropdown-menu');
            if (menu) menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
        }
        function closeDropdown() {
            const menu = document.getElementById('dropdown-menu');
            if (menu) menu.style.display = 'none';
        }
        window.addEventListener('click', function(e) {
            const c = document.getElementById('dropdown-laporan-container');
            if (c && !c.contains(e.target)) closeDropdown();
        });
    </script>
</x-app-layout>
