@php
    $routePrefix = $routePrefix ?? 'kades.template_surat';
    $dashboardRoute = $dashboardRoute ?? 'kades.dashboard';
@endphp

<x-app-layout>
    <x-slot name="header">Detail Template Surat</x-slot>

    <style>
        .a4-paper { background: #fff; font-family: 'Times New Roman', Times, serif; font-size: 11pt; line-height: 1.8; padding: 36px 40px; min-height: 600px; box-shadow: 0 4px 20px rgba(0,0,0,.15); border-radius: 2px; }
        .a4-kop { display: flex; align-items: center; gap: 12px; border-bottom: 4px double #111; padding-bottom: 10px; margin-bottom: 14px; }
        .a4-kop img { width: 68px; height: 68px; object-fit: contain; flex-shrink: 0; }
        .a4-kop-ph { width: 68px; height: 68px; background: #f3f4f6; border: 1px dashed #9ca3af; border-radius: 3px; display: flex; align-items: center; justify-content: center; font-size: 7pt; color: #9ca3af; text-align: center; flex-shrink: 0; }
        .a4-kop-text { flex: 1; text-align: center; line-height: 1.3; }
        .a4-kop-text .k1, .a4-kop-text .k2 { font-size: 9pt; font-weight: 700; margin: 0; }
        .a4-kop-text .k3 { font-size: 15pt; font-weight: 900; text-transform: uppercase; margin: 2px 0; }
        .a4-kop-text .k4 { font-size: 7pt; color: #555; margin: 0; }
        .a4-judul { text-align: center; margin: 16px 0 8px; }
        .a4-judul .title { font-size: 11.5pt; font-weight: 700; text-decoration: underline; text-transform: uppercase; }
        .a4-judul .nomor { font-size: 9.5pt; color: #555; margin-top: 2px; }
        .a4-ttd { display: flex; justify-content: flex-end; margin-top: 20px; }
        .a4-ttd-inner { text-align: center; min-width: 170px; font-size: 11pt; }
        .a4-ttd-inner .gap { height: 60px; }
        .a4-ttd-inner .nama { font-weight: bold; text-decoration: underline; }
        .a4-ttd-inner .nipd { font-size: 9.5pt; }
        .data-table-fixed { width: 100%; margin: 12px 0 12px 18px; font-size: 10.5pt; }
        .data-table-fixed td { padding: 4px 6px; vertical-align: top; }
        .data-table-fixed td:first-child { width: 185px; }
        .data-table-fixed td:nth-child(2) { width: 14px; }
    </style>

    <div class="mb-4 flex items-center justify-between flex-wrap gap-3">
        <nav class="flex items-center gap-2 text-sm">
            <a href="{{ route($dashboardRoute) }}" class="text-gray-400 hover:text-green-700">Dashboard</a>
            <span class="text-gray-300">/</span>
            <a href="{{ route($routePrefix . '.index') }}" class="text-gray-400 hover:text-green-700">Template Surat</a>
            <span class="text-gray-300">/</span>
            <span class="font-semibold text-gray-700">Pratinjau Template</span>
        </nav>
        <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline">← Kembali</a>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {{-- Kolom Kiri: Informasi Metadata Template (Read-Only) --}}
        <div class="xl:col-span-5 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden h-fit">
            <div class="flex items-center justify-between px-6 py-4 bg-green-700">
                <div>
                    <h2 class="text-white font-bold text-sm">Informasi Template Surat</h2>
                    <p class="text-green-200 text-xs">{{ $template->nama_surat }}</p>
                </div>
                @if($template->status === 'Aktif')
                    <span class="badge-green"><span class="badge-dot" style="background:#16a34a"></span>Aktif</span>
                @else
                    <span class="badge-gray"><span class="badge-dot" style="background:#9ca3af"></span>Nonaktif</span>
                @endif
            </div>

            <div class="p-6 space-y-4 text-sm">
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Nama Surat</p>
                    <p class="font-semibold text-gray-900 mt-1">{{ $template->nama_surat ?? '-' }}</p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Jenis Surat</p>
                        <p class="font-medium text-gray-800 mt-1">{{ $template->jenisSurat->nama_surat ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Kode Surat</p>
                        <p class="font-mono font-semibold text-green-800 mt-1">{{ $template->jenisSurat->kode_surat ?? '-' }}</p>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Judul Surat</p>
                    <p class="font-medium text-gray-800 mt-1">{{ $template->judul_surat ?: ($template->nama_surat ?? '-') }}</p>
                </div>

                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Keterangan</p>
                    <p class="text-gray-700 mt-1 leading-relaxed">{{ $template->keterangan ?: '-' }}</p>
                </div>

                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Persyaratan / Catatan</p>
                    <div class="mt-1 p-3 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-700 whitespace-pre-line">
                        {{ $template->persyaratan ?: 'Tidak ada persyaratan khusus tercatat.' }}
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-100 text-xs text-gray-500 flex items-center justify-between">
                    <span>Terakhir diperbarui</span>
                    <span class="font-semibold text-gray-700">{{ $template->updated_at->translatedFormat('d F Y, H:i') }}</span>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Pratinjau Dokumen A4 --}}
        <div class="xl:col-span-7 flex flex-col">
            <div class="flex items-center justify-between bg-gray-800 rounded-t-2xl px-5 py-3">
                <div class="flex items-center gap-3">
                    <div class="flex gap-1.5">
                        <div class="w-3 h-3 rounded-full bg-red-400"></div>
                        <div class="w-3 h-3 rounded-full bg-yellow-400"></div>
                        <div class="w-3 h-3 rounded-full bg-green-400"></div>
                    </div>
                    <span class="text-gray-300 text-xs font-medium ml-1">Preview Dokumen Surat</span>
                </div>
                <span class="text-green-400 text-xs font-semibold">Read-Only</span>
            </div>

            <div class="flex-1 bg-gray-500 rounded-b-2xl p-5 overflow-auto" style="min-height: 560px; max-height: 82vh;">
                <div class="a4-paper mx-auto" style="max-width: 580px;">
                    <div class="a4-kop">
                        @if($kopSurat->logo)
                            <img src="{{ Storage::url($kopSurat->logo) }}" alt="Logo">
                        @else
                            <div class="a4-kop-ph">[Logo]</div>
                        @endif
                        <div class="a4-kop-text">
                            <p class="k1">{{ $kopSurat->baris_1 ?: 'PEMERINTAH KABUPATEN' }}</p>
                            <p class="k2">{{ $kopSurat->baris_2 ?: 'KECAMATAN' }}</p>
                            <p class="k3">{{ $kopSurat->baris_3 ?: 'DESA KAROMBO' }}</p>
                            <p class="k4">{{ $kopSurat->baris_4 ?: 'Alamat Desa' }}</p>
                        </div>
                    </div>

                    <div class="a4-judul">
                        <p class="title">{{ strtoupper($template->judul_surat ?: $template->nama_surat) }}</p>
                        <p class="nomor">Nomor : _____ / _____ / _____ / _____</p>
                    </div>

                    <div style="font-size:10.5pt;line-height:1.75;margin-bottom:10px;text-align:justify">
                        {!! $template->isi_pembuka !!}
                    </div>

                    <table class="data-table-fixed">
                        <tr><td>N a m a</td><td>:</td><td><strong>[Nama Pemohon]</strong></td></tr>
                        <tr><td>NIK</td><td>:</td><td>[NIK Pemohon]</td></tr>
                        <tr><td>Tempat / Tanggal Lahir</td><td>:</td><td>[Tempat] / [Tanggal Lahir]</td></tr>
                        <tr><td>Jenis Kelamin</td><td>:</td><td>[Jenis Kelamin]</td></tr>
                        <tr><td>Kewarganegaraan</td><td>:</td><td>Indonesia</td></tr>
                        <tr><td>A g a m a</td><td>:</td><td>[Agama]</td></tr>
                        <tr><td>Pekerjaan</td><td>:</td><td>[Pekerjaan]</td></tr>
                        <tr><td>A l a m a t</td><td>:</td><td>[Alamat]</td></tr>
                    </table>

                    <div style="font-size:10.5pt;line-height:1.75;margin-top:10px;text-align:justify">
                        {!! $template->isi_penutup !!}
                    </div>

                    <div class="a4-ttd">
                        <div class="a4-ttd-inner">
                            <p>Karombo, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
                            <p>Kepala {{ $kopSurat->baris_3 ?: 'Desa Karombo' }},</p>
                            <div class="gap"></div>
                            <p class="nama">{{ $tandaTangan->nama ?: '.................................' }}</p>
                            @if($tandaTangan->nipd)<p class="nipd">NIPD. {{ $tandaTangan->nipd }}</p>@endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
