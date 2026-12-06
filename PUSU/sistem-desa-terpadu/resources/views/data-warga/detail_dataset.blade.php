<x-app-layout>
    @php
        $wargaRoutePrefix = $wargaRoutePrefix ?? 'staf.warga';
    @endphp
    <x-slot name="header">Preview &amp; Sinkronisasi Dataset</x-slot>
    @include('data-warga.partials.assets')

    <div class="space-y-6">
        <div class="g-card">
            <div class="g-card-header">
                <div>
                    <h3>Dashboard Sinkronisasi Penduduk</h3>
                    <p>Analisis dan Sinkronisasi Data Excel (Massal &amp; Single Row)</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="badge bg-white/15 text-white border border-white/25">Mulai Baris Excel: Row {{ $dataStartRow }}</span>
                    <a href="{{ route($wargaRoutePrefix . '.dashboard') }}" class="btn btn-outline btn-sm">← Kembali</a>
                </div>
            </div>
        </div>

        {{-- OVERALL DB STATS CARDS --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="stat-card">
                <div class="stat-icon stat-icon-blue shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="stat-title truncate">Total di Database</p>
                    <p class="stat-value">{{ number_format($totalRecordDb) }} <span class="text-xs font-normal text-slate-500">Jiwa</span></p>
                    <p class="text-xs text-slate-500 truncate">{{ number_format($totalKkDb) }} No. Keluarga (KK)</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon stat-icon-emerald shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="stat-title truncate">Data File Excel</p>
                    <p class="stat-value">{{ number_format(count($jsonPayload)) }} <span class="text-xs font-normal text-slate-500">Baris Valid</span></p>
                    <p class="text-xs text-slate-500 font-medium truncate w-full" title="{{ $nama_file }}">📁 {{ $nama_file ?: '-' }}</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon stat-icon-amber shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="stat-title truncate">Rencana Sync</p>
                    @if ($analysisSummary)
                        <p class="text-sm font-bold text-emerald-700 truncate">{{ number_format($analysisSummary['akan_dibuat_baru']) }} Baru</p>
                        <p class="text-xs text-amber-700 font-medium truncate">{{ number_format($analysisSummary['akan_diperbarui']) }} Update</p>
                    @else
                        <p class="text-sm font-bold text-slate-500">-</p>
                        <p class="text-xs text-slate-400">Belum ada data</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- EXCEL COLUMN & ROW MAPPING CONFIGURATION --}}
        @php
            $excelHeaders = config('excel.excel_headers', []);
            $maxCols = max(50, count($detectedHeaders ?? []));
            $columnLetters = [];
            for ($i = 1; $i <= $maxCols; $i++) {
                $columnLetters[] = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            }
        @endphp
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 fade-in space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 cursor-pointer select-none" onclick="document.getElementById('mapping-config-form').classList.toggle('hidden'); document.getElementById('toggle-chevron').classList.toggle('rotate-180');">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-emerald-100 text-emerald-800 rounded-xl shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-extrabold text-slate-800 tracking-tight">Pengaturan Baris (Row) &amp; Pemetaan Kolom Excel</h3>
                            @if (!empty($isCustomMapping))
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">⚡ Kustom Aktif</span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">✨ Deteksi Otomatis</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 font-medium mt-0.5">
                            Mulai Baris Data: <span class="font-semibold text-emerald-800">Baris ke-{{ (int) $dataStartRow }}</span> | Ditemukan <span class="font-semibold text-slate-700">{{ count($detectedHeaders ?? []) }} kolom header</span> pada Excel
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold rounded-lg border border-emerald-200 transition-colors">
                        <span>Buka / Tutup Opsi Pemetaan</span>
                        <svg id="toggle-chevron" class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                </div>
            </div>

            <form id="mapping-config-form" method="POST" action="{{ route($wargaRoutePrefix . '.dataset.action', ['id' => $nama_file]) }}" class="hidden mt-4 pt-4 border-t border-slate-100 space-y-5">
                @csrf
                <input type="hidden" name="action" id="mapping-form-action" value="save_config">

                <div class="p-4 bg-emerald-50/90 border border-emerald-200 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <label class="form-label font-bold text-emerald-950 text-xs block">Mulai Baris Excel (data_start_row)</label>
                        <span class="text-[11px] text-emerald-700">Pilih nomor baris pertama tempat data penduduk dimulai</span>
                    </div>
                    <div class="w-full sm:w-64">
                        <select name="data_start_row" class="form-select font-bold text-xs bg-white text-emerald-900 border-emerald-300 shadow-xs">
                            @for ($r = 1; $r <= 25; $r++)
                                <option value="{{ $r }}" {{ (int) $dataStartRow === $r ? 'selected' : '' }}>
                                    Baris ke-{{ $r }} {{ $r === (int) ($autoDetected['data_start_row'] ?? 8) ? '(Deteksi / Default)' : '' }}
                                </option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                        <div>
                            <label class="form-label font-bold text-slate-800 text-xs block">Pemetaan Kolom Excel ke Field Database</label>
                            <span class="text-[11px] text-slate-500">Pilih kolom Excel yang bersesuaian dengan masing-masing field database:</span>
                        </div>
                        <span class="text-[11px] text-slate-400 font-medium italic">Total 24 Field Standar</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                        @foreach ($dbFieldOrder as $field)
                            @php
                                $currentColIdx = isset($columnIndex[$field]) ? (int) $columnIndex[$field] : -1;
                                $headerLabel = $excelHeaders[$field] ?? strtoupper($field);
                            @endphp
                            <div class="p-3 bg-slate-50/90 border border-slate-200 rounded-xl space-y-2 hover:bg-slate-100/90 transition-all shadow-2xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-mono font-bold text-slate-900 truncate" title="{{ $field }}">{{ $field }}</span>
                                    <span class="text-[10px] text-slate-500 font-semibold uppercase truncate max-w-[110px]" title="{{ $headerLabel }}">{{ $headerLabel }}</span>
                                </div>

                                <select name="col_{{ $field }}" class="mapping-select form-select text-xs font-semibold bg-white border-slate-300 text-slate-800 focus:border-emerald-500 focus:ring-emerald-500 rounded-lg" data-field="{{ $field }}">
                                    <option value="-1" {{ $currentColIdx === -1 ? 'selected' : '' }} class="text-slate-400 italic">- Non-Aktif (Abaikan Field Ini) -</option>
                                    @for ($c = 0; $c < count($columnLetters); $c++)
                                        @php
                                            $colLetter = $columnLetters[$c];
                                            $excelHeader = $detectedHeaders[$c] ?? '';
                                            $displayText = "KOLOM {$colLetter} ({$c})" . ($excelHeader !== '' ? ' — ' . $excelHeader : '');
                                        @endphp
                                        <option value="{{ $c }}" {{ $currentColIdx === $c ? 'selected' : '' }}>{{ $displayText }}</option>
                                    @endfor
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-3 border-t border-slate-100">
                    <button type="submit" onclick="document.getElementById('mapping-form-action').value='save_config';" class="btn btn-primary text-xs font-bold shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        Simpan &amp; Terapkan Pemetaan Baru
                    </button>
                    <button type="submit" onclick="document.getElementById('mapping-form-action').value='reset_config';" class="btn btn-secondary text-xs font-semibold">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        Reset ke Deteksi Otomatis
                    </button>
                </div>
            </form>
        </div>

        @if (session()->has('dw_dataset_status'))
            <div class="alert {{ session('dw_dataset_status') ? 'alert-success' : 'alert-danger' }} fade-in">
                <p class="text-sm font-medium">{!! session('dw_dataset_message') !!}</p>
            </div>
        @endif

        @if (!empty($jsonPayload))
            <div class="table-container">
                <div class="p-5 border-b border-slate-200 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Preview Data Excel Dataset</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Ditemukan <strong>{{ number_format($totalItems) }}</strong> baris valid dari <code>{{ $nama_file }}</code></p>
                        </div>

                        <form method="POST" action="{{ route($wargaRoutePrefix . '.dataset.action', array_filter(['id' => $nama_file, 'preview_limit' => $previewLimit, 'preview_page' => $previewPage])) }}">
                            @csrf
                            <input type="hidden" name="action" value="upload_excel_json">
                            <button type="submit" onclick="return confirm('Apakah Anda yakin ingin mensinkronkan SELURUH {{ number_format($totalItems) }} data ini ke Database secara massal?')" class="btn btn-primary text-xs font-bold">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                Sinkronkan Semua ({{ number_format($totalItems) }} Baris)
                            </button>
                        </form>
                    </div>
                </div>

                <div class="table-responsive" style="content-visibility: auto;">
                    <table class="excel-table">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 text-center sticky-col">Aksi Single</th>
                                <th class="px-4 py-3">Status DB</th>
                                @foreach ($dbFieldOrder as $field)
                                    <th class="px-4 py-3">{{ strtoupper(str_replace('_', ' ', $field)) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($displayPayload as $record)
                                @php
                                    $status = $record['_status'] ?? [
                                        'label' => 'Belum Ada',
                                        'color' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                        'details' => [],
                                    ];
                                @endphp
                                <tr class="preview-row" data-status="{{ $status['label'] }}" data-gender="{{ $record['jenis_kelamin'] ?? '' }}">
                                    <td class="px-3 py-3 text-center align-top sticky-col">
                                        <form method="POST" action="{{ route($wargaRoutePrefix . '.dataset.action', array_filter(['id' => $nama_file, 'preview_limit' => $previewLimit, 'preview_page' => $previewPage])) }}" class="inline-block">
                                            @csrf
                                            <input type="hidden" name="action" value="upload_single_row">
                                            <input type="hidden" name="single_row_json" value="{{ json_encode($record, JSON_UNESCAPED_UNICODE) }}">
                                            <button type="submit" onclick="return confirm('Sinkronkan baris data atas nama: {{ $record['nama'] ?? '' }}?')" title="Sinkronkan baris ini saja" class="btn btn-secondary text-[11px] py-1 px-2.5">
                                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                                Sync
                                            </button>
                                        </form>
                                    </td>

                                    <td class="px-4 py-3 align-top">
                                        <span class="badge {{ $status['color'] }}">{{ $status['label'] }}</span>
                                        @if (!empty($status['details']))
                                            <ul class="mt-1 text-[11px] text-slate-500 font-normal space-y-0.5">
                                                @foreach ($status['details'] as $detail)
                                                    <li>• {{ $detail }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </td>

                                    @foreach ($dbFieldOrder as $field)
                                        @php $val = $record[$field] ?? ''; @endphp
                                        <td class="px-4 py-3 font-medium align-top">
                                            @if ($field === 'jenis_kelamin' && !empty($val))
                                                <span class="badge {{ $val === 'Laki-laki' ? 'badge-info' : 'badge-purple' }}">{{ $val }}</span>
                                            @elseif ($val !== null && $val !== '')
                                                {{ $val }}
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

                <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                    <div class="text-slate-600 font-medium">
                        Menampilkan <strong>{{ number_format($previewOffset + 1) }}</strong> - <strong>{{ number_format(min($previewOffset + count($displayPayload), $totalItems)) }}</strong> dari <strong>{{ number_format($totalItems) }}</strong> baris valid
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <form method="GET" action="{{ route($wargaRoutePrefix . '.dataset') }}" class="flex items-center gap-1.5">
                            <input type="hidden" name="id" value="{{ $nama_file }}">
                            <input type="hidden" name="preview_page" value="1">
                            <span class="text-slate-500 font-medium">Tampilkan:</span>
                            <select name="preview_limit" onchange="this.form.submit()" class="form-select text-xs py-1 px-2 font-bold bg-white text-slate-800 border-slate-300 rounded-lg">
                                <option value="25" {{ $previewLimit === 25 ? 'selected' : '' }}>25 Baris</option>
                                <option value="50" {{ $previewLimit === 50 ? 'selected' : '' }}>50 Baris (Default)</option>
                                <option value="100" {{ $previewLimit === 100 ? 'selected' : '' }}>100 Baris</option>
                                <option value="250" {{ $previewLimit === 250 ? 'selected' : '' }}>250 Baris</option>
                                <option value="-1" {{ $previewLimit === -1 ? 'selected' : '' }}>Semua Data ({{ number_format($totalItems) }})</option>
                            </select>
                        </form>

                        @if ($totalPages > 1)
                            <div class="flex items-center gap-1">
                                <a href="{{ route($wargaRoutePrefix . '.dataset', ['id' => $nama_file, 'preview_limit' => $previewLimit, 'preview_page' => 1]) }}" class="btn btn-secondary text-xs py-1 px-2 {{ $previewPage <= 1 ? 'opacity-40 pointer-events-none' : '' }}" title="Halaman Pertama">«</a>
                                <a href="{{ route($wargaRoutePrefix . '.dataset', ['id' => $nama_file, 'preview_limit' => $previewLimit, 'preview_page' => max(1, $previewPage - 1)]) }}" class="btn btn-secondary text-xs py-1 px-2 {{ $previewPage <= 1 ? 'opacity-40 pointer-events-none' : '' }}">‹ Prev</a>
                                <span class="px-2.5 py-1 bg-white border border-slate-200 rounded-lg font-bold text-slate-800 shadow-2xs">Hal {{ $previewPage }} / {{ $totalPages }}</span>
                                <a href="{{ route($wargaRoutePrefix . '.dataset', ['id' => $nama_file, 'preview_limit' => $previewLimit, 'preview_page' => min($totalPages, $previewPage + 1)]) }}" class="btn btn-secondary text-xs py-1 px-2 {{ $previewPage >= $totalPages ? 'opacity-40 pointer-events-none' : '' }}">Next ›</a>
                                <a href="{{ route($wargaRoutePrefix . '.dataset', ['id' => $nama_file, 'preview_limit' => $previewLimit, 'preview_page' => $totalPages]) }}" class="btn btn-secondary text-xs py-1 px-2 {{ $previewPage >= $totalPages ? 'opacity-40 pointer-events-none' : '' }}" title="Halaman Terakhir">»</a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <div class="bg-white rounded-xl p-12 text-center border border-slate-200 shadow-sm">
                <h3 class="text-slate-700 font-semibold mb-1">Tidak Ada Data JSON Ditampilkan</h3>
                <p class="text-sm text-slate-500">File <code>{{ $nama_file }}</code> tidak ditemukan atau kosong.</p>
            </div>
        @endif
    </div>
</x-app-layout>
