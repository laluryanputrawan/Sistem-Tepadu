<x-app-layout>
    <x-slot name="header">Pengajuan Surat</x-slot>

    {{-- Page header --}}
    <div style="background:#15803d;border-radius:16px;padding:22px 28px;margin-bottom:20px;position:relative;overflow:hidden">
        <div style="position:absolute;inset:0;opacity:.05;background-image:url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='60' height='60'%3E%3Crect x='5' y='5' width='50' height='50' fill='none' stroke='white' stroke-width='1'/%3E%3C/svg%3E\");background-size:60px"></div>
        <div style="position:relative;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
            <div>
                <h2 style="color:#fff;font-size:1.3rem;font-weight:800;display:flex;align-items:center;gap:8px">
                    <svg width="20" height="20" fill="none" stroke="white" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Pengajuan Surat
                </h2>
                <p style="color:rgba(255,255,255,.6);font-size:.78rem;margin-top:2px">Pilih surat &rarr; Edit data &rarr; Lihat preview &rarr; Kirim</p>
            </div>
            <div style="font-size:.72rem;color:rgba(255,255,255,.5)">
                <a href="{{ route('dashboard') }}" style="color:rgba(255,255,255,.65);text-decoration:none">Dashboard</a>
                <span style="margin:0 5px">/</span>
                <span style="color:#fff">Pengajuan</span>
            </div>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('error'))
        <div style="background:#fef2f2;border:1.5px solid #fca5a5;border-radius:10px;padding:14px 18px;margin-bottom:16px;display:flex;align-items:flex-start;gap:12px">
            <svg width="18" height="18" fill="none" stroke="#dc2626" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>
                <p style="font-weight:700;color:#b91c1c;font-size:.82rem">Pengajuan Ditolak</p>
                <p style="color:#dc2626;font-size:.78rem;margin-top:2px">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    @if(!Auth::user()->id_penduduk)
        <div class="g-card" style="padding:40px;text-align:center">
            <svg width="48" height="48" fill="none" stroke="#d1d5db" stroke-width="1.2" viewBox="0 0 24 24" style="margin:0 auto 12px;display:block"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            <p style="font-weight:700;color:#6b7280;margin-bottom:4px">Akses terbatas</p>
            <p style="font-size:.82rem;color:#9ca3af">Hubungi Admin Desa untuk menautkan akun Anda dengan NIK</p>
        </div>
    @else

    @php
        $p = Auth::user()->penduduk;
        $pAlamat = $p->alamat ?: ($p->alamat_lengkap !== '-' ? $p->alamat_lengkap : '');
        $pTgl = $p->tgl_lahir ? $p->tgl_lahir->format('Y-m-d') : '';
    @endphp

    {{-- MAIN 3-PANEL GRID --}}
    <div style="display:grid;grid-template-columns:280px 1fr 1fr;gap:16px;align-items:start">

        {{-- PANEL 1: FORM PENGAJUAN --}}
        <div style="display:flex;flex-direction:column;gap:16px">

            {{-- Pilih Jenis Surat --}}
            <div class="g-card">
                <div style="padding:12px 16px;background:#0f4c2a;border-radius:14px 14px 0 0">
                    <p style="color:#fff;font-size:.78rem;font-weight:700">(1) Pilih Jenis Surat</p>
                </div>
                <div style="padding:14px">
                    <select id="jenis-surat-select" class="f-input" style="font-size:.82rem">
                        <option value="">&mdash; Pilih Surat &mdash;</option>
                        @foreach($jenisSurats as $j)
                            <option value="{{ $j->id_jenis_surat }}" data-kode="{{ strtoupper($j->kode_surat) }}" {{ old('id_jenis_surat') == $j->id_jenis_surat ? 'selected' : '' }}>
                                {{ $j->nama_surat }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Edit Data Surat --}}
            <div class="g-card" id="panel-data" style="opacity:.4;pointer-events:none;transition:all .3s">
                <div style="padding:12px 16px;background:#0f4c2a;border-radius:14px 14px 0 0">
                    <p id="label-data-utama" style="color:#fff;font-size:.78rem;font-weight:700">(2) Edit Data (Opsional)</p>
                </div>
                <div style="padding:14px;display:flex;flex-direction:column;gap:10px">
                    <p style="font-size:.68rem;color:#9ca3af;margin-bottom:2px;line-height:1.5">Data diambil dari NIK Anda. Edit jika ada yang perlu diperbaiki.</p>

                    <div>
                        <label class="f-label" style="font-size:.65rem">Nama</label>
                        <input id="f-nama" class="f-input" style="font-size:.8rem;padding:7px 10px" type="text" value="{{ old('nama', $p->nama) }}" placeholder="Nama lengkap">
                    </div>
                    <div>
                        <label class="f-label" style="font-size:.65rem">NIK</label>
                        <input id="f-nik" class="f-input" style="font-size:.8rem;padding:7px 10px;background:#f9fafb;color:#6b7280" type="text" value="{{ old('nik', $p->no_nik) }}" readonly>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                        <div>
                            <label class="f-label" style="font-size:.65rem">Tempat Lahir</label>
                            <input id="f-tempat" class="f-input" style="font-size:.8rem;padding:7px 10px" type="text" value="{{ old('tempat_lahir', $p->tempat_lahir) }}" placeholder="Kota">
                        </div>
                        <div>
                            <label class="f-label" style="font-size:.65rem">Tgl. Lahir</label>
                            <input id="f-tgl" class="f-input" style="font-size:.8rem;padding:7px 10px" type="date" value="{{ old('tanggal_lahir', $pTgl) }}">
                        </div>
                    </div>
                    <div>
                        <label class="f-label" style="font-size:.65rem">Jenis Kelamin</label>
                        <select id="f-gender" class="f-input" style="font-size:.8rem;padding:7px 10px">
                            <option value="Laki-laki" {{ $p->jenis_kelamin === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="Perempuan" {{ $p->jenis_kelamin === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="f-label" style="font-size:.65rem">Status Perkawinan</label>
                        <div id="f-status-kawin-display" style="width:100%;padding:7px 10px;background:#f9fafb;border:1.5px solid #e5e7eb;border-radius:8px;font-size:.8rem;color:#374151;cursor:not-allowed">
                            {{ $p->status_perkawinan ?? 'Belum Kawin' }}
                        </div>
                    </div>
                    <div>
                        <label class="f-label" style="font-size:.65rem">Agama</label>
                        <input id="f-agama" class="f-input" style="font-size:.8rem;padding:7px 10px" type="text" value="{{ old('agama', $p->agama) }}" placeholder="Agama">
                    </div>
                    <div>
                        <label class="f-label" style="font-size:.65rem">Pekerjaan</label>
                        <input id="f-pekerjaan" class="f-input" style="font-size:.8rem;padding:7px 10px" type="text" value="{{ old('pekerjaan', $p->pekerjaan) }}" placeholder="Pekerjaan">
                    </div>
                    <div>
                        <label class="f-label" style="font-size:.65rem">Alamat</label>
                        <textarea id="f-alamat" class="f-input" style="font-size:.8rem;padding:7px 10px;resize:vertical" rows="2" placeholder="Alamat lengkap">{{ old('alamat', $pAlamat) }}</textarea>
                    </div>
                    <div>
                        <label class="f-label" style="font-size:.65rem">Keperluan / Tujuan <span style="color:#dc2626">*</span></label>
                        <textarea id="f-keperluan" class="f-input" style="font-size:.8rem;padding:7px 10px;resize:vertical" rows="3" placeholder="Untuk keperluan..." minlength="5">{{ old('keperluan') }}</textarea>
                        <div style="display:flex;justify-content:space-between;margin-top:3px">
                            <span id="kep-hint" style="font-size:.66rem;color:#dc2626;display:none">Minimal 5 karakter</span>
                            <span style="flex:1"></span>
                            <span id="kep-counter" style="font-size:.66rem;color:#9ca3af">0 karakter</span>
                        </div>
                    </div>

                    {{-- DATA KEMATIAN KHUSUS SKM --}}
                    <div id="panel-kematian" style="display:none;margin-top:20px;border-top:1px dashed #d1d5db;padding-top:14px">
                        <p style="font-size:.78rem;font-weight:700;color:#374151;margin-bottom:10px">Data Kematian</p>
                        <div style="margin-bottom:8px">
                            <label class="f-label" style="font-size:.65rem">Nama Almarhum/ah</label>
                            <input id="f-kem-nama" class="f-input" style="font-size:.8rem;padding:7px 10px" type="text" placeholder="Nama Lengkap Orang Yang Meninggal">
                        </div>
                        <div style="margin-bottom:8px">
                            <label class="f-label" style="font-size:.65rem">Tanggal Lahir Almarhum/ah</label>
                            <input id="f-kem-tgl-lahir" class="f-input" style="font-size:.8rem;padding:7px 10px" type="date">
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px">
                            <div>
                                <label class="f-label" style="font-size:.65rem">Hari Meninggal</label>
                                <input id="f-kem-hari" class="f-input" style="font-size:.8rem;padding:7px 10px" type="text" placeholder="Contoh: Senin">
                            </div>
                            <div>
                                <label class="f-label" style="font-size:.65rem">Tanggal Meninggal</label>
                                <input id="f-kem-tgl" class="f-input" style="font-size:.8rem;padding:7px 10px" type="date">
                            </div>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px">
                            <div>
                                <label class="f-label" style="font-size:.65rem">Jam Kematian</label>
                                <input id="f-kem-jam" class="f-input" style="font-size:.8rem;padding:7px 10px" type="text" placeholder="Contoh: 14:30 WITA">
                            </div>
                            <div>
                                <label class="f-label" style="font-size:.65rem">Tempat Meninggal</label>
                                <input id="f-kem-tempat" class="f-input" style="font-size:.8rem;padding:7px 10px" type="text" placeholder="Contoh: RSUD Dompu">
                            </div>
                        </div>
                        <div style="margin-bottom:8px">
                            <label class="f-label" style="font-size:.65rem">Penyebab Kematian</label>
                            <input id="f-kem-sebab" class="f-input" style="font-size:.8rem;padding:7px 10px" type="text" placeholder="Contoh: Sakit">
                        </div>
                        <div>
                            <label class="f-label" style="font-size:.65rem">Hubungan dengan Pelapor</label>
                            <input id="f-pel-hub" class="f-input" style="font-size:.8rem;padding:7px 10px" type="text" placeholder="Contoh: Anak / Istri / Suami">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Submit --}}
            <div id="panel-submit" style="opacity:.4;pointer-events:none;transition:all .3s">

                <div id="validation-banner" style="display:none;margin-bottom:12px;border-radius:12px;overflow:hidden;font-family:'Inter',sans-serif;font-size:.78rem"></div>

                <form action="{{ route('pengajuan.store') }}" method="POST" id="form-pengajuan" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id_jenis_surat"    id="hidden-jenis">
                    <input type="hidden" name="keperluan"         id="hidden-keperluan">
                    <input type="hidden" name="nama"              id="hidden-nama">
                    <input type="hidden" name="nik"               id="hidden-nik">
                    <input type="hidden" name="tempat_lahir"      id="hidden-tempat">
                    <input type="hidden" name="tanggal_lahir"     id="hidden-tgl">
                    <input type="hidden" name="jenis_kelamin"     id="hidden-gender">
                    <input type="hidden" name="status_perkawinan" id="hidden-status-kawin">
                    <input type="hidden" name="agama"             id="hidden-agama">
                    <input type="hidden" name="pekerjaan"         id="hidden-pekerjaan">
                    <input type="hidden" name="alamat"            id="hidden-alamat">

                    <input type="hidden" name="kematian_hari"     id="h-kem-hari">
                    <input type="hidden" name="kematian_tanggal"  id="h-kem-tgl">
                    <input type="hidden" name="kematian_tempat"   id="h-kem-tempat">
                    <input type="hidden" name="kematian_penyebab" id="h-kem-sebab">
                    <input type="hidden" name="kematian_jam"      id="h-kem-jam">
                    <input type="hidden" name="pelapor_hubungan"  id="h-pel-hub">

                    @if($errors->any())
                        <div class="alert-error" style="margin-bottom:10px;font-size:.78rem">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <div class="g-card" style="margin-bottom:16px;padding:14px;background:#f9fafb">
                        <p style="font-size:.78rem;font-weight:700;color:#374151;margin-bottom:6px">Persyaratan Surat</p>
                        <div id="syarat-container" style="font-size:.75rem;color:#4b5563;margin-bottom:12px;line-height:1.5">
                            Pilih jenis surat untuk melihat persyaratan.
                        </div>

                        <div style="border: 2px dashed #d1d5db; border-radius: 10px; padding: 18px; background: #fff; transition: all 0.2s ease-in-out; cursor: pointer; text-align: center;" id="upload-area" title="Tarik & lepas berkas ke sini atau klik untuk memilih">
                            <div style="pointer-events: none; margin-bottom: 10px;">
                                <svg width="32" height="32" fill="none" stroke="#9ca3af" viewBox="0 0 24 24" style="margin: 0 auto 6px; display: block;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                </svg>
                                <p style="font-size: .75rem; font-weight: 700; color: #374151; margin: 0;">Seret &amp; lepas berkas ke sini atau klik untuk memilih</p>
                                <p style="font-size: .65rem; color: #6b7280; margin: 4px 0 0 0; line-height: 1.4;">
                                    Format: <strong>PDF, JPG, JPEG, PNG</strong> &bull; Maks. <strong>5MB</strong> per berkas &bull; Maks. <strong>5 berkas</strong>
                                </p>
                            </div>

                            <div style="pointer-events: none;">
                                <span style="display: inline-flex; align-items: center; gap: 6px; background: #15803d; color: #fff; border-radius: 8px; padding: 6px 14px; font-size: .72rem; font-weight: 700;">
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    Pilih Berkas
                                </span>
                            </div>
                            <input type="file" id="f-file-syarat-trigger" accept=".pdf,.jpg,.jpeg,.png" style="display:none" multiple>
                            <input type="file" id="f-file-syarat" name="file_persyaratan[]" accept=".pdf,.jpg,.jpeg,.png" style="display:none" multiple>

                            <div id="file-list" style="margin-top: 12px; display: flex; flex-direction: column; gap: 6px; text-align: left; cursor: default;"></div>
                            <p id="file-counter" style="font-size: .65rem; color: #9ca3af; margin-top: 10px; display: none;">
                                <span id="file-count">0</span> berkas dipilih &bull; Total: <span id="file-size-total">0 KB</span>
                            </p>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:11px">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        Kirim Permohonan
                    </button>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline" style="width:100%;justify-content:center;margin-top:8px">Batal</a>
                </form>
            </div>

        </div>

        {{-- PANEL 2+3: PREVIEW --}}
        <div style="grid-column: 2 / 4">
            <div class="g-card" style="margin-bottom:12px">
                <div style="padding:10px 18px;display:flex;align-items:center;gap:10px;border-bottom:1px solid #f3f4f6">
                    <div id="live-dot" style="width:8px;height:8px;border-radius:50%;background:#d1d5db"></div>
                    <span style="font-size:.78rem;font-weight:700;color:#374151">Preview Surat</span>
                    <span id="live-label" style="font-size:.7rem;color:#9ca3af;margin-left:4px">&mdash; Pilih jenis surat dahulu</span>
                    <div style="margin-left:auto;display:flex;gap:8px">
                        <span style="font-size:.68rem;color:#9ca3af;background:#f3f4f6;padding:3px 8px;border-radius:99px">Preview tidak tersimpan</span>
                    </div>
                </div>
                <div style="padding:10px 18px;background:#fafafa">
                    <p style="font-size:.72rem;color:#6b7280">Data yang diedit di form kiri hanya untuk preview. Pengajuan tetap diverifikasi admin berdasarkan data NIK Anda.</p>
                </div>
            </div>

            <div style="position:relative">
                <div id="preview-paper" style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:48px 56px;box-shadow:0 4px 24px rgba(0,0,0,.09);font-family:'Times New Roman',serif;min-height:600px;position:relative">

                    <div id="preview-placeholder" style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:40px">
                        <svg width="60" height="60" fill="none" stroke="#e5e7eb" stroke-width="1" viewBox="0 0 24 24" style="margin-bottom:16px"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <p style="font-weight:700;color:#9ca3af;font-size:.95rem;font-family:'Inter',sans-serif">Preview akan muncul di sini</p>
                        <p style="font-size:.78rem;color:#c0cad7;margin-top:6px;font-family:'Inter',sans-serif">Pilih jenis surat untuk memulai</p>
                    </div>

                    <div id="preview-content" style="display:none">

                        {{-- KOP --}}
                        <div style="text-align:center;border-bottom:3px solid #000;padding-bottom:12px;margin-bottom:16px">
                            <p style="font-size:11.5pt;font-weight:bold;letter-spacing:.04em">{{ $kop->baris_1 }}</p>
                            <p style="font-size:11pt;font-weight:bold">{{ $kop->baris_2 }}</p>
                            <p style="font-size:14pt;font-weight:bold;text-transform:uppercase;margin-top:2px">{{ $kop->baris_3 }}</p>
                            <p style="font-size:8pt;color:#333;margin-top:5px">{{ $kop->baris_4 }}</p>
                        </div>

                        {{-- Judul --}}
                        <div style="text-align:center;margin:16px 0 20px">
                            <p id="preview-judul" style="font-size:12pt;font-weight:bold;text-decoration:underline;text-transform:uppercase"></p>
                            <div style="font-size:9pt;color:#555;margin-top:5px">
                                Nomor :&nbsp;
                                <span style="border-bottom:1px solid #666;display:inline-block;min-width:140px">&nbsp;</span>
                            </div>
                        </div>

                        {{-- Pembuka --}}
                        <div id="preview-pembuka" style="font-size:10pt;line-height:1.85;color:#111;margin-bottom:10px;text-align:justify"></div>

                        {{-- Tabel Data Masyarakat --}}
                        <table id="preview-data-table" style="display:none;width:100%;font-size:10pt;line-height:1.85;margin:10px 0 10px 16px;border-collapse:collapse">
                            <colgroup><col style="width:200px"><col style="width:16px"><col></colgroup>
                            <tbody>
                                <tr><td style="padding:3px 0;vertical-align:top">Nama</td><td style="padding:3px 6px;vertical-align:top">:</td><td id="td-nama" style="padding:3px 0;vertical-align:top;font-weight:bold">-</td></tr>
                                <tr><td style="padding:3px 0;vertical-align:top">NIK</td><td style="padding:3px 6px;vertical-align:top">:</td><td id="td-nik" style="padding:3px 0;vertical-align:top">-</td></tr>
                                <tr><td style="padding:3px 0;vertical-align:top">Tempat / Tanggal Lahir</td><td style="padding:3px 6px;vertical-align:top">:</td><td id="td-ttl" style="padding:3px 0;vertical-align:top">-</td></tr>
                                <tr><td style="padding:3px 0;vertical-align:top">Jenis Kelamin</td><td style="padding:3px 6px;vertical-align:top">:</td><td id="td-jk" style="padding:3px 0;vertical-align:top">-</td></tr>
                                <tr><td style="padding:3px 0;vertical-align:top">Kewarganegaraan</td><td style="padding:3px 6px;vertical-align:top">:</td><td id="td-kwn" style="padding:3px 0;vertical-align:top">Indonesia</td></tr>
                                <tr><td style="padding:3px 0;vertical-align:top">Agama</td><td style="padding:3px 6px;vertical-align:top">:</td><td id="td-agama" style="padding:3px 0;vertical-align:top">-</td></tr>
                                <tr><td style="padding:3px 0;vertical-align:top">Status Perkawinan</td><td style="padding:3px 6px;vertical-align:top">:</td><td id="td-status-kawin" style="padding:3px 0;vertical-align:top">-</td></tr>
                                <tr><td style="padding:3px 0;vertical-align:top">Pekerjaan</td><td style="padding:3px 6px;vertical-align:top">:</td><td id="td-pekerjaan" style="padding:3px 0;vertical-align:top">-</td></tr>
                                <tr><td style="padding:3px 0;vertical-align:top">Alamat</td><td style="padding:3px 6px;vertical-align:top">:</td><td id="td-alamat" style="padding:3px 0;vertical-align:top">-</td></tr>
                            </tbody>
                        </table>

                        {{-- Penutup --}}
                        <div id="preview-penutup" style="font-size:10pt;line-height:1.85;color:#111;margin-top:10px;text-align:justify"></div>

                        {{-- Tanda Tangan --}}
                        <div style="display:flex;justify-content:flex-end;margin-top:20px">
                            <div style="text-align:center;min-width:200px">
                                <p style="font-size:9.5pt">Karombo, <span id="preview-tanggal"></span></p>
                                <p style="font-size:9.5pt">{{ $ttd->jabatan ?? 'Kepala Desa Karombo' }},</p>
                                <div style="height:70px"></div>
                                <p style="font-size:9.5pt;font-weight:bold;border-bottom:1px solid #000;display:inline-block;padding-bottom:1px">{{ $ttd->nama }}</p>
                                @if($ttd->nipd)
                                    <p style="font-size:8.5pt;margin-top:3px">NIP. {{ $ttd->nipd }}</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Loading --}}
                    <div id="preview-loading" style="display:none;position:absolute;inset:0;align-items:center;justify-content:center;background:rgba(255,255,255,.85);border-radius:12px">
                        <svg style="animation:spin 1s linear infinite;color:#166534" width="36" height="36" fill="none" viewBox="0 0 24 24">
                            <circle style="opacity:.25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path style="opacity:.75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                    </div>
                </div>

                {{-- Not found notice --}}
                <div id="preview-notfound" style="display:none;background:#fef9c3;border:1.5px solid #fde68a;border-radius:10px;padding:11px 16px;margin-top:12px;font-size:.78rem;color:#92400e;font-family:'Inter',sans-serif;align-items:center;gap:8px">
                    <svg width="14" height="14" fill="currentColor" viewBox="0 0 20 20" style="flex-shrink:0"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    Template belum tersedia untuk jenis surat ini. Pengajuan tetap bisa dikirim.
                </div>
            </div>
        </div>

    </div>
    @endif

    <style>
        @keyframes spin { to { transform: rotate(360deg); } }
        @keyframes fadeInBanner {
            from { opacity: 0; transform: translateY(-6px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        @media (max-width: 1100px) {
            div[style*="grid-template-columns:280px 1fr 1fr"] {
                grid-template-columns: 1fr !important;
            }
            div[style*="grid-column: 2 / 4"] {
                grid-column: 1 !important;
            }
        }
    </style>

    @if(Auth::user()->id_penduduk)
    <script>
        const TEMPLATE_URL = '{{ url("/pengajuan/template") }}';
        const CHECK_URL    = '{{ url("/pengajuan/check") }}';
        const DEFAULT_NIK  = '{{ $p->no_nik }}';
        const TODAY = new Date().toLocaleDateString('id-ID', { day:'numeric', month:'long', year:'numeric' });

        const selEl     = document.getElementById('jenis-surat-select');
        const panelData = document.getElementById('panel-data');
        const panelSub  = document.getElementById('panel-submit');
        const liveDot   = document.getElementById('live-dot');
        const liveLabel = document.getElementById('live-label');
        const placeholder  = document.getElementById('preview-placeholder');
        const content      = document.getElementById('preview-content');
        const loadingEl    = document.getElementById('preview-loading');
        const notfoundEl   = document.getElementById('preview-notfound');
        const judulEl      = document.getElementById('preview-judul');
        const tanggalEl    = document.getElementById('preview-tanggal');
        const hiddenJenis  = document.getElementById('hidden-jenis');
        const hiddenKep    = document.getElementById('hidden-keperluan');
        const validBanner  = document.getElementById('validation-banner');
        const submitBtn    = document.querySelector('#form-pengajuan button[type="submit"]');

        let eligibilityValid = true;

        const fNama      = document.getElementById('f-nama');
        const fNik       = document.getElementById('f-nik');
        const fTempat    = document.getElementById('f-tempat');
        const fTgl       = document.getElementById('f-tgl');
        const fGender    = document.getElementById('f-gender');
        const statusKawinVal = document.getElementById('f-status-kawin-display')?.textContent.trim() || '{{ $p->status_perkawinan ?? "Belum Kawin" }}';
        const fAgama     = document.getElementById('f-agama');
        const fPekerjaan = document.getElementById('f-pekerjaan');
        const fAlamat    = document.getElementById('f-alamat');
        const fKeperluan = document.getElementById('f-keperluan');

        document.getElementById('hidden-status-kawin').value = statusKawinVal;

        let rawPembuka = '';
        let rawPenutup = '';

        function isSkmSelected() {
            const opt = selEl.options[selEl.selectedIndex];
            return selEl.value == '4' || (opt && opt.dataset.kode === 'SKM');
        }

        function formatDate(dateStr) {
            if (!dateStr) return '-';
            const d = new Date(dateStr);
            if (isNaN(d)) return dateStr;
            return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        }

        function replacePlaceholders(html) {
            if (!html) return '';
            const isKematian = isSkmSelected();
            const namaVal = isKematian ? (document.getElementById('f-kem-nama')?.value || '-') : (fNama.value || '-');
            const tglVal = isKematian ? (document.getElementById('f-kem-tgl-lahir')?.value || '') : (fTgl.value || '');
            return html
                .replaceAll('{$nama}',             namaVal)
                .replaceAll('{$nik}',              fNik.value || '-')
                .replaceAll('{$tempat_lahir}',     fTempat.value || '-')
                .replaceAll('{$tanggal_lahir}',    formatDate(tglVal))
                .replaceAll('{$jenis_kelamin}',    fGender.value || '-')
                .replaceAll('{$status_perkawinan}',statusKawinVal)
                .replaceAll('{$agama}',            fAgama.value || '-')
                .replaceAll('{$pekerjaan}',        fPekerjaan.value || '-')
                .replaceAll('{$alamat}',           fAlamat.value || '-')
                .replaceAll('{$keperluan}',        fKeperluan.value.trim() || '<em style="color:#9ca3af">[Isi keperluan]</em>');
        }

        function renderPreview() {
            const isKematian = isSkmSelected();
            const namaVal = isKematian ? (document.getElementById('f-kem-nama')?.value || '-') : (fNama.value || '-');
            const tglVal = isKematian ? (document.getElementById('f-kem-tgl-lahir')?.value || '') : (fTgl.value || '');

            document.getElementById('td-nama').textContent         = namaVal;
            document.getElementById('td-nik').textContent          = fNik.value || '-';
            document.getElementById('td-ttl').textContent          = (fTempat.value || '-') + ' / ' + (formatDate(tglVal) || '-');
            document.getElementById('td-jk').textContent           = fGender.value || '-';
            document.getElementById('td-kwn').textContent          = 'Indonesia';
            document.getElementById('td-agama').textContent        = fAgama.value || '-';
            document.getElementById('td-status-kawin').textContent = statusKawinVal;
            document.getElementById('td-pekerjaan').textContent    = fPekerjaan.value || '-';
            document.getElementById('td-alamat').textContent       = fAlamat.value || '-';

            document.getElementById('preview-pembuka').innerHTML = replacePlaceholders(rawPembuka);
            document.getElementById('preview-penutup').innerHTML = replacePlaceholders(rawPenutup);

            hiddenKep.value = fKeperluan.value;
        }

        function setLoading(on) {
            loadingEl.style.display = on ? 'flex' : 'none';
        }

        function showPlaceholder() {
            placeholder.style.display = 'flex';
            content.style.display = 'none';
            notfoundEl.style.display = 'none';
            liveDot.style.background = '#d1d5db';
            liveLabel.textContent = '— Pilih jenis surat dahulu';
        }

        function enablePanels(on) {
            panelData.style.opacity = on ? '1' : '.4';
            panelData.style.pointerEvents = on ? 'all' : 'none';
            panelSub.style.opacity = on ? '1' : '.4';
            panelSub.style.pointerEvents = on ? 'all' : 'none';
        }

        async function fetchTemplate(jenisSuratId) {
            setLoading(true);
            try {
                const res  = await fetch(`${TEMPLATE_URL}/${jenisSuratId}`);
                const data = await res.json();
                setLoading(false);

                if (!data.found) {
                    showPlaceholder();
                    notfoundEl.style.display = 'flex';
                    rawPembuka = ''; rawPenutup = '';
                    enablePanels(true);
                    liveLabel.textContent = '— Template belum tersedia';
                    document.getElementById('syarat-container').innerHTML = 'Tidak ada persyaratan khusus.';
                    return;
                }

                placeholder.style.display = 'none';
                content.style.display = 'block';
                notfoundEl.style.display = 'none';

                judulEl.textContent = data.judul_surat || '';
                tanggalEl.textContent = TODAY;

                rawPembuka = data.isi_pembuka || '';
                rawPenutup = data.isi_penutup || '';

                document.getElementById('preview-data-table').style.display =
                    (rawPembuka || rawPenutup) ? 'table' : 'none';

                let syaratHtml = '';
                if (data.persyaratan) {
                    const items = data.persyaratan.split(/\r?\n/).filter(i => i.trim());
                    if (items.length > 0) {
                        syaratHtml = '<ul style="margin:0;padding-left:16px;list-style-type:disc">';
                        items.forEach(i => syaratHtml += `<li>${i}</li>`);
                        syaratHtml += '</ul>';
                    } else {
                        syaratHtml = 'Tidak ada persyaratan khusus.';
                    }
                } else {
                    syaratHtml = 'Tidak ada persyaratan khusus.';
                }
                document.getElementById('syarat-container').innerHTML = syaratHtml;

                liveDot.style.background = '#22c55e';
                liveLabel.textContent = '— Update otomatis saat Anda mengetik';

                enablePanels(true);
                renderPreview();
            } catch(e) {
                setLoading(false);
                showPlaceholder();
            }
        }

        function renderBanner(result) {
            if (!validBanner) return;
            validBanner.innerHTML = '';
            validBanner.style.display = 'none';

            const hasErrors   = result.errors   && result.errors.length > 0;
            const hasWarnings = result.warnings && result.warnings.length > 0;
            const hasInfo     = result.info     && result.info.length > 0;

            if (!hasErrors && !hasWarnings && !hasInfo) return;

            let html = '';
            if (hasErrors) {
                html += `<div style="background:#fef2f2;border:1.5px solid #fca5a5;padding:14px 16px;">
                    <p style="font-weight:700;color:#b91c1c;margin-bottom:4px">Tidak Memenuhi Syarat</p>
                    <ul style="margin:0;padding-left:16px;color:#dc2626">${result.errors.map(e => `<li style="margin-bottom:4px">${e}</li>`).join('')}</ul>
                    <p style="margin-top:8px;font-size:.72rem;color:#ef4444">Pengajuan tidak dapat dikirim. Hubungi admin desa untuk memperbaiki data.</p>
                    </div>`;
            }
            if (hasWarnings) {
                html += `<div style="background:#fffbeb;border-top:${hasErrors?'0':'1.5px solid #fbbf24'};border-left:1.5px solid #fbbf24;border-right:1.5px solid #fbbf24;border-bottom:1.5px solid #fbbf24;padding:12px 16px;">
                    <p style="font-weight:700;color:#92400e;margin-bottom:4px">Perlu Perhatian</p>
                    <ul style="margin:0;padding-left:16px;color:#b45309">${result.warnings.map(w => `<li style="margin-bottom:4px">${w}</li>`).join('')}</ul></div>`;
            }
            if (hasInfo) {
                html += `<div style="background:#eff6ff;border-top:${(hasErrors||hasWarnings)?'0':'1.5px solid #93c5fd'};border-left:1.5px solid #93c5fd;border-right:1.5px solid #93c5fd;border-bottom:1.5px solid #93c5fd;padding:12px 16px;">
                    <p style="font-weight:700;color:#1e40af;margin-bottom:4px">Informasi</p>
                    <ul style="margin:0;padding-left:16px;color:#1d4ed8">${result.info.map(i => `<li style="margin-bottom:4px">${i}</li>`).join('')}</ul></div>`;
            }

            if (!hasErrors && result.valid) {
                html = `<div style="background:#f0fdf4;border:1.5px solid #86efac;padding:12px 16px;">
                    <p style="color:#15803d;font-weight:600">Data Anda memenuhi syarat untuk surat ini.</p></div>` + html;
            }

            validBanner.innerHTML = html;
            validBanner.style.display = 'block';
            validBanner.style.animation = 'fadeInBanner .3s ease';
        }

        function updateSubmitButton(valid) {
            eligibilityValid = valid;
            if (!submitBtn) return;
            submitBtn.disabled = !valid;
            submitBtn.style.opacity = valid ? '1' : '.4';
            submitBtn.style.cursor  = valid ? 'pointer' : 'not-allowed';
            submitBtn.title = valid ? '' : 'Perbaiki data terlebih dahulu.';
        }

        async function fetchEligibility(jenisSuratId) {
            try {
                const res    = await fetch(`${CHECK_URL}/${jenisSuratId}`);
                const result = await res.json();
                renderBanner(result);
                updateSubmitButton(result.valid);
            } catch(e) {
                updateSubmitButton(true);
            }
        }

        selEl.addEventListener('change', function () {
            hiddenJenis.value = this.value;
            if (validBanner) { validBanner.innerHTML = ''; validBanner.style.display = 'none'; }
            updateSubmitButton(true);

            if (isSkmSelected()) {
                document.getElementById('label-data-utama').textContent = '(2) Data Almarhum / Orang Yang Meninggal';
                document.getElementById('panel-kematian').style.display = 'block';
                fNik.removeAttribute('readonly');
                fNik.style.background = '#fff';
                fNik.style.color = '#374151';
                fNik.style.cursor = 'text';
            } else {
                document.getElementById('label-data-utama').textContent = '(2) Edit Data (Opsional)';
                document.getElementById('panel-kematian').style.display = 'none';
                fNik.setAttribute('readonly', 'readonly');
                fNik.style.background = '#f9fafb';
                fNik.style.color = '#6b7280';
                fNik.style.cursor = 'not-allowed';
                fNik.value = DEFAULT_NIK;
            }

            if (!this.value) { showPlaceholder(); enablePanels(false); return; }

            fetchTemplate(this.value);
            fetchEligibility(this.value);
        });

        [fNama, fNik, fTempat, fTgl, fGender, fAgama, fPekerjaan, fAlamat].forEach(el => {
            if (el) el.addEventListener('input', renderPreview);
        });
        fAgama.addEventListener('change',  renderPreview);
        fGender.addEventListener('change', renderPreview);
        document.getElementById('f-kem-nama')?.addEventListener('input', renderPreview);
        document.getElementById('f-kem-tgl-lahir')?.addEventListener('input', renderPreview);

        const kepCounter = document.getElementById('kep-counter');
        const kepHint    = document.getElementById('kep-hint');
        function updateKepCounter() {
            const len = fKeperluan.value.trim().length;
            kepCounter.textContent = len + ' karakter';
            if (len > 0 && len < 5) {
                kepCounter.style.color = '#dc2626';
                kepHint.style.display = 'inline';
            } else {
                kepCounter.style.color = len >= 5 ? '#16a34a' : '#9ca3af';
                kepHint.style.display = 'none';
            }
            hiddenKep.value = fKeperluan.value;
            renderPreview();
        }
        fKeperluan.addEventListener('input', updateKepCounter);

        (function() {
            const trigger    = document.getElementById('f-file-syarat-trigger');
            const realInput  = document.getElementById('f-file-syarat');
            const fileList   = document.getElementById('file-list');
            const counter    = document.getElementById('file-counter');
            const countSpan  = document.getElementById('file-count');
            const sizeSpan   = document.getElementById('file-size-total');
            const uploadArea = document.getElementById('upload-area');

            const errorBanner = document.createElement('div');
            errorBanner.style.cssText = 'display:none;margin-top:10px;background:#fee2e2;border:1.5px solid #fca5a5;color:#991b1b;border-radius:8px;padding:8px 12px;font-size:.7rem;line-height:1.4;text-align:left;';
            uploadArea.appendChild(errorBanner);

            const MAX_FILES  = 5;
            const MAX_BYTES  = 5 * 1024 * 1024;
            let selectedFiles = [];

            function formatSize(bytes) {
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
                return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
            }

            function iconForType(file) {
                const ext = file.name.split('.').pop().toLowerCase();
                return ext === 'pdf'
                    ? `<span style="background:#fee2e2;color:#b91c1c;border-radius:6px;padding:2px 7px;font-size:.65rem;font-weight:700">PDF</span>`
                    : `<span style="background:#dbeafe;color:#1d4ed8;border-radius:6px;padding:2px 7px;font-size:.65rem;font-weight:700">IMG</span>`;
            }

            function showError(message) {
                errorBanner.textContent = message;
                errorBanner.style.display = 'block';
                uploadArea.style.borderColor = '#dc2626';
                setTimeout(() => {
                    errorBanner.style.display = 'none';
                    uploadArea.style.borderColor = selectedFiles.length > 0 ? '#15803d' : '#d1d5db';
                }, 6000);
            }

            function renderList() {
                fileList.innerHTML = '';
                const dt = new DataTransfer();

                if (selectedFiles.length === 0) {
                    counter.style.display = 'none';
                    uploadArea.style.borderColor = '#d1d5db';
                    realInput.files = dt.files;
                    return;
                }

                uploadArea.style.borderColor = '#15803d';
                counter.style.display = 'block';
                countSpan.textContent = selectedFiles.length;
                sizeSpan.textContent = formatSize(selectedFiles.reduce((s, f) => s + f.size, 0));

                selectedFiles.forEach((file, idx) => {
                    dt.items.add(file);
                    const row = document.createElement('div');
                    row.style.cssText = 'display:flex;align-items:center;gap:8px;background:#f0fdf4;border:1.5px solid #bbf7d0;border-radius:8px;padding:6px 10px;font-size:.72rem;margin-top:6px;';
                    row.innerHTML = `${iconForType(file)}
                        <span style="flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#374151" title="${file.name}">${file.name}</span>
                        <span style="color:#6b7280;white-space:nowrap">${formatSize(file.size)}</span>
                        <button type="button" data-idx="${idx}" style="background:#fee2e2;color:#b91c1c;border:none;border-radius:6px;padding:3px 8px;cursor:pointer;font-size:.7rem;font-weight:700;flex-shrink:0">Hapus</button>`;
                    fileList.appendChild(row);
                });

                realInput.files = dt.files;

                fileList.querySelectorAll('button[data-idx]').forEach(btn => {
                    btn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        selectedFiles.splice(parseInt(this.dataset.idx), 1);
                        renderList();
                    });
                });
            }

            function handleFiles(files) {
                const rejected = [];
                const allowed = ['pdf', 'jpg', 'jpeg', 'png'];

                Array.from(files).forEach(file => {
                    const ext = file.name.split('.').pop().toLowerCase();
                    if (!allowed.includes(ext)) { rejected.push(`"${file.name}" ditolak: Format harus PDF/JPG/PNG.`); return; }
                    if (file.size > MAX_BYTES) { rejected.push(`"${file.name}" ditolak: Maksimal 5MB.`); return; }
                    if (selectedFiles.some(f => f.name === file.name && f.size === file.size)) { rejected.push(`"${file.name}" sudah dipilih.`); return; }
                    if (selectedFiles.length >= MAX_FILES) { rejected.push(`Maksimal ${MAX_FILES} berkas.`); return; }
                    selectedFiles.push(file);
                });

                if (rejected.length > 0) showError(rejected.join(' '));
                else errorBanner.style.display = 'none';
                renderList();
            }

            ['dragenter', 'dragover'].forEach(ev => {
                uploadArea.addEventListener(ev, e => { e.preventDefault(); e.stopPropagation(); uploadArea.style.borderColor = '#15803d'; uploadArea.style.background = '#f0fdf4'; });
            });
            ['dragleave', 'drop'].forEach(ev => {
                uploadArea.addEventListener(ev, e => { e.preventDefault(); e.stopPropagation(); uploadArea.style.borderColor = selectedFiles.length > 0 ? '#15803d' : '#d1d5db'; uploadArea.style.background = '#fff'; });
            });
            uploadArea.addEventListener('drop', e => handleFiles(e.dataTransfer.files));
            uploadArea.addEventListener('click', e => {
                if (e.target.tagName.toLowerCase() === 'button' || e.target.closest('button') || e.target.closest('#file-list')) return;
                trigger.click();
            });
            trigger.addEventListener('change', function() { handleFiles(this.files); this.value = ''; });
        })();

        document.getElementById('form-pengajuan').addEventListener('submit', function(e) {
            if (!selEl.value) { e.preventDefault(); alert('Pilih jenis surat terlebih dahulu.'); return; }
            if (fKeperluan.value.trim().length < 5) { e.preventDefault(); alert('Keperluan minimal 5 karakter.'); return; }

            if (!eligibilityValid) {
                e.preventDefault();
                if (validBanner) validBanner.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            const fileInput = document.getElementById('f-file-syarat');
            if (!fileInput.files || fileInput.files.length === 0) {
                e.preventDefault();
                alert('Peringatan: Anda wajib melampirkan minimal 1 Dokumen Persyaratan.');
                document.getElementById('upload-area').style.borderColor = '#dc2626';
                document.getElementById('upload-area').scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            hiddenJenis.value = selEl.value;
            hiddenKep.value   = fKeperluan.value;
            document.getElementById('hidden-tempat').value    = fTempat.value;
            document.getElementById('hidden-gender').value    = fGender.value;
            document.getElementById('hidden-agama').value     = fAgama.value;
            document.getElementById('hidden-pekerjaan').value = fPekerjaan.value;
            document.getElementById('hidden-alamat').value    = fAlamat.value;
            document.getElementById('hidden-nik').value       = fNik.value;

            if (isSkmSelected()) {
                document.getElementById('hidden-nama').value     = document.getElementById('f-kem-nama').value;
                document.getElementById('hidden-tgl').value      = document.getElementById('f-kem-tgl-lahir').value;
                document.getElementById('h-kem-hari').value      = document.getElementById('f-kem-hari').value;
                document.getElementById('h-kem-tgl').value       = document.getElementById('f-kem-tgl').value;
                document.getElementById('h-kem-tempat').value    = document.getElementById('f-kem-tempat').value;
                document.getElementById('h-kem-sebab').value     = document.getElementById('f-kem-sebab').value;
                document.getElementById('h-kem-jam').value       = document.getElementById('f-kem-jam').value;
                document.getElementById('h-pel-hub').value       = document.getElementById('f-pel-hub').value;
            } else {
                document.getElementById('hidden-nama').value = fNama.value;
                document.getElementById('hidden-tgl').value  = fTgl.value;
            }
        });

        if (selEl.value) {
            hiddenJenis.value = selEl.value;
            fetchTemplate(selEl.value);
            fetchEligibility(selEl.value);
        }
    </script>
    @endif
</x-app-layout>
