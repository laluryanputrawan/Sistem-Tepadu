<x-app-layout>
    <x-slot name="header">Laporan Surat</x-slot>

    <div class="no-print" style="background:#0f4c2a;border-radius:16px;margin-bottom:24px;padding:28px 32px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px">
        <div>
            <p style="color:#86efac;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;margin-bottom:6px">Sistem Layanan Surat · Desa Karombo</p>
            <h1 style="color:#fff;font-size:1.5rem;font-weight:800;margin-bottom:6px">Laporan Pengajuan Surat — Kepala Desa</h1>
            <p style="color:rgba(255,255,255,.75);font-size:.85rem">Rekap surat yang masuk ke meja Kepala Desa beserta nama pemohon per periode.</p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <a href="{{ route('kades.laporan.cetak', array_filter(['bulan'=>$bulan,'tahun'=>$tahun,'nama'=>$nama,'status'=>$status,'id_jenis_surat'=>$jenisSuratId])) }}"
               target="_blank" class="btn btn-yellow">
                Cetak PDF
            </a>
            <a href="{{ route('kades.laporan.excel', array_filter(['bulan'=>$bulan,'tahun'=>$tahun,'nama'=>$nama,'status'=>$status,'id_jenis_surat'=>$jenisSuratId])) }}"
               class="btn" style="background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.25)">
                Ekspor Excel
            </a>
        </div>
    </div>

    {{-- Filter Form --}}
    <div class="g-card no-print" style="margin-bottom:20px;padding:20px 24px">
        <form method="GET" action="{{ route('kades.laporan.index') }}" style="display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap">
            <div style="min-width:140px">
                <label class="f-label">Bulan</label>
                <select name="bulan" class="f-input">
                    @foreach(range(1,12) as $m)
                        <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::createFromDate(null, $m, 1)->translatedFormat('F') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div style="min-width:100px">
                <label class="f-label">Tahun</label>
                <select name="tahun" class="f-input">
                    @foreach($tahunList as $t)
                        <option value="{{ $t }}" {{ $tahun == $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div style="flex:1;min-width:180px">
                <label class="f-label">Nama / NIK Pemohon</label>
                <input type="text" name="nama" value="{{ $nama }}" placeholder="Cari nama atau NIK pemohon..." class="f-input">
            </div>
            <div style="min-width:190px">
                <label class="f-label">Jenis Surat</label>
                <select name="id_jenis_surat" class="f-input">
                    <option value="">&mdash; Semua Jenis Surat &mdash;</option>
                    @foreach($jenisSurats as $js)
                        <option value="{{ $js->id_jenis_surat }}" {{ $jenisSuratId == $js->id_jenis_surat ? 'selected' : '' }}>{{ $js->nama_surat }}</option>
                    @endforeach
                </select>
            </div>
            <div style="min-width:150px">
                <label class="f-label">Status</label>
                <select name="status" class="f-input">
                    <option value="">&mdash; Semua Status &mdash;</option>
                    <option value="Menunggu Kades" {{ $status == 'Menunggu Kades' ? 'selected' : '' }}>Menunggu TTD</option>
                    <option value="Disetujui"      {{ $status == 'Disetujui'      ? 'selected' : '' }}>Disetujui</option>
                    <option value="Ditolak"        {{ $status == 'Ditolak'        ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
            <div style="display:flex;gap:8px">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
                @if($nama || $status || $jenisSuratId)
                    <a href="{{ route('kades.laporan.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn btn-outline">Reset</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Summary Cards --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:20px">
        @php
            $cards = [
                ['label'=>'Total Masuk ke Kades', 'value'=>$summary->total     ?? 0, 'color'=>'#7c3aed'],
                ['label'=>'Disetujui',            'value'=>$summary->disetujui ?? 0, 'color'=>'#16a34a'],
                ['label'=>'Menunggu TTD',         'value'=>$summary->menunggu  ?? 0, 'color'=>'#d97706'],
                ['label'=>'Ditolak',              'value'=>$summary->ditolak   ?? 0, 'color'=>'#dc2626'],
            ];
        @endphp
        @foreach($cards as $c)
            <div class="g-card" style="padding:20px 22px">
                <p style="font-size:.68rem;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;margin-bottom:6px">{{ $c['label'] }}</p>
                <p style="font-size:2rem;font-weight:900;color:{{ $c['color'] }};line-height:1">{{ $c['value'] }}</p>
                <p style="font-size:.72rem;color:#9ca3af;margin-top:4px">{{ $periode->translatedFormat('F Y') }}</p>
            </div>
        @endforeach
    </div>

    {{-- Tabel Detail --}}
    <div class="g-card">
        <div class="g-card-header">
            <div>
                <h3>Rincian Per Jenis Surat</h3>
                <p>Periode: {{ $periode->translatedFormat('F Y') }}</p>
            </div>
        </div>

        <div style="overflow-x:auto">
            <table class="g-table">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Jenis Surat</th>
                        <th>Daftar Pemohon</th>
                        <th style="text-align:center">Total</th>
                        <th style="text-align:center">Disetujui</th>
                        <th style="text-align:center">Menunggu TTD</th>
                        <th style="text-align:center">Ditolak</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $noUrut = 1;
                        $dataAktif = $laporanPerJenis
                            ->where('total', '>', 0)
                            ->when($nama || $status, fn ($c) => $c->filter(fn ($j) => $j->pengajuanSurats->count() > 0))
                            ->sortByDesc('total');
                    @endphp
                    @forelse($dataAktif as $j)
                        <tr>
                            <td style="color:#9ca3af;font-weight:600">{{ $noUrut++ }}</td>
                            <td>
                                <div style="font-weight:700;color:#111827">{{ $j->nama_surat }}</div>
                                <div style="font-size:.72rem;color:#9ca3af">{{ $j->kode_surat }}</div>
                            </td>
                            <td>
                                <div style="display:flex;flex-direction:column;gap:4px">
                                    @foreach($j->pengajuanSurats as $p)
                                        @php
                                            $pend = $p->resolved_penduduk;
                                            $namaPemohon = $pend?->nama ?? ($p->user?->name ?? '-');
                                        @endphp
                                        <span style="font-size:.78rem;color:#374151">{{ $loop->iteration }}. {{ $namaPemohon }} <span style="color:#6b7280">({{ $p->status }})</span></span>
                                    @endforeach
                                </div>
                            </td>
                            <td style="text-align:center;font-weight:800;color:#7c3aed">{{ $j->total }}</td>
                            <td style="text-align:center"><span class="badge-green">{{ $j->disetujui }}</span></td>
                            <td style="text-align:center"><span class="badge-yellow">{{ $j->menunggu }}</span></td>
                            <td style="text-align:center"><span class="badge-red">{{ $j->ditolak }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:56px 0;color:#9ca3af">
                                <p style="font-weight:600">Tidak ada surat yang masuk ke meja Anda pada periode ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
