@php
    $wargaRoutePrefix = $wargaRoutePrefix ?? 'admin.warga';
    $isReadOnly = $isReadOnly ?? false;
@endphp

<x-app-layout>
    <x-slot name="header">Data Penduduk Database</x-slot>
    @include('data-warga.partials.assets', ['liveCheckUrl' => route($wargaRoutePrefix . '.list')])

    <div class="space-y-6">
        {{-- Header Card (Harmonized with Karombo Banner) --}}
        <div class="g-card">
            <div class="g-card-header">
                <div>
                    <h3>Data Penduduk &amp; Statistik Database</h3>
                    <p>{{ $isReadOnly ? 'Lihat data warga, status kependudukan (Aktif/Pindah), deteksi duplikat, filter tingkat lanjut, serta ekspor Excel' : 'Kelola data warga, status kependudukan (Aktif/Pindah), anti-duplikat, serta filter tingkat lanjut' }}</p>
                </div>
                @unless($isReadOnly)
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="toggleAddForm()" class="btn btn-yellow">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Tambah Data Baru
                        </button>
                        <a href="{{ route($wargaRoutePrefix . '.list', ['action' => 'delete_all', 'confirm' => 'yes']) }}" onclick="return confirmDeleteAll();" class="btn btn-danger">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            Hapus Semua
                        </a>
                    </div>
                @endunless
            </div>
        </div>

        {{-- Alerts (Red / Yellow / Green) --}}
        @if (session('dw_error'))
            <div class="alert alert-danger fade-in flex items-start justify-between gap-3 p-4 rounded-xl">
                <div class="flex items-start gap-2.5">
                    <svg class="w-5 h-5 text-rose-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div class="text-xs font-semibold leading-relaxed">{!! session('dw_error') !!}</div>
                </div>
                <button type="button" onclick="this.closest('.alert').remove()" class="text-slate-400 hover:text-slate-700 text-sm font-black p-0.5 rounded transition-colors shrink-0">✕</button>
            </div>
            <script>document.addEventListener('DOMContentLoaded', function() { if (typeof AppToast !== 'undefined') AppToast.show(@json(session('dw_error')), 'red', 7000); });</script>
        @endif
        @if (session('dw_warning'))
            <div class="alert bg-amber-50 border border-amber-300 text-amber-950 fade-in flex items-start justify-between gap-3 p-4 rounded-xl">
                <div class="flex items-start gap-2.5">
                    <svg class="w-5 h-5 text-amber-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <div class="text-xs font-semibold leading-relaxed">{!! session('dw_warning') !!}</div>
                </div>
                <button type="button" onclick="this.closest('.alert').remove()" class="text-slate-400 hover:text-slate-700 text-sm font-black p-0.5 rounded transition-colors shrink-0">✕</button>
            </div>
            <script>document.addEventListener('DOMContentLoaded', function() { if (typeof AppToast !== 'undefined') AppToast.show(@json(session('dw_warning')), 'yellow', 7000); });</script>
        @endif
        @if (session('dw_success'))
            <div class="alert alert-success fade-in flex items-start justify-between gap-3 p-4 rounded-xl">
                <div class="flex items-start gap-2.5">
                    <svg class="w-5 h-5 text-emerald-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <div class="text-xs font-semibold leading-relaxed">{!! session('dw_success') !!}</div>
                </div>
                <button type="button" onclick="this.closest('.alert').remove()" class="text-slate-400 hover:text-slate-700 text-sm font-black p-0.5 rounded transition-colors shrink-0">✕</button>
            </div>
            <script>document.addEventListener('DOMContentLoaded', function() { if (typeof AppToast !== 'undefined') AppToast.show(@json(session('dw_success')), 'green', 7000); });</script>
        @endif

        {{-- STATS SUMMARY CARDS --}}
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon stat-icon-blue">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                </div>
                <div>
                    <p class="stat-title">Total Penduduk &amp; KK</p>
                    <p class="stat-value">{{ number_format($overallStats['total_record']) }} <span class="text-xs font-normal text-slate-500">Jiwa</span></p>
                    <p class="text-xs text-slate-500">{{ number_format($overallStats['total_kk']) }} No. Keluarga (KK)</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon stat-icon-purple">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </div>
                <div>
                    <p class="stat-title">Jenis Kelamin</p>
                    <div class="text-xs font-medium text-slate-700 mt-1 space-y-0.5">
                        <p><span class="font-bold text-blue-600">{{ number_format($overallStats['total_laki']) }}</span> Laki-laki</p>
                        <p><span class="font-bold text-pink-600">{{ number_format($overallStats['total_perempuan']) }}</span> Perempuan</p>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon stat-icon-emerald">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                </div>
                <div>
                    <p class="stat-title">Cakupan Wilayah</p>
                    <p class="text-sm font-bold text-slate-800 mt-1">Desa Terpadu</p>
                    <p class="text-xs text-slate-500">Data Kependudukan &amp; Surat</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon stat-icon-amber">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                </div>
                <div>
                    <p class="stat-title">Hasil Pencarian</p>
                    <p class="stat-value">{{ number_format($totalRows) }} <span class="text-xs font-normal text-slate-500">Record</span></p>
                    <p class="text-xs text-slate-500">Dari total {{ number_format($overallStats['total_record']) }} data</p>
                </div>
            </div>
        </div>

        @unless($isReadOnly)
        {{-- ADD NEW RESIDENT FORM PANEL --}}
        <div id="addFormPanel" class="hidden bg-emerald-50 border border-emerald-200 rounded-xl p-6 shadow-sm fade-in">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-base font-bold text-emerald-900">Form Tambah Data Penduduk Baru</h2>
                <button type="button" onclick="toggleAddForm()" class="text-xs text-emerald-700 hover:underline font-semibold">Tutup Form</button>
            </div>
            <form method="POST" action="{{ route($wargaRoutePrefix . '.list.action', request()->query()) }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                @csrf
                <input type="hidden" name="action" value="add">
                @foreach ($dbFieldOrder as $field)
                    @if ($field === 'jumlah_jiwa')
                        <input type="hidden" id="add_jumlah_jiwa" name="{{ $field }}" value="1">
                        @continue
                    @endif
                    <div class="form-group">
                        <label class="form-label">{{ str_replace('_', ' ', $field) }}</label>
                        @if ($field === 'no_urut')
                            <input type="number" name="{{ $field }}" value="{{ $nextNoUrut }}" readonly class="form-control bg-slate-100 font-semibold cursor-not-allowed">
                        @elseif ($field === 'jenis_kelamin')
                            <select name="{{ $field }}" class="form-select">
                                <option value="Laki-laki">Laki-laki</option>
                                <option value="Perempuan">Perempuan</option>
                            </select>
                        @elseif ($field === 'status_dalam_keluarga')
                            <select name="{{ $field }}" class="form-select">
                                <option value="KEPALA KELUARGA">KEPALA KELUARGA</option>
                                <option value="ISTRI">ISTRI</option>
                                <option value="ANAK">ANAK</option>
                                <option value="LAINNYA">LAINNYA</option>
                            </select>
                        @elseif ($field === 'agama')
                            <select name="{{ $field }}" class="form-select">
                                <option value="ISLAM">ISLAM</option>
                                <option value="KRISTEN">KRISTEN</option>
                                <option value="KATHOLIK">KATHOLIK</option>
                                <option value="HINDU">HINDU</option>
                                <option value="BUDDHA">BUDDHA</option>
                                <option value="KHONGHUCU">KHONGHUCU</option>
                                <option value="LAINNYA">LAINNYA</option>
                            </select>
                        @elseif ($field === 'pendidikan')
                            <select name="{{ $field }}" class="form-select">
                                <option value="TIDAK/BELUM SEKOLAH">TIDAK/BELUM SEKOLAH</option>
                                <option value="SD/SEDERAJAT">SD/SEDERAJAT</option>
                                <option value="SLTP/SEDERAJAT">SLTP/SEDERAJAT</option>
                                <option value="SLTA/SEDERAJAT">SLTA/SEDERAJAT</option>
                                <option value="DIPLOMA I / II">DIPLOMA I / II</option>
                                <option value="AKADEMI/ DIPLOMA III/S. MUDA">AKADEMI/ DIPLOMA III/S. MUDA</option>
                                <option value="DIPLOMA IV/ STRATA I">DIPLOMA IV/ STRATA I</option>
                                <option value="STRATA II">STRATA II</option>
                                <option value="STRATA III">STRATA III</option>
                                <option value="LAINNYA">LAINNYA</option>
                            </select>
                        @elseif ($field === 'golongan_darah')
                            <select name="{{ $field }}" class="form-select">
                                @foreach (['-', 'A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $optGol)
                                    <option value="{{ $optGol }}">{{ $optGol }}</option>
                                @endforeach
                            </select>
                        @elseif ($field === 'status_perkawinan')
                            <select name="{{ $field }}" class="form-select">
                                <option value="BELUM KAWIN">BELUM KAWIN</option>
                                <option value="KAWIN">KAWIN</option>
                                <option value="CERAI HIDUP">CERAI HIDUP</option>
                                <option value="CERAI MATI">CERAI MATI</option>
                            </select>
                        @elseif ($field === 'tanggal_perkawinan')
                            <input type="date" name="{{ $field }}" class="form-control">
                        @elseif ($field === 'kewarganegaraan')
                            <input type="text" name="{{ $field }}" value="WNI" class="form-control">
                        @elseif ($field === 'tgl_lahir')
                            <input type="date" id="add_tgl_lahir" name="{{ $field }}" class="form-control">
                        @elseif ($field === 'umur')
                            <input type="number" id="add_umur" name="{{ $field }}" placeholder="Otomatis / Isi Umur" class="form-control font-semibold">
                        @elseif ($field === 'no_kk')
                            <input type="text" id="add_no_kk" name="{{ $field }}" oninput="cekJumlahJiwa(this.value)" placeholder="Masukkan No KK" class="form-control">
                        @elseif ($field === 'kecamatan')
                            <input type="text" name="{{ $field }}" value="LINGSAR" class="form-control">
                        @elseif ($field === 'desa')
                            <input type="text" name="{{ $field }}" value="GEGERUNG" class="form-control">
                        @else
                            <input type="text" name="{{ $field }}" placeholder="Masukkan {{ str_replace('_', ' ', $field) }}" class="form-control">
                        @endif
                    </div>
                @endforeach
                <div class="col-span-full flex items-center gap-3 mt-2">
                    <button type="submit" class="btn btn-primary text-xs">Simpan Data Baru</button>
                    <button type="button" onclick="toggleAddForm()" class="btn btn-secondary text-xs">Batal</button>
                </div>
            </form>
        </div>

        {{-- EDIT RESIDENT FORM PANEL --}}
        @if ($editData)
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-6 shadow-sm fade-in">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-base font-bold text-blue-900">Edit Data Penduduk (ID: {{ $editData['id'] }})</h2>
                    <a href="{{ route($wargaRoutePrefix . '.list') }}" class="text-xs text-blue-600 hover:underline font-semibold">Tutup Form Edit</a>
                </div>
                <form method="POST" action="{{ route($wargaRoutePrefix . '.list.action') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    @csrf
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="{{ $editData['id'] }}">
                    @foreach ($dbFieldOrder as $field)
                        @if ($field === 'jumlah_jiwa')
                            <input type="hidden" name="{{ $field }}" value="{{ $editData[$field] ?? '1' }}">
                            @continue
                        @endif
                        <div class="form-group">
                            <label class="form-label">{{ str_replace('_', ' ', $field) }}</label>
                            @if ($field === 'no_urut')
                                <input type="number" name="{{ $field }}" value="{{ $editData[$field] ?? '' }}" readonly class="form-control bg-slate-100 font-semibold cursor-not-allowed">
                            @elseif ($field === 'jenis_kelamin')
                                <select name="{{ $field }}" class="form-select">
                                    <option value="Laki-laki" {{ ($editData[$field] ?? '') === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                                    <option value="Perempuan" {{ ($editData[$field] ?? '') === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                                </select>
                            @elseif ($field === 'status_dalam_keluarga')
                                @php $currentStatus = strtoupper($editData[$field] ?? ''); @endphp
                                <select name="{{ $field }}" class="form-select">
                                    <option value="KEPALA KELUARGA" {{ $currentStatus === 'KEPALA KELUARGA' ? 'selected' : '' }}>KEPALA KELUARGA</option>
                                    <option value="ISTRI" {{ $currentStatus === 'ISTRI' ? 'selected' : '' }}>ISTRI</option>
                                    <option value="ANAK" {{ $currentStatus === 'ANAK' ? 'selected' : '' }}>ANAK</option>
                                    <option value="LAINNYA" {{ !in_array($currentStatus, ['KEPALA KELUARGA', 'ISTRI', 'ANAK']) ? 'selected' : '' }}>LAINNYA</option>
                                </select>
                            @elseif ($field === 'agama')
                                @php $currAgama = strtoupper($editData[$field] ?? ''); @endphp
                                <select name="{{ $field }}" class="form-select">
                                    @foreach (['ISLAM', 'KRISTEN', 'KATHOLIK', 'HINDU', 'BUDDHA', 'KHONGHUCU', 'LAINNYA'] as $optAgama)
                                        <option value="{{ $optAgama }}" {{ $currAgama === $optAgama ? 'selected' : '' }}>{{ $optAgama }}</option>
                                    @endforeach
                                </select>
                            @elseif ($field === 'pendidikan')
                                @php $currPddk = strtoupper($editData[$field] ?? ''); @endphp
                                <select name="{{ $field }}" class="form-select">
                                    @foreach (['TIDAK/BELUM SEKOLAH', 'SD/SEDERAJAT', 'SLTP/SEDERAJAT', 'SLTA/SEDERAJAT', 'DIPLOMA I / II', 'AKADEMI/ DIPLOMA III/S. MUDA', 'DIPLOMA IV/ STRATA I', 'STRATA II', 'STRATA III', 'LAINNYA'] as $optPddk)
                                        <option value="{{ $optPddk }}" {{ $currPddk === $optPddk ? 'selected' : '' }}>{{ $optPddk }}</option>
                                    @endforeach
                                </select>
                            @elseif ($field === 'golongan_darah')
                                @php $currGol = strtoupper($editData[$field] ?? ''); @endphp
                                <select name="{{ $field }}" class="form-select">
                                    @foreach (['-', 'A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $optGol)
                                        <option value="{{ $optGol }}" {{ $currGol === $optGol ? 'selected' : '' }}>{{ $optGol }}</option>
                                    @endforeach
                                </select>
                            @elseif ($field === 'status_perkawinan')
                                @php $currKawin = strtoupper($editData[$field] ?? ''); @endphp
                                <select name="{{ $field }}" class="form-select">
                                    @foreach (['BELUM KAWIN', 'KAWIN', 'CERAI HIDUP', 'CERAI MATI'] as $optKawin)
                                        <option value="{{ $optKawin }}" {{ $currKawin === $optKawin ? 'selected' : '' }}>{{ $optKawin }}</option>
                                    @endforeach
                                </select>
                            @elseif ($field === 'tanggal_perkawinan')
                                <input type="date" name="{{ $field }}" value="{{ $editData[$field] ?? '' }}" class="form-control">
                            @elseif ($field === 'kewarganegaraan')
                                <input type="text" name="{{ $field }}" value="{{ $editData[$field] ?? 'WNI' }}" class="form-control">
                            @elseif ($field === 'tgl_lahir')
                                <input type="date" id="edit_tgl_lahir" name="{{ $field }}" value="{{ $editData[$field] ?? '' }}" onchange="hitungUmurEdit()" class="form-control">
                            @elseif ($field === 'umur')
                                <input type="number" id="edit_umur" name="{{ $field }}" value="{{ $editData[$field] ?? '' }}" readonly class="form-control bg-slate-100 cursor-not-allowed">
                            @else
                                <input type="text" name="{{ $field }}" value="{{ $editData[$field] ?? '' }}" class="form-control">
                            @endif
                        </div>
                    @endforeach
                    <div class="col-span-full flex items-center gap-3 mt-2">
                        <button type="submit" class="btn btn-primary text-xs">Simpan Perubahan</button>
                        <a href="{{ route($wargaRoutePrefix . '.list') }}" class="btn btn-secondary text-xs">Batal</a>
                    </div>
                </form>
            </div>
        @endif
        @endunless

        {{-- ADVANCED FILTER & SEARCH PANEL --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
            <form method="GET" action="{{ route($wargaRoutePrefix . '.list') }}" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    <div class="lg:col-span-2 form-group">
                        <label class="form-label">Pencarian Universal</label>
                        <input type="text" name="q" value="{{ $filters['search'] }}" placeholder="Nama, NIK, No KK..." class="form-control px-3.5">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis Kelamin</label>
                        <select name="filter_jenis_kelamin" class="form-select">
                            <option value="">-- Semua --</option>
                            @foreach ($listJenisKelamin as $jk)
                                <option value="{{ $jk }}" {{ $filters['jenis_kelamin'] === $jk ? 'selected' : '' }}>{{ $jk }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Dusun</label>
                        <select name="filter_dusun" class="form-select">
                            <option value="">-- Semua --</option>
                            @foreach ($listDusun as $dsn)
                                <option value="{{ $dsn }}" {{ $filters['dusun'] === $dsn ? 'selected' : '' }}>{{ $dsn }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Desa</label>
                        <select name="filter_desa" class="form-select">
                            <option value="">-- Semua --</option>
                            @foreach ($listDesa as $ds)
                                <option value="{{ $ds }}" {{ $filters['desa'] === $ds ? 'selected' : '' }}>{{ $ds }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pekerjaan</label>
                        <select name="filter_pekerjaan" class="form-select">
                            <option value="">-- Semua --</option>
                            @foreach ($listPekerjaan as $pkj)
                                <option value="{{ $pkj }}" {{ $filters['pekerjaan'] === $pkj ? 'selected' : '' }}>{{ $pkj }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pt-3 border-t border-slate-100">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" class="btn btn-primary text-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                            Terapkan Filter
                        </button>
                        @if (!empty($filters['search']) || !empty($filters['jenis_kelamin']) || !empty($filters['dusun']) || !empty($filters['desa']) || !empty($filters['pekerjaan']) || !empty($filters['only_duplicates']) || !empty($filters['status_warga']))
                            <a href="{{ route($wargaRoutePrefix . '.list') }}" class="btn btn-secondary text-xs">Reset Filter</a>
                        @endif

                        @php
                            $isOnlyDup = !empty($filters['only_duplicates']);
                            $dupQuery = request()->query();
                            if ($isOnlyDup) {
                                unset($dupQuery['filter_duplicate'], $dupQuery['page']);
                                $dupBtnClass = 'bg-rose-600 text-white font-black border-rose-700 shadow-md';
                                $dupBtnLabel = '✓ Menampilkan Hanya Data Duplikat (Reset Filter)';
                            } else {
                                $dupQuery['filter_duplicate'] = '1';
                                $dupQuery['page'] = 1;
                                $dupBtnClass = 'bg-amber-100 hover:bg-amber-200 text-amber-950 border-amber-300 font-extrabold';
                                $dupBtnLabel = '⚠️ Filter Data Duplikat Saja';
                            }
                            $dupFilterUrl = route($wargaRoutePrefix . '.list', $dupQuery);
                        @endphp
                        <a href="{{ $dupFilterUrl }}" class="btn text-xs py-1.5 px-3 rounded-lg border transition-all flex items-center gap-1.5 {{ $dupBtnClass }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            {{ $dupBtnLabel }}
                        </a>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-slate-100 px-3 py-2 rounded-lg border border-slate-200 cursor-pointer transition-colors shadow-2xs">
                            <input type="checkbox" id="chk_export_highlight" name="highlight_duplicates" value="1" {{ $highlightDuplicates ? 'checked' : '' }} onchange="syncExportUrl()" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>Warnai Data Duplikat saat Export Excel</span>
                        </label>

                        @php
                            $exportQueryParams = request()->query();
                            $exportQueryParams['highlight_duplicates'] = $highlightDuplicates ? '1' : '0';
                            $exportUrl = route($wargaRoutePrefix . '.export', $exportQueryParams);
                        @endphp
                        <a id="btn_export_excel" href="{{ $exportUrl }}" download onclick="if(window.AppUtils) AppUtils.hideLoading();" class="btn btn-secondary text-xs text-emerald-700 border-emerald-300 hover:bg-emerald-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            Export Excel Sesuai Filter
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <script>
            function syncExportUrl() {
                const chk = document.getElementById('chk_export_highlight');
                const btn = document.getElementById('btn_export_excel');
                if (!btn || !chk) return;
                try {
                    let url = new URL(btn.href, window.location.origin);
                    url.searchParams.set('highlight_duplicates', chk.checked ? '1' : '0');
                    btn.href = url.pathname + url.search;
                } catch(e) { console.error(e); }
            }
        </script>

        {{-- LEGEND DATA DUPLIKAT --}}
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 bg-white rounded-xl border border-slate-200 shadow-2xs text-xs">
            <div class="flex flex-wrap items-center gap-2 font-medium text-slate-700">
                <span class="font-bold text-slate-900 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Pewarnaan Data Duplikat / Sama:
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-black" style="background-color: #fecdd3 !important; color: #881337 !important; border: 1px solid #fda4af !important;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background-color: #e11d48; display: inline-block;"></span> NIK Duplikat (Merah)
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-black" style="background-color: #a7f3d0 !important; color: #022c22 !important; border: 1px solid #6ee7b7 !important;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background-color: #059669; display: inline-block;"></span> No KK Sama / &gt;1 Warga (Hijau)
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-black" style="background-color: #fde68a !important; color: #451a03 !important; border: 1px solid #fcd34d !important;">
                    <span style="width: 8px; height: 8px; border-radius: 50%; background-color: #d97706; display: inline-block;"></span> Nama Sama (Kuning)
                </span>
            </div>
            <div class="text-[11px] text-slate-500 italic font-semibold">
                *Tersedia total {{ count($duplicateMaps['nik']) }} NIK duplikat, {{ count($duplicateMaps['kk']) }} KK ganda, dan {{ count($duplicateMaps['nama']) }} nama sama
            </div>
        </div>

        {{-- MAIN DATA TABLE --}}
        <div class="table-container">
            @if (empty($dataPenduduk))
                <div class="p-12 text-center text-slate-500">
                    <svg class="w-12 h-12 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                    <p class="font-medium text-slate-700">Data tidak ditemukan</p>
                    <p class="text-xs text-slate-400 mt-1">Belum ada data di database atau filter yang Anda pilih tidak cocok.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="excel-table">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 sticky-col">#</th>
                                @unless($isReadOnly)
                                    <th class="px-4 py-3 text-center">Aksi</th>
                                @endunless
                                <th class="px-4 py-3">STATUS WARGA</th>
                                @foreach ($dbFieldOrder as $field)
                                    <th class="px-4 py-3">{{ strtoupper(str_replace('_', ' ', $field)) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($dataPenduduk as $index => $row)
                                @php
                                    $rowNikTrim = !empty($row['no_nik']) ? trim((string) $row['no_nik']) : '';
                                    $rowKkTrim = !empty($row['no_kk']) ? trim((string) $row['no_kk']) : '';
                                    $rowNamaTrim = !empty($row['nama']) ? mb_strtolower(trim((string) $row['nama'])) : '';

                                    $hasNikDup = ($rowNikTrim !== '' && isset($duplicateMaps['nik'][$rowNikTrim]));
                                    $hasKkDup = ($rowKkTrim !== '' && isset($duplicateMaps['kk'][$rowKkTrim]));
                                    $hasNamaDup = ($rowNamaTrim !== '' && isset($duplicateMaps['nama'][$rowNamaTrim]));

                                    $trStyle = '';
                                    if ($hasNikDup) {
                                        $trStyle = 'border-left: 5px solid #e11d48 !important; background-color: #fff1f2 !important;';
                                    } elseif ($hasKkDup) {
                                        $trStyle = 'border-left: 5px solid #059669 !important; background-color: #ecfdf5 !important;';
                                    } elseif ($hasNamaDup) {
                                        $trStyle = 'border-left: 5px solid #d97706 !important; background-color: #fffbeb !important;';
                                    }
                                    $statusWarga = $row['status_warga'] ?? 'Aktif';
                                @endphp
                                <tr style="{{ $trStyle }}">
                                    <td class="px-4 py-3 sticky-col font-mono text-slate-500">{{ $offset + $index + 1 }}</td>
                                    @unless($isReadOnly)
                                        <td class="px-4 py-3 text-center">
                                            <div class="flex items-center justify-center gap-1.5">
                                                <a href="{{ route($wargaRoutePrefix . '.list', array_merge(request()->query(), ['action' => 'edit', 'id' => $row['id']])) }}" class="btn btn-secondary text-[11px] py-1 px-2">Edit</a>
                                                @if ($statusWarga === 'Aktif')
                                                    <button type="button" onclick="openPindahModal({{ $row['id'] }}, @js($row['nama']))" class="btn btn-secondary text-[11px] py-1 px-2 text-amber-800 border-amber-300 bg-amber-50 hover:bg-amber-100">Pindah</button>
                                                @else
                                                    <form method="POST" action="{{ route($wargaRoutePrefix . '.batalkan-pindah', $row['id']) }}" class="inline" onsubmit="return confirm('Kembalikan status warga {{ $row['nama'] }} ke Aktif?')">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn btn-secondary text-[11px] py-1 px-2 text-emerald-700 border-emerald-300 bg-emerald-50">Aktifkan</button>
                                                    </form>
                                                @endif
                                                <a href="{{ route($wargaRoutePrefix . '.list', array_merge(request()->query(), ['action' => 'delete', 'id' => $row['id']])) }}" onclick="return confirm('Apakah Anda yakin ingin menghapus data atas nama {{ $row['nama'] }}?');" class="btn btn-danger text-[11px] py-1 px-2">Hapus</a>
                                            </div>
                                        </td>
                                    @endunless
                                    <td class="px-4 py-3">
                                        @if ($statusWarga === 'Pindah')
                                            <span class="badge bg-amber-100 text-amber-800 border border-amber-300">Pindah</span>
                                        @elseif ($statusWarga === 'Meninggal')
                                            <span class="badge bg-rose-100 text-rose-800 border border-rose-300">Meninggal</span>
                                        @else
                                            <span class="badge bg-emerald-100 text-emerald-800 border border-emerald-300">Aktif</span>
                                        @endif
                                    </td>
                                    @foreach ($dbFieldOrder as $field)
                                        @php
                                            $val = $row[$field] ?? null;
                                            $strVal = $val !== null ? (string) $val : '';
                                            $trimmedVal = trim($strVal);

                                            $isNikDup = ($field === 'no_nik' && $trimmedVal !== '' && isset($duplicateMaps['nik'][$trimmedVal]));
                                            $isKkDup = ($field === 'no_kk' && $trimmedVal !== '' && isset($duplicateMaps['kk'][$trimmedVal]));
                                            $isNamaDup = ($field === 'nama' && $trimmedVal !== '' && isset($duplicateMaps['nama'][mb_strtolower($trimmedVal)]));

                                            $tdStyle = '';
                                            if ($isNikDup) {
                                                $tdStyle = 'background-color: #fecdd3 !important; color: #881337 !important; font-weight: 800;';
                                            } elseif ($isKkDup) {
                                                $tdStyle = 'background-color: #d1fae5 !important; color: #064e3b !important; font-weight: 800;';
                                            } elseif ($isNamaDup) {
                                                $tdStyle = 'background-color: #fef3c7 !important; color: #78350f !important; font-weight: 800;';
                                            }
                                        @endphp
                                        <td class="px-4 py-3 font-medium" style="{{ $tdStyle }}">
                                            @if ($isNikDup)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-black shadow-xs" style="background-color: #fda4af !important; color: #4c0519 !important; border: 1px solid #e11d48 !important;" title="NIK Duplikat di Database">
                                                    <span style="width: 7px; height: 7px; border-radius: 50%; background-color: #e11d48; display: inline-block;"></span>
                                                    {{ $strVal }}
                                                </span>
                                            @elseif ($isKkDup)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-black shadow-xs" style="background-color: #a7f3d0 !important; color: #022c22 !important; border: 1px solid #10b981 !important;" title="No KK Sama / >1 Warga">
                                                    <span style="width: 7px; height: 7px; border-radius: 50%; background-color: #059669; display: inline-block;"></span>
                                                    {{ $strVal }}
                                                </span>
                                            @elseif ($isNamaDup)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-black shadow-xs" style="background-color: #fde68a !important; color: #451a03 !important; border: 1px solid #f59e0b !important;" title="Nama Sama di Database">
                                                    <span style="width: 7px; height: 7px; border-radius: 50%; background-color: #d97706; display: inline-block;"></span>
                                                    {{ $strVal }}
                                                </span>
                                            @elseif ($field === 'jenis_kelamin' && $strVal !== '')
                                                <span class="badge {{ $strVal === 'Laki-laki' ? 'badge-info' : 'badge-purple' }}">{{ $strVal }}</span>
                                            @elseif ($strVal !== '')
                                                {{ $strVal }}
                                            @else
                                                <span class="text-slate-300">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- PAGINATION BAR & DIRECT PAGE JUMPER --}}
                @php
                    $queryPagination = request()->except('page');
                @endphp
                <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex flex-col lg:flex-row items-center justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600 font-medium">
                        <div>
                            Menampilkan <strong class="text-slate-950 font-bold">{{ number_format($startRow) }}</strong> - <strong class="text-slate-950 font-bold">{{ number_format($endRow) }}</strong> dari <strong class="text-emerald-800 font-black">{{ number_format($totalRows) }}</strong> Total Data
                        </div>
                        <div class="flex items-center gap-1.5 border-l border-slate-200 pl-3">
                            <span>Tampilkan:</span>
                            <select onchange="location = this.value;" class="form-select py-1 px-2 text-xs font-bold text-slate-800 rounded bg-white border-slate-300 cursor-pointer shadow-2xs">
                                @foreach ([10, 25, 50, 100, 500, 10000] as $limOpt)
                                    @php
                                        $optLabel = $limOpt === 10000 ? "Semua ({$totalRows} Data)" : "{$limOpt} Data / Hal";
                                        $limUrl = route($wargaRoutePrefix . '.list', array_merge($queryPagination, ['limit' => $limOpt, 'page' => 1]));
                                    @endphp
                                    <option value="{{ $limUrl }}" {{ $limit == $limOpt ? 'selected' : '' }}>{{ $optLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($totalPages > 1)
                            <div class="flex items-center gap-1 text-xs text-slate-500 mr-2">
                                <span>Lompat ke:</span>
                                <select onchange="location = this.value;" class="form-select py-1 px-2 text-xs font-extrabold text-blue-900 bg-blue-50 border-blue-200 rounded cursor-pointer shadow-2xs">
                                    @for ($p = 1; $p <= $totalPages; $p++)
                                        <option value="{{ route($wargaRoutePrefix . '.list', array_merge($queryPagination, ['page' => $p])) }}" {{ $p == $page ? 'selected' : '' }}>
                                            Hal {{ $p }} dari {{ $totalPages }}
                                        </option>
                                    @endfor
                                </select>
                            </div>
                        @endif

                        <div class="inline-flex rounded-lg shadow-2xs">
                            @if ($page > 1)
                                <a href="{{ route($wargaRoutePrefix . '.list', array_merge($queryPagination, ['page' => 1])) }}" class="btn btn-secondary text-xs rounded-r-none border-r-0" title="Halaman Pertama">« Awal</a>
                                <a href="{{ route($wargaRoutePrefix . '.list', array_merge($queryPagination, ['page' => $page - 1])) }}" class="btn btn-secondary text-xs rounded-none">‹ Prev</a>
                            @else
                                <span class="btn btn-secondary text-xs rounded-r-none border-r-0 opacity-40 cursor-not-allowed">« Awal</span>
                                <span class="btn btn-secondary text-xs rounded-none opacity-40 cursor-not-allowed">‹ Prev</span>
                            @endif

                            @php
                                $startPage = max(1, $page - 2);
                                $endPage = min($totalPages, $page + 2);
                            @endphp
                            @if ($startPage > 1)
                                <span class="px-2.5 py-1 bg-white border border-slate-200 text-xs font-bold text-slate-400">...</span>
                            @endif
                            @for ($p = $startPage; $p <= $endPage; $p++)
                                @php $activeClass = ($p == $page) ? 'bg-emerald-600 text-white font-black border-emerald-600' : 'bg-white text-slate-800 hover:bg-slate-100 border-slate-200 font-bold'; @endphp
                                <a href="{{ route($wargaRoutePrefix . '.list', array_merge($queryPagination, ['page' => $p])) }}" class="px-3 py-1 text-xs border transition-colors {{ $activeClass }}">{{ $p }}</a>
                            @endfor
                            @if ($endPage < $totalPages)
                                <span class="px-2.5 py-1 bg-white border border-slate-200 text-xs font-bold text-slate-400">...</span>
                            @endif

                            @if ($page < $totalPages)
                                <a href="{{ route($wargaRoutePrefix . '.list', array_merge($queryPagination, ['page' => $page + 1])) }}" class="btn btn-secondary text-xs rounded-none border-l-0">Next ›</a>
                                <a href="{{ route($wargaRoutePrefix . '.list', array_merge($queryPagination, ['page' => $totalPages])) }}" class="btn btn-secondary text-xs rounded-l-none" title="Halaman Terakhir">Akhir »</a>
                            @else
                                <span class="btn btn-secondary text-xs rounded-none border-l-0 opacity-40 cursor-not-allowed">Next ›</span>
                                <span class="btn btn-secondary text-xs rounded-l-none opacity-40 cursor-not-allowed">Akhir »</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @unless($isReadOnly)
    {{-- Modal Tandai Pindah (Fitur Karombo) --}}
    <div id="modal-pindah" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between border-b pb-3">
                <h3 class="text-sm font-bold text-slate-900">Tandai Warga Pindah — <span id="pindah-nama" class="text-emerald-700"></span></h3>
                <button type="button" onclick="document.getElementById('modal-pindah').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
            </div>
            <form id="form-pindah" method="POST" action="" class="space-y-3">
                @csrf
                <div>
                    <label class="form-label">Alamat Tujuan Pindah *</label>
                    <input type="text" name="alamat_tujuan_pindah" required class="form-control" placeholder="Alamat lengkap tujuan pindah">
                </div>
                <div>
                    <label class="form-label">Tanggal Pindah *</label>
                    <input type="date" name="tanggal_pindah" required value="{{ date('Y-m-d') }}" class="form-control">
                </div>
                <div>
                    <label class="form-label">Keterangan Pindah</label>
                    <textarea name="keterangan_pindah" rows="2" class="form-control" placeholder="Opsional"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('modal-pindah').classList.add('hidden')" class="btn btn-secondary text-xs">Batal</button>
                    <button type="submit" class="btn btn-primary text-xs">Simpan Status Pindah</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openPindahModal(id, nama) {
            const modal = document.getElementById('modal-pindah');
            const form = document.getElementById('form-pindah');
            document.getElementById('pindah-nama').textContent = nama;
            form.action = @js(route($wargaRoutePrefix . '.pindah', ['id' => '__ID__'])).replace('__ID__', id);
            modal.classList.remove('hidden');
        }
    </script>
    @endunless
</x-app-layout>
