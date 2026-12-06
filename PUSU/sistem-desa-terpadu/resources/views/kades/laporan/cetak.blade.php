<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Surat Kades — {{ $periode->translatedFormat('F Y') }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; color: #000; background: #fff; padding: 20mm 20mm 20mm 25mm; }
        .kop-wrap { display: table; width: 100%; border-bottom: 4px double #000; padding-bottom: 10px; margin-bottom: 18px; }
        .kop-logo-cell { display: table-cell; width: 90px; vertical-align: middle; }
        .kop-logo-cell img { width: 82px; height: 82px; object-fit: contain; }
        .kop-text-cell { display: table-cell; vertical-align: middle; text-align: center; padding-right: 90px; }
        .kop-text-cell .b1 { font-size: 12pt; font-weight: bold; text-transform: uppercase; line-height: 1.4; }
        .kop-text-cell .b2 { font-size: 12pt; font-weight: bold; text-transform: uppercase; line-height: 1.4; }
        .kop-text-cell .b3 { font-size: 18pt; font-weight: bold; text-transform: uppercase; line-height: 1.3; margin-top: 2px; }
        .kop-text-cell .b4 { font-size: 9pt; margin-top: 4px; font-style: italic; }
        .judul-section { text-align: center; margin: 18px 0 14px; }
        .judul-section .judul { font-size: 13pt; font-weight: bold; text-transform: uppercase; text-decoration: underline; }
        .judul-section .sub-judul { font-size: 11pt; margin-top: 4px; }
        .judul-section .periode-badge { display: inline-block; margin-top: 6px; font-size: 10pt; font-weight: bold; }
        .info-grid { display: grid; grid-template-columns: 140px 10px 1fr; row-gap: 3px; font-size: 10.5pt; margin-bottom: 16px; }
        table.laporan { width: 100%; border-collapse: collapse; font-size: 10pt; margin-bottom: 20px; }
        table.laporan thead tr { background: #ddd; }
        table.laporan th { border: 1px solid #333; padding: 6px 8px; text-align: center; font-weight: bold; font-size: 9.5pt; }
        table.laporan td { border: 1px solid #555; padding: 5px 8px; vertical-align: top; }
        table.laporan td.center { text-align: center; }
        .ttd-section { margin-top: 36px; display: flex; justify-content: flex-end; }
        .ttd-box { width: 230px; text-align: center; font-size: 11pt; }
        .ttd-box .ttd-jabatan { font-weight: bold; margin-bottom: 64px; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
    <div class="kop-wrap">
        <div class="kop-logo-cell">
            @if($kopSurat->logo)
                <img src="{{ Storage::url($kopSurat->logo) }}" alt="Logo">
            @endif
        </div>
        <div class="kop-text-cell">
            <div class="b1">{{ $kopSurat->baris_1 }}</div>
            <div class="b2">{{ $kopSurat->baris_2 }}</div>
            <div class="b3">{{ $kopSurat->baris_3 }}</div>
            <div class="b4">{{ $kopSurat->baris_4 }}</div>
        </div>
    </div>

    <div class="judul-section">
        <div class="judul">Laporan Bulanan Pengajuan Surat (Kepala Desa)</div>
        <div class="sub-judul">Sistem Informasi Layanan Surat</div>
        <div class="periode-badge">Periode: {{ $periode->translatedFormat('F Y') }}</div>
    </div>

    <div class="info-grid">
        <span>Nomor</span><span>:</span><span>{{ str_pad($bulan, 2, '0', STR_PAD_LEFT) }}/LAP-KADES/{{ $tahun }}</span>
        <span>Periode</span><span>:</span><span>{{ $periode->translatedFormat('F Y') }}</span>
        <span>Jenis Surat</span><span>:</span><span>{{ $jenisSuratNama ?? 'Semua Jenis Surat' }}</span>
        <span>Dicetak oleh</span><span>:</span><span>Kepala Desa</span>
    </div>

    @php $aktif = $laporanPerJenis->where('total', '>', 0)->sortByDesc('total')->values(); @endphp

    @if($aktif->isEmpty())
        <p style="font-style:italic;margin-bottom:20px">Tidak ada data pengajuan surat pada periode ini.</p>
    @else
        <table class="laporan">
            <thead>
                <tr>
                    <th style="width:30px">No</th>
                    <th>Jenis Surat</th>
                    <th>Total</th>
                    <th>Disetujui</th>
                    <th>Menunggu TTD</th>
                    <th>Ditolak</th>
                    <th>Daftar Nama Pemohon</th>
                </tr>
            </thead>
            <tbody>
                @foreach($aktif as $i => $j)
                    <tr>
                        <td class="center">{{ $i + 1 }}</td>
                        <td><strong>{{ $j->nama_surat }}</strong></td>
                        <td class="center"><strong>{{ $j->total }}</strong></td>
                        <td class="center">{{ $j->disetujui }}</td>
                        <td class="center">{{ $j->menunggu }}</td>
                        <td class="center">{{ $j->ditolak }}</td>
                        <td>
                            @forelse($j->pengajuanSurats as $idx => $p)
                                @php $pend = $p->resolved_penduduk; $namaP = $pend?->nama ?? ($p->user?->name ?? '-'); @endphp
                                <div>{{ $idx + 1 }}. {{ $namaP }} ({{ $p->status }})</div>
                            @empty
                                -
                            @endforelse
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="ttd-section">
        <div class="ttd-box">
            <div>Karombo, {{ now()->translatedFormat('d F Y') }}</div>
            <div class="ttd-jabatan">Kepala Desa</div>
            <div>(_______________________)</div>
        </div>
    </div>

    <div class="no-print" style="position:fixed;bottom:24px;right:24px">
        <button onclick="window.print()" style="background:#15803d;color:#fff;border:none;border-radius:8px;padding:10px 22px;font-weight:700;cursor:pointer">Cetak PDF</button>
    </div>
</body>
</html>
