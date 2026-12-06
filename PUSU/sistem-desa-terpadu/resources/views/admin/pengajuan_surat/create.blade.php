<x-app-layout>
    <x-slot name="header">Buat / Terbitkan Surat</x-slot>

    <div class="g-card" style="max-width:960px;box-shadow:0 1px 4px rgba(0,0,0,.07)">
        <div class="g-card-header">
            <div>
                <h3>Buat Pengajuan / Terbitkan Surat Resmi</h3>
                <p>Pilih warga dari database penduduk terpadu dan jenis surat yang akan dibuat</p>
            </div>
            <a href="{{ route('admin.pengajuan_surat.index') }}" class="btn btn-outline btn-sm">← Kembali</a>
        </div>

        <form action="{{ route('admin.pengajuan_surat.store') }}" method="POST" enctype="multipart/form-data" style="padding:24px;display:flex;flex-direction:column;gap:18px">
            @csrf
            @if($errors->any())
                <div class="alert-error">
                    <ul style="list-style:disc;list-style-position:inside">
                        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="f-label">Pilih Warga (Penduduk) *</label>
                    <select name="id_penduduk" id="select-penduduk" class="f-input" required onchange="fillPendudukData()">
                        <option value="">— Pilih Warga —</option>
                        @foreach($penduduks as $w)
                            <option value="{{ $w->id_penduduk }}"
                                data-nama="{{ $w->nama }}"
                                data-nik="{{ $w->no_nik }}"
                                data-tempat="{{ $w->tempat_lahir }}"
                                data-tgl="{{ optional($w->tgl_lahir)->format('Y-m-d') }}"
                                data-jk="{{ $w->jenis_kelamin }}"
                                data-kawin="{{ $w->status_perkawinan ?? 'Belum Kawin' }}"
                                data-kwn="{{ $w->kewarganegaraan ?? 'WNI' }}"
                                data-agama="{{ $w->agama }}"
                                data-pekerjaan="{{ $w->pekerjaan }}"
                                data-alamat="{{ $w->alamat_lengkap }}"
                                {{ old('id_penduduk') == $w->id_penduduk ? 'selected' : '' }}>
                                {{ $w->nama }} {{ $w->no_nik ? '(' . $w->no_nik . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="f-label">Jenis Surat *</label>
                    <select name="id_jenis_surat" id="select-jenis" class="f-input" required onchange="toggleSkmFields()">
                        <option value="">— Pilih Jenis Surat —</option>
                        @foreach($jenisSurats as $js)
                            <option value="{{ $js->id_jenis_surat }}" data-kode="{{ $js->kode_surat }}" {{ old('id_jenis_surat') == $js->id_jenis_surat ? 'selected' : '' }}>
                                [{{ $js->kode_surat }}] {{ $js->nama_surat }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Data Snapshot Pemohon --}}
            <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:16px">
                <p style="font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;margin-bottom:12px">Data Pemohon (Terisi Otomatis dari Data Warga)</p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="f-label">Nama Lengkap</label>
                        <input type="text" name="nama" id="dp_nama" value="{{ old('nama') }}" class="f-input" required>
                    </div>
                    <div>
                        <label class="f-label">NIK</label>
                        <input type="text" name="nik" id="dp_nik" value="{{ old('nik') }}" class="f-input">
                    </div>
                    <div>
                        <label class="f-label">Jenis Kelamin</label>
                        <select name="jenis_kelamin" id="dp_jk" class="f-input">
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="f-label">Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" id="dp_tempat" value="{{ old('tempat_lahir') }}" class="f-input">
                    </div>
                    <div>
                        <label class="f-label">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" id="dp_tgl" value="{{ old('tanggal_lahir') }}" class="f-input">
                    </div>
                    <div>
                        <label class="f-label">Agama</label>
                        <input type="text" name="agama" id="dp_agama" value="{{ old('agama') }}" class="f-input">
                    </div>
                    <div>
                        <label class="f-label">Status Perkawinan</label>
                        <input type="text" name="status_perkawinan" id="dp_kawin" value="{{ old('status_perkawinan') }}" class="f-input">
                    </div>
                    <div>
                        <label class="f-label">Kewarganegaraan</label>
                        <input type="text" name="kewarganegaraan" id="dp_kwn" value="{{ old('kewarganegaraan', 'WNI') }}" class="f-input">
                    </div>
                    <div>
                        <label class="f-label">Pekerjaan</label>
                        <input type="text" name="pekerjaan" id="dp_pekerjaan" value="{{ old('pekerjaan') }}" class="f-input">
                    </div>
                    <div class="md:col-span-3">
                        <label class="f-label">Alamat</label>
                        <input type="text" name="alamat" id="dp_alamat" value="{{ old('alamat') }}" class="f-input">
                    </div>
                </div>
            </div>

            {{-- Panel Khusus SKM --}}
            <div id="panel-skm" style="display:none;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:16px">
                <p style="font-size:.75rem;font-weight:700;color:#92400e;text-transform:uppercase;margin-bottom:12px">Data Khusus Surat Keterangan Kematian (SKM)</p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div><label class="f-label">Hari Meninggal</label><input type="text" name="kematian_hari" class="f-input" placeholder="Senin"></div>
                    <div><label class="f-label">Tanggal Meninggal</label><input type="date" name="kematian_tanggal" class="f-input"></div>
                    <div><label class="f-label">Jam Kematian</label><input type="text" name="kematian_jam" class="f-input" placeholder="14:30 WITA"></div>
                    <div><label class="f-label">Tempat Meninggal</label><input type="text" name="kematian_tempat" class="f-input"></div>
                    <div class="md:col-span-2"><label class="f-label">Penyebab Kematian</label><input type="text" name="kematian_penyebab" class="f-input"></div>
                    <div><label class="f-label">Nama Pelapor</label><input type="text" name="pelapor_nama" class="f-input"></div>
                    <div><label class="f-label">NIK Pelapor</label><input type="text" name="pelapor_nik" class="f-input"></div>
                    <div><label class="f-label">TTL Pelapor</label><input type="text" name="pelapor_ttl" class="f-input"></div>
                    <div><label class="f-label">Pekerjaan Pelapor</label><input type="text" name="pelapor_pekerjaan" class="f-input"></div>
                    <div><label class="f-label">Alamat Pelapor</label><input type="text" name="pelapor_alamat" class="f-input"></div>
                    <div><label class="f-label">Hubungan Pelapor</label><input type="text" name="pelapor_hubungan" class="f-input"></div>
                </div>
            </div>

            <div>
                <label class="f-label">Keperluan *</label>
                <textarea name="keperluan" rows="2" class="f-input" placeholder="Jelaskan keperluan pembuatan surat..." required>{{ old('keperluan') }}</textarea>
            </div>

            <div>
                <label class="f-label">Lampiran Persyaratan (Opsional, PDF/JPG/PNG maks 5MB)</label>
                <input type="file" name="file_persyaratan[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="f-input" style="padding:7px">
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:10px;border-top:1px solid #f3f4f6">
                <button type="submit" name="terbitkan_langsung" value="0" class="btn btn-outline">Simpan (Status Menunggu)</button>
                <button type="submit" name="terbitkan_langsung" value="1" class="btn btn-primary">Buat &amp; Terbitkan PDF Resmi Sekarang</button>
            </div>
        </form>
    </div>

    <script>
        function fillPendudukData() {
            const sel = document.getElementById('select-penduduk');
            const opt = sel.options[sel.selectedIndex];
            if (!opt || !opt.value) return;
            document.getElementById('dp_nama').value = opt.dataset.nama || '';
            document.getElementById('dp_nik').value = opt.dataset.nik || '';
            document.getElementById('dp_tempat').value = opt.dataset.tempat || '';
            document.getElementById('dp_tgl').value = opt.dataset.tgl || '';
            document.getElementById('dp_jk').value = opt.dataset.jk || 'Laki-laki';
            document.getElementById('dp_kawin').value = opt.dataset.kawin || 'Belum Kawin';
            document.getElementById('dp_kwn').value = opt.dataset.kwn || 'WNI';
            document.getElementById('dp_agama').value = opt.dataset.agama || '';
            document.getElementById('dp_pekerjaan').value = opt.dataset.pekerjaan || '';
            document.getElementById('dp_alamat').value = opt.dataset.alamat || '';
        }
        function toggleSkmFields() {
            const sel = document.getElementById('select-jenis');
            const opt = sel.options[sel.selectedIndex];
            const isSkm = opt && (opt.dataset.kode === 'SKM' || opt.value === '4');
            document.getElementById('panel-skm').style.display = isSkm ? 'block' : 'none';
        }
    </script>
</x-app-layout>
