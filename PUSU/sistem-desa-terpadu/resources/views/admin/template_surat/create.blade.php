@php
    $routePrefix = $routePrefix ?? 'staf.template_surat';
    $dashboardRoute = auth()->user()?->role === 'staf_desa' ? 'staf.dashboard' : 'admin.dashboard';
@endphp

<x-app-layout>
    <x-slot name="header">Tambah Template Surat</x-slot>

    <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
    <style>
        .quill-box { height: 180px; font-family: 'Times New Roman', serif; font-size: 11pt; }
        .ql-toolbar.ql-snow { border-radius: 8px 8px 0 0; background: #f8fafc; border-color: #d1d5db; }
        .ql-container.ql-snow { border-radius: 0 0 8px 8px; border-color: #d1d5db; font-size: 11pt; }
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
        .data-table-fixed { width: 100%; margin: 12px 0 12px 18px; font-size: 10pt; }
        .data-table-fixed td { padding: 4px 6px; vertical-align: top; }
        .data-table-fixed td:first-child { width: 185px; }
        .data-table-fixed td:nth-child(2) { width: 14px; }
        .section-label { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #6b7280; margin-bottom: 4px; margin-top: 12px; }
        .editable-badge { display: inline-block; background: #dcfce7; color: #166534; font-size: 0.6rem; font-weight: 700; padding: 1px 6px; border-radius: 99px; margin-left: 6px; vertical-align: middle; }
        .fixed-badge { display: inline-block; background: #fef3c7; color: #92400e; font-size: 0.6rem; font-weight: 700; padding: 1px 6px; border-radius: 99px; margin-left: 6px; vertical-align: middle; }
    </style>

    <div class="mb-4 flex items-center justify-between">
        <nav class="flex items-center gap-2 text-sm">
            <a href="{{ route($dashboardRoute) }}" class="text-gray-400 hover:text-green-700">Dashboard</a>
            <span class="text-gray-300">/</span>
            <a href="{{ route($routePrefix . '.index') }}" class="text-gray-400 hover:text-green-700">Template Surat</a>
            <span class="text-gray-300">/</span>
            <span class="font-semibold text-gray-700">Tambah Baru</span>
        </nav>
        <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline">← Kembali</a>
    </div>

    @if($errors->any())
        <div class="alert-error">
            <ul style="list-style:disc;list-style-position:inside">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="flex items-center gap-3 px-6 py-4 bg-green-700">
                <div>
                    <h2 class="text-white font-bold text-sm">Tambah Template Surat</h2>
                    <p class="text-green-200 text-xs">Isi data dan konten surat</p>
                </div>
            </div>

            <form id="templateForm" action="{{ route($routePrefix . '.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="f-label">Nama Surat *</label>
                    <input type="text" name="nama_surat" id="f_nama" value="{{ old('nama_surat') }}" placeholder="Contoh: Surat Keterangan Domisili" class="f-input" required>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="f-label">Jenis Surat *</label>
                        <select name="id_jenis_surat" class="f-input" required>
                            <option value="">— Pilih —</option>
                            @foreach($jenisSurats as $j)
                                <option value="{{ $j->id_jenis_surat }}" {{ old('id_jenis_surat') == $j->id_jenis_surat ? 'selected' : '' }}>{{ $j->nama_surat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="f-label">Status *</label>
                        <select name="status" class="f-input" required>
                            <option value="Aktif" selected>Aktif</option>
                            <option value="Tidak Aktif">Tidak Aktif</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="f-label">Judul Surat</label>
                    <input type="text" name="judul_surat" id="f_judul" value="{{ old('judul_surat') }}" placeholder="Judul yang tampil di tengah surat" class="f-input">
                </div>

                <div>
                    <label class="f-label">Keterangan</label>
                    <textarea name="keterangan" rows="2" placeholder="Deskripsi singkat surat ini..." class="f-input">{{ old('keterangan') }}</textarea>
                </div>

                <div>
                    <p class="section-label">(1) Paragraf Pembuka <span class="editable-badge">[Ketik Di Sini]</span></p>
                    <div id="quill-pembuka" class="quill-box"></div>
                    <textarea name="isi_pembuka" id="isi_pembuka" class="sr-only">{!! old('isi_pembuka') !!}</textarea>
                </div>

                <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl">
                    <p class="text-xs font-bold text-amber-700 mb-1">Catatan: Tabel Data Masyarakat <span class="fixed-badge">[Otomatis]</span></p>
                    <p class="text-xs text-amber-600">Nama, NIK, TTL, Jenis Kelamin, Kewarganegaraan, Agama, Status Perkawinan, Pekerjaan, dan Alamat diisi otomatis dari data warga.</p>
                </div>

                <div>
                    <p class="section-label">(2) Paragraf Penutup <span class="editable-badge">[Ketik Di Sini]</span></p>
                    <div id="quill-penutup" class="quill-box"></div>
                    <textarea name="isi_penutup" id="isi_penutup" class="sr-only">{!! old('isi_penutup') !!}</textarea>
                </div>

                <div>
                    <label class="f-label">Persyaratan / Catatan</label>
                    <textarea name="persyaratan" rows="2" placeholder="Contoh: 1. Fotokopi KTP..." class="f-input">{{ old('persyaratan') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary w-full justify-center py-3">Simpan Template Surat</button>
            </form>
        </div>

        <div class="flex flex-col">
            <div class="flex items-center justify-between bg-gray-800 rounded-t-2xl px-5 py-3">
                <div class="flex items-center gap-3">
                    <div class="flex gap-1.5">
                        <div class="w-3 h-3 rounded-full bg-red-400"></div>
                        <div class="w-3 h-3 rounded-full bg-yellow-400"></div>
                        <div class="w-3 h-3 rounded-full bg-green-400"></div>
                    </div>
                    <span class="text-gray-300 text-xs font-medium ml-1">Preview Dokumen Surat</span>
                </div>
                <span class="text-green-400 text-xs font-semibold">Live</span>
            </div>

            <div class="flex-1 bg-gray-500 rounded-b-2xl p-5 overflow-auto" style="min-height: 560px; max-height: 82vh;">
                <div class="a4-paper mx-auto" style="max-width: 560px;">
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
                        <p class="title" id="p_judul">JUDUL SURAT</p>
                        <p class="nomor">Nomor : _____ / _____ / _____ / _____</p>
                    </div>

                    <div id="p_pembuka" style="font-size:10.5pt;line-height:1.75;margin-bottom:10px;text-align:justify"></div>

                    <table class="data-table-fixed" style="font-size:10.5pt">
                        <tr><td>N a m a</td><td>:</td><td><strong>[Nama Pemohon]</strong></td></tr>
                        <tr><td>NIK</td><td>:</td><td>[NIK Pemohon]</td></tr>
                        <tr><td>Tempat / Tanggal Lahir</td><td>:</td><td>[Tempat] / [Tanggal Lahir]</td></tr>
                        <tr><td>Jenis Kelamin</td><td>:</td><td>[Jenis Kelamin]</td></tr>
                        <tr><td>Kewarganegaraan</td><td>:</td><td>Indonesia</td></tr>
                        <tr><td>A g a m a</td><td>:</td><td>[Agama]</td></tr>
                        <tr><td>Pekerjaan</td><td>:</td><td>[Pekerjaan]</td></tr>
                        <tr><td>A l a m a t</td><td>:</td><td>[Alamat]</td></tr>
                    </table>

                    <div id="p_penutup" style="font-size:10.5pt;line-height:1.75;margin-top:10px;text-align:justify"></div>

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

    <script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
    <script>
        var toolbarOptions = [[{ header: [false, 1, 2] }], ['bold', 'italic', 'underline'], [{ align: [] }], ['clean']];
        var quillPembuka = new Quill('#quill-pembuka', { theme: 'snow', modules: { toolbar: toolbarOptions }, placeholder: 'Ketik paragraf pembuka...' });
        var quillPenutup = new Quill('#quill-penutup', { theme: 'snow', modules: { toolbar: toolbarOptions }, placeholder: 'Ketik paragraf penutup...' });

        var taPembuka = document.getElementById('isi_pembuka');
        var taPenutup = document.getElementById('isi_penutup');

        var defaultPembuka = '<p>Yang bertanda tangan di bawah ini Kepala Desa Karombo Kecamatan Pekat Kabupaten Dompu menerangkan dengan sebenar &#x2011; sebenarnya kepada :</p>';
        var defaultPenutup = '<p>Bahwa yang tersebut namanya di atas adalah benar-benar warga / penduduk Asli Desa Karombo Kecamatan Pekat Kabupaten Dompu dan sampai saat surat ini dikeluarkan yang bersangkutan masih Berdomisili di Desa Karombo Kecamatan Pekat Kabupaten Dompu.</p><p><br></p><p>Demikian surat keterangan ini kami berikan untuk dipergunakan sebagaimana mestinya.</p>';

        quillPembuka.root.innerHTML = taPembuka.value.trim() ? taPembuka.value : defaultPembuka;
        quillPenutup.root.innerHTML = taPenutup.value.trim() ? taPenutup.value : defaultPenutup;
        document.getElementById('p_pembuka').innerHTML = quillPembuka.root.innerHTML;
        document.getElementById('p_penutup').innerHTML = quillPenutup.root.innerHTML;

        quillPembuka.on('text-change', function () {
            document.getElementById('p_pembuka').innerHTML = quillPembuka.getText().trim() ? quillPembuka.root.innerHTML : '';
        });
        quillPenutup.on('text-change', function () {
            document.getElementById('p_penutup').innerHTML = quillPenutup.getText().trim() ? quillPenutup.root.innerHTML : '';
        });
        document.getElementById('f_judul').addEventListener('input', function () {
            document.getElementById('p_judul').textContent = (this.value.trim() || document.getElementById('f_nama').value.trim() || 'JUDUL SURAT').toUpperCase();
        });
        document.getElementById('f_nama').addEventListener('input', function () {
            if (!document.getElementById('f_judul').value.trim()) {
                document.getElementById('p_judul').textContent = (this.value.trim() || 'JUDUL SURAT').toUpperCase();
            }
        });
        document.getElementById('templateForm').addEventListener('submit', function () {
            taPembuka.value = quillPembuka.root.innerHTML;
            taPenutup.value = quillPenutup.root.innerHTML;
        });
    </script>
</x-app-layout>
