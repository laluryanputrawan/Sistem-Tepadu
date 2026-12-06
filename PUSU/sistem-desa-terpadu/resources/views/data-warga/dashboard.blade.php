<x-app-layout>
    @php
        $wargaRoutePrefix = $wargaRoutePrefix ?? 'staf.warga';
        $isReadOnly = $isReadOnly ?? false;
    @endphp
    <x-slot name="header">Beranda Data Warga</x-slot>
    @include('data-warga.partials.assets', ['liveCheckUrl' => route($wargaRoutePrefix . '.dashboard')])

    <div class="space-y-6">
        {{-- NOTIFICATION / TOAST ALERT --}}
        @if (session('dw_message'))
            @php
                $dwStatus = session('dw_status');
                $dwStatusType = session('dw_status_type');
                $toastType = ($dwStatus === true || $dwStatusType === 'success')
                    ? 'success'
                    : ($dwStatusType === 'warning' ? 'warning' : 'danger');
                $dwMsg = session('dw_message');
            @endphp
            <div class="alert alert-{{ $toastType }} fade-in flex items-center justify-between shadow-xs border">
                <div class="flex items-center gap-2.5">
                    @if ($toastType === 'success')
                        <div class="p-1 bg-green-100 rounded-full text-green-800">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                        </div>
                    @elseif ($toastType === 'warning')
                        <div class="p-1 bg-amber-100 rounded-full text-amber-800">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01"></path></svg>
                        </div>
                    @else
                        <div class="p-1 bg-rose-100 rounded-full text-rose-800">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </div>
                    @endif
                    <span class="text-xs sm:text-sm font-bold">{!! $dwMsg !!}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-700 text-xs font-bold px-2 py-1">✕</button>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    if (typeof AppToast !== 'undefined') {
                        AppToast.show(@json($dwMsg), @json($toastType), 7000);
                    }
                });
            </script>
        @endif

        {{-- SECTION 1: HERO BANNER & BUTTON CEPAT --}}
        <div class="g-card" style="border:none;box-shadow:0 1px 4px rgba(0,0,0,.07)">
            <div style="background:#0f4c2a;padding:24px 28px;color:#fff;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px">
                <div>
                    <div style="color:#86efac;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;margin-bottom:4px">Manajemen Data Warga · DataHub Terpadu</div>
                    <h1 style="color:#fff;font-size:1.35rem;font-weight:800;line-height:1.25">Dashboard Ringkasan &amp; Akses Cepat</h1>
                    <p style="color:rgba(255,255,255,.68);font-size:.82rem;margin-top:4px">Pusat kendali data kependudukan, statistik demografi, kelompok usia, dan profesi warga terdaftar.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route($wargaRoutePrefix . '.list') }}" class="btn btn-yellow">
                        <span>Data Penduduk ({{ number_format($overallStats['total_record']) }})</span>
                    </a>
                    @unless($isReadOnly)
                        <button type="button" onclick="openAndScrollToAddResident()" class="btn" style="background:rgba(255,255,255,.14);color:#fff;border-color:rgba(255,255,255,.22)">
                            <span>+ Tambah Warga</span>
                        </button>
                        <a href="{{ route($wargaRoutePrefix . '.upload') }}" class="btn" style="background:rgba(255,255,255,.14);color:#fff;border-color:rgba(255,255,255,.22)">
                            <span>Unggah Excel</span>
                        </a>
                    @endunless
                    <a href="{{ route($wargaRoutePrefix . '.export') }}" download onclick="if(window.AppUtils) AppUtils.hideLoading();" class="btn" style="background:rgba(255,255,255,.14);color:#fff;border-color:rgba(255,255,255,.22)">
                        <span>Unduh Excel</span>
                    </a>
                    <a href="{{ route($wargaRoutePrefix . '.list', ['filter_duplicate' => 1]) }}" class="btn btn-danger">
                        <span>Cek Duplikat</span>
                    </a>
                </div>
            </div>

            <div class="p-6 space-y-5">
                {{-- 4 KARTU STATISTIK UTAMA (Selaras dengan Dashboard Admin) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="stat-card" style="border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,.05)">
                        <div>
                            <span class="stat-title">Total Penduduk</span>
                            <p class="stat-value">{{ number_format($overallStats['total_record']) }}</p>
                            <span class="text-[11px] font-semibold mt-1 block" style="color:#16a34a">Jiwa Terdaftar</span>
                        </div>
                        <div class="stat-icon stat-icon-emerald">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        </div>
                    </div>

                    <div class="stat-card" style="border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,.05)">
                        <div>
                            <span class="stat-title">Kepala Keluarga</span>
                            <p class="stat-value">{{ number_format($overallStats['total_kk']) }}</p>
                            <span class="text-[11px] font-semibold mt-1 block" style="color:#d97706">No. KK Unik</span>
                        </div>
                        <div class="stat-icon stat-icon-amber">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                        </div>
                    </div>

                    <div class="stat-card" style="border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,.05)">
                        <div>
                            <span class="stat-title">Laki-Laki</span>
                            <p class="stat-value">{{ number_format($overallStats['total_laki']) }}</p>
                            @php $pctLaki = $overallStats['total_record'] > 0 ? round(($overallStats['total_laki'] / $overallStats['total_record']) * 100, 1) : 0; @endphp
                            <span class="text-[11px] font-semibold mt-1 block" style="color:#2563eb">{{ $pctLaki }}% dari Total</span>
                        </div>
                        <div class="stat-icon stat-icon-blue">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        </div>
                    </div>

                    <div class="stat-card" style="border:1px solid #f1f5f9;box-shadow:0 1px 4px rgba(0,0,0,.05)">
                        <div>
                            <span class="stat-title">Perempuan</span>
                            <p class="stat-value">{{ number_format($overallStats['total_perempuan']) }}</p>
                            @php $pctPerem = $overallStats['total_record'] > 0 ? round(($overallStats['total_perempuan'] / $overallStats['total_record']) * 100, 1) : 0; @endphp
                            <span class="text-[11px] font-semibold mt-1 block" style="color:#7c3aed">{{ $pctPerem }}% dari Total</span>
                        </div>
                        <div class="stat-icon stat-icon-purple">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        </div>
                    </div>
                </div>

                {{-- QUICK NIK / NAMA SEARCH BOX --}}
                <div class="pt-1">
                    <form method="GET" action="{{ route($wargaRoutePrefix . '.dashboard') }}" class="flex flex-col sm:flex-row items-center gap-2.5">
                        <div class="relative w-full">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none" style="color:#166534">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                            <input type="text" name="search_nik" value="{{ $searchedNikQuery }}" placeholder="Pencarian Cepat: Masukkan NIK (16 digit), No. KK, atau Nama Warga..." class="f-input pl-10 pr-4 py-2.5 text-xs font-semibold">
                        </div>
                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            <button type="submit" class="btn btn-primary text-xs font-bold px-5 py-2.5 shrink-0 w-full sm:w-auto">
                                <span>Cari Data</span>
                            </button>
                            @if ($searchedNikQuery !== '')
                                <a href="{{ route($wargaRoutePrefix . '.dashboard') }}" class="btn btn-outline text-xs font-bold py-2.5 px-3 shrink-0">Reset</a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- SEARCH RESULT POPUP CARD --}}
        @if ($searchedNikQuery !== '')
            <div class="g-card fade-in">
                <div class="g-card-header">
                    <div>
                        <h3>Hasil Pencarian: "{{ $searchedNikQuery }}"</h3>
                        <p>Ditemukan {{ number_format($searchedTotalCount) }} data warga yang cocok</p>
                    </div>
                    <a href="{{ route($wargaRoutePrefix . '.list', ['q' => $searchedNikQuery]) }}" class="btn btn-yellow btn-sm">
                        Buka di Data Penduduk ({{ number_format($searchedTotalCount) }}) &rarr;
                    </a>
                </div>

                <div class="p-5">
                    @if (!empty($searchResultsList))
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach ($searchResultsList as $resItem)
                                <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <h4 class="text-xs font-extrabold text-slate-900">{{ $resItem['nama'] }}</h4>
                                            <span class="text-[11px] text-slate-500">{{ $resItem['status_dalam_keluarga'] ?: '-' }}</span>
                                        </div>
                                        <span class="badge {{ ($resItem['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'badge-info' : 'badge-purple' }}">
                                            {{ $resItem['jenis_kelamin'] ?: '-' }}
                                        </span>
                                    </div>
                                    <div class="text-[11px] space-y-1 pt-1.5 border-t border-slate-200 text-slate-600">
                                        <p><strong>NIK:</strong> <code class="text-slate-900 font-bold">{{ $resItem['no_nik'] ?: '-' }}</code></p>
                                        <p><strong>KK:</strong> <code class="text-slate-700">{{ $resItem['no_kk'] ?: '-' }}</code></p>
                                        <p><strong>Dusun:</strong> <span class="font-semibold" style="color:#166534">Dusun {{ $resItem['dusun'] ?: '-' }}</span></p>
                                        <p><strong>Pekerjaan:</strong> {{ $resItem['pekerjaan'] ?: '-' }}</p>
                                    </div>
                                    @unless($isReadOnly)
                                        <div class="pt-2 flex justify-end">
                                            <a href="{{ route($wargaRoutePrefix . '.list', ['action' => 'edit', 'id' => $resItem['id']]) }}" class="btn btn-outline btn-sm">Edit / Detail</a>
                                        </div>
                                    @endunless
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="alert-warning" style="margin-bottom:0">
                            Tidak ada data warga yang cocok dengan kata kunci tersebut.
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- SECTION 2: STATISTIK TOTAL BERDASARKAN PEKERJAAN --}}
        <div class="g-card fade-in">
            <div class="g-card-header">
                <div>
                    <h3>Statistik Total Berdasarkan Pekerjaan</h3>
                    <p>Rincian jumlah warga berdasarkan profesi / mata pencaharian terdaftar di database</p>
                </div>
                <span class="badge-yellow">{{ count($pekerjaanStats) }} Kategori Pekerjaan</span>
            </div>

            <div class="p-5">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5">
                    @php $totalAllPekerjaan = $overallStats['total_record'] > 0 ? $overallStats['total_record'] : 1; @endphp
                    @foreach ($pekerjaanStats as $job)
                        @php
                            $jobTotal = (int) $job['total'];
                            $jobPct = round(($jobTotal / $totalAllPekerjaan) * 100, 1);
                            $jobName = $job['nama_pekerjaan'];
                        @endphp
                        <div class="p-3.5 rounded-xl space-y-2 transition-all" style="background:#f8fafc;border:1px solid #e2e8f0">
                            <div class="flex items-center justify-between text-xs font-bold gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2 h-2 rounded-full shrink-0" style="background-color:#16a34a"></span>
                                    <span class="font-extrabold uppercase truncate" style="color:#0f172a" title="{{ $jobName }}">{{ $jobName }}</span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="font-extrabold" style="color:#0f4c2a">{{ number_format($jobTotal) }} <span class="text-[11px] font-semibold text-slate-500">Jiwa</span> ({{ $jobPct }}%)</span>
                                    <a href="{{ route($wargaRoutePrefix . '.list', ['filter_pekerjaan' => $jobName]) }}" class="btn btn-primary btn-sm" style="padding:3px 9px;font-size:.68rem" title="Lihat daftar warga profesi ini">
                                        <span>Lihat</span>
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                    </a>
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-[11px]">
                                <div class="flex items-center gap-2 font-bold">
                                    <span style="color:#2563eb">♂ {{ number_format($job['total_laki']) }} L</span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span style="color:#7c3aed">♀ {{ number_format($job['total_perempuan']) }} P</span>
                                </div>
                                <span class="text-[10px] font-semibold text-slate-400">Proporsi Penduduk</span>
                            </div>
                            <div class="w-full h-2 rounded-full overflow-hidden" style="background:#e2e8f0">
                                <div class="h-full rounded-full transition-all duration-500" style="width:{{ min(100, max(2, $jobPct)) }}%;background-color:#166534"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- SECTION 3: KELOMPOK USIA & TINGKAT PENDIDIKAN / PERKAWINAN --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="g-card fade-in">
                <div class="g-card-header">
                    <div>
                        <h3>Distribusi Kelompok Usia / Umur</h3>
                        <p>Berdasarkan tanggal lahir &amp; umur terdaftar</p>
                    </div>
                </div>
                <div class="p-5 space-y-3">
                    @php
                        $ageGroups = [
                            ['label' => 'Balita (0 - 5 Tahun)', 'count' => $ageGroupStats['balita'], 'bar_color' => '#eab308', 'dot_color' => '#eab308'],
                            ['label' => 'Anak-Anak (6 - 12 Tahun)', 'count' => $ageGroupStats['anak'], 'bar_color' => '#22c55e', 'dot_color' => '#22c55e'],
                            ['label' => 'Remaja (13 - 17 Tahun)', 'count' => $ageGroupStats['remaja'], 'bar_color' => '#2563eb', 'dot_color' => '#2563eb'],
                            ['label' => 'Dewasa / Usia Produktif (18 - 59 Tahun)', 'count' => $ageGroupStats['dewasa'], 'bar_color' => '#166534', 'dot_color' => '#166534'],
                            ['label' => 'Lansia (60+ Tahun)', 'count' => $ageGroupStats['lansia'], 'bar_color' => '#7c3aed', 'dot_color' => '#7c3aed'],
                        ];
                    @endphp
                    @foreach ($ageGroups as $grp)
                        @php $grpPct = $overallStats['total_record'] > 0 ? round(($grp['count'] / $overallStats['total_record']) * 100, 1) : 0; @endphp
                        <div class="p-3.5 rounded-xl space-y-1.5" style="background:#f8fafc;border:1px solid #e2e8f0">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color:{{ $grp['dot_color'] }}"></span>
                                    <span class="font-bold text-slate-800">{{ $grp['label'] }}</span>
                                </div>
                                <span class="font-extrabold" style="color:#0f4c2a">{{ number_format($grp['count']) }} <span class="text-[11px] font-semibold text-slate-500">Jiwa</span> ({{ $grpPct }}%)</span>
                            </div>
                            <div class="w-full h-2 rounded-full overflow-hidden" style="background:#e2e8f0">
                                <div class="h-full rounded-full transition-all duration-500" style="width:{{ $grpPct }}%;background-color:{{ $grp['bar_color'] }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="g-card fade-in flex flex-col">
                <div class="g-card-header">
                    <div>
                        <h3>Tingkat Pendidikan Warga</h3>
                        <p>Jenjang pendidikan terakhir yang ditempuh</p>
                    </div>
                </div>
                <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                    <div class="divide-y divide-slate-100 text-xs">
                        @foreach (array_slice($pendidikanStats, 0, 6) as $edu)
                            @php $eduPct = $overallStats['total_record'] > 0 ? round(($edu['total'] / $overallStats['total_record']) * 100, 1) : 0; @endphp
                            <div class="py-2.5 flex items-center justify-between">
                                <span class="font-bold text-slate-800 uppercase">{{ $edu['nama_pendidikan'] }}</span>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-slate-900">{{ number_format($edu['total']) }}</span>
                                    <span class="text-[11px] font-semibold text-slate-400">({{ $eduPct }}%)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-3 border-t border-slate-100">
                        <span class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Status Perkawinan:</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($perkawinanStats as $kawin)
                                <span class="badge-green" style="padding:5px 11px;font-size:.73rem">
                                    <span>{{ $kawin['status_kawin'] }}:</span>
                                    <strong>{{ number_format($kawin['total']) }}</strong>
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 4: BREAKDOWN PER WILAYAH / DUSUN --}}
        @if (!empty($dusunStats))
            <div class="g-card fade-in">
                <div class="g-card-header">
                    <div>
                        <h3>Rekapitulasi Total Berdasarkan Wilayah Dusun</h3>
                        <p>Rincian sebaran penduduk laki-laki &amp; perempuan per dusun</p>
                    </div>
                    <span class="badge-yellow">{{ count($dusunStats) }} Wilayah</span>
                </div>

                <div class="p-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        @foreach ($dusunStats as $dusun)
                            <div class="p-4 rounded-xl transition-all space-y-2.5" style="background:#f8fafc;border:1px solid #e2e8f0">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-extrabold flex items-center gap-1.5 truncate max-w-[180px]" style="color:#0f4c2a" title="{{ $dusun['dusun_name'] }}">
                                        <svg class="w-3.5 h-3.5 shrink-0" style="color:#16a34a" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
                                        {{ $dusun['dusun_name'] }}
                                    </span>
                                    <a href="{{ route($wargaRoutePrefix . '.list', ['filter_dusun' => $dusun['dusun_name']]) }}" class="btn btn-primary btn-sm" style="padding:4px 10px;font-size:.68rem">
                                        <span>Lihat Warga</span>
                                        <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                    </a>
                                </div>
                                <div class="flex items-center justify-between text-xs pt-2 border-t border-slate-200">
                                    <span class="font-extrabold text-slate-900 text-sm">{{ number_format($dusun['total_warga']) }} Jiwa</span>
                                    <div class="flex items-center gap-1.5 text-[11px]">
                                        <span class="badge badge-info">{{ number_format($dusun['total_laki']) }} L</span>
                                        <span class="badge badge-purple">{{ number_format($dusun['total_perempuan']) }} P</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- SECTION 5: DATASET EXCEL FILE MANAGEMENT --}}
        <div class="stats-grid">
            <div class="stat-card">
                <div>
                    <p class="stat-title">Total Dataset Excel</p>
                    <p class="stat-value">{{ $totalDatasets }}</p>
                </div>
                <div class="stat-icon stat-icon-emerald shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </div>
            </div>

            <div class="stat-card">
                <div>
                    <p class="stat-title">Ukuran Penyimpanan</p>
                    <p class="stat-value">{{ $formattedTotalSize }}</p>
                </div>
                <div class="stat-icon stat-icon-amber shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 01-2-2V5a2 2 0 012-2h14a2 2 0 012 2v1a2 2 0 01-2 2M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                </div>
            </div>

            <div class="stat-card">
                <div>
                    <p class="stat-title">Pembaruan Terakhir</p>
                    <p class="text-sm font-bold text-slate-900 mt-2">{{ \App\Helpers\DataWargaFormat::displayDateTime($latestUploadTime) }}</p>
                </div>
                <div class="stat-icon stat-icon-blue shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
        </div>

        <div class="table-container fade-in">
            <div class="table-header flex items-center justify-between">
                <div>
                    <h2 class="table-title">Daftar File Dataset Excel</h2>
                    <p class="table-description">Dataset Excel terunggah dan status sinkronisasi kolom ke database</p>
                </div>
                @unless($isReadOnly)
                    <a href="{{ route($wargaRoutePrefix . '.upload') }}" class="btn btn-yellow">+ Unggah File Baru</a>
                @endunless
            </div>

            <div class="table-responsive">
                <table class="excel-table">
                    <thead>
                        <tr>
                            <th class="w-12 text-center sticky-col">#</th>
                            <th>Nama File Dataset</th>
                            <th>Ukuran File</th>
                            <th>Waktu Terakhir Diunggah</th>
                            <th>Status Pemetaan</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($datasets as $idx => $file)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="text-center font-mono text-xs text-slate-400 font-bold sticky-col">{{ $idx + 1 }}</td>
                                <td class="font-semibold text-xs text-slate-900">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 shrink-0" style="color:#16a34a" fill="currentColor" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zM6 20V4h7v5h5v11H6z"/></svg>
                                        <span class="truncate max-w-xs font-mono font-bold" title="{{ $file['filename'] }}">{{ $file['filename'] }}</span>
                                    </div>
                                </td>
                                <td class="font-mono text-xs text-slate-600">{{ \App\Helpers\DataWargaFormat::fileSize((int) ($file['size'] * 1024)) }}</td>
                                <td class="text-xs text-slate-600">{{ \App\Helpers\DataWargaFormat::displayDateTime($file['mtime']) }}</td>
                                <td>
                                    @if (!empty($file['config_custom']))
                                        <span class="badge-green">Kustom Tersimpan</span>
                                    @else
                                        <span class="badge-gray">Otomatis</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if($isReadOnly)
                                        <span class="text-xs text-slate-400">Dikelola Staf Desa</span>
                                    @else
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route($wargaRoutePrefix . '.dataset', ['id' => $file['filename']]) }}" class="btn btn-outline btn-sm" style="color:#166534;border-color:#bbf7d0">Detail &amp; Sinkron</a>
                                            <form method="POST" action="{{ route($wargaRoutePrefix . '.dashboard.action') }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus dataset ini?');" class="inline">
                                                @csrf
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="filename" value="{{ $file['filename'] }}">
                                                <button type="submit" class="btn btn-danger btn-sm">✕</button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-slate-400">
                                    <div class="max-w-xs mx-auto space-y-2">
                                        <p class="font-bold text-slate-600 text-sm">Belum Ada File Dataset</p>
                                        <p class="text-xs text-slate-400">Unggah file Excel untuk mulai mengelola dan memetakan data kependudukan.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @unless($isReadOnly)
        {{-- COLLAPSIBLE ADD RESIDENT ANTI-DUPLICATE FORM --}}
        <div id="modal-add-resident" class="hidden g-card fade-in" style="box-shadow:0 10px 25px rgba(0,0,0,.08)">
            <div class="g-card-header">
                <div>
                    <h3>Form Tambah Warga Baru (Anti-Duplikat)</h3>
                    <p>Sistem memeriksa NIK ganda, relasi No. KK, dan kesamaan nama secara real-time</p>
                </div>
                <button type="button" onclick="document.getElementById('modal-add-resident').classList.add('hidden')" class="btn btn-sm" style="background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.25)">✕ Tutup</button>
            </div>

            <form method="POST" action="{{ route($wargaRoutePrefix . '.dashboard.action') }}" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="action" value="add_resident">
                <input type="hidden" name="jumlah_jiwa" value="1">

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                    <div class="form-group">
                        <label class="form-label text-xs font-bold">No. Urut (Otomatis)</label>
                        <input type="number" name="no_urut" value="{{ $nextNoUrut }}" class="form-control text-xs font-bold" readonly>
                    </div>
                    <div class="form-group">
                        <label class="form-label text-xs font-bold" style="color:#dc2626">No NIK (16 Digit - Wajib Unik)</label>
                        <input type="text" name="no_nik" placeholder="Contoh: 520101..." class="form-control text-xs font-mono font-bold" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label text-xs font-bold">No. KK (16 Digit)</label>
                        <input type="text" name="no_kk" placeholder="Contoh: 520101..." class="form-control text-xs font-mono font-bold">
                    </div>
                    <div class="form-group">
                        <label class="form-label text-xs font-bold">Nama Lengkap</label>
                        <input type="text" name="nama" placeholder="Nama Lengkap Warga" class="form-control text-xs font-bold" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label text-xs font-bold">Tanggal Lahir</label>
                        <input type="date" name="tgl_lahir" class="form-control text-xs font-semibold">
                    </div>
                    <div class="form-group">
                        <label class="form-label text-xs font-bold">Umur (Tahun)</label>
                        <input type="number" name="umur" placeholder="Contoh: 35" class="form-control text-xs font-semibold">
                    </div>
                    <div class="form-group">
                        <label class="form-label text-xs font-bold">Status Hubungan Keluarga</label>
                        <select name="status_dalam_keluarga" class="form-select text-xs font-bold">
                            <option value="KEPALA KELUARGA">KEPALA KELUARGA</option>
                            <option value="ISTRI">ISTRI</option>
                            <option value="ANAK">ANAK</option>
                            <option value="FAMILI LAIN">FAMILI LAIN</option>
                            <option value="CUCU">CUCU</option>
                            <option value="ORANGTUA">ORANGTUA</option>
                            <option value="LAINNYA">LAINNYA</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label text-xs font-bold">Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="form-select text-xs font-bold">
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label text-xs font-bold">Pekerjaan</label>
                        <input type="text" name="pekerjaan" placeholder="Contoh: PETANI / WIRASWASTA" class="form-control text-xs">
                    </div>
                    <div class="form-group">
                        <label class="form-label text-xs font-bold">Dusun</label>
                        <input type="text" name="dusun" placeholder="Nama Dusun" class="form-control text-xs">
                    </div>
                    <div class="form-group">
                        <label class="form-label text-xs font-bold">Desa</label>
                        <input type="text" name="desa" value="GEGERUNG" class="form-control text-xs font-semibold">
                    </div>
                    <div class="form-group">
                        <label class="form-label text-xs font-bold">Kecamatan</label>
                        <input type="text" name="kecamatan" value="LINGSAR" class="form-control text-xs font-semibold">
                    </div>
                </div>

                <div class="flex items-center gap-3 pt-3 border-t border-slate-100">
                    <button type="submit" class="btn btn-primary text-xs font-bold py-2.5 px-4">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        <span>Simpan Data Warga Baru</span>
                    </button>
                    <button type="button" onclick="document.getElementById('modal-add-resident').classList.add('hidden')" class="btn btn-outline text-xs py-2.5 px-4">Batal</button>
                </div>
            </form>
        </div>
        @endunless
    </div>

    <script>
        function openAndScrollToAddResident() {
            const modal = document.getElementById('modal-add-resident');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.scrollIntoView({ behavior: 'smooth', block: 'start' });
            setTimeout(function() {
                const nikInput = modal.querySelector('input[name="no_nik"]');
                if (nikInput) nikInput.focus();
            }, 450);
        }
    </script>
</x-app-layout>
