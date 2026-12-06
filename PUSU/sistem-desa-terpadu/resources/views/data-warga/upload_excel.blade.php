<x-app-layout>
    @php
        $wargaRoutePrefix = $wargaRoutePrefix ?? 'staf.warga';
    @endphp
    <x-slot name="header">Upload Dataset Excel</x-slot>
    @include('data-warga.partials.assets')

    <div class="max-w-4xl mx-auto space-y-6">
        <div class="g-card">
            <div class="g-card-header">
                <div>
                    <h3>Upload &amp; Kelola Dataset Excel</h3>
                    <p>Unggah dan kelola dataset file Excel (.xlsx / .xls) di server</p>
                </div>
                <a href="{{ route($wargaRoutePrefix . '.dashboard') }}" class="btn btn-outline btn-sm">← Kembali ke Beranda</a>
            </div>

            <form action="{{ route($wargaRoutePrefix . '.upload.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-5" id="upload-form">
                @csrf
                <div id="drop-zone" class="dropzone-area">
                    <input type="file" name="excel_files[]" id="file-input" accept=".xlsx, .xls" multiple class="dropzone-input">
                    <div class="space-y-3 pointer-events-none">
                        <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 0115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-slate-700">Tarik &amp; Lepas file dataset Excel di sini</p>
                            <p class="text-xs text-slate-400 mt-0.5">Atau klik untuk memilih <span class="text-emerald-600 font-medium">(Bisa pilih banyak file)</span></p>
                        </div>
                        <p class="text-[11px] text-slate-400">Format yang didukung: <strong>.XLSX</strong>, <strong>.XLS</strong> (Max 50MB per file)</p>
                    </div>
                </div>

                <div id="file-preview-list" class="hidden space-y-2">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold text-slate-700">File Terpilih (<span id="selected-count">0</span>):</p>
                        <button type="button" id="clear-all-btn" class="text-[11px] text-rose-600 hover:underline font-medium">Hapus Semua</button>
                    </div>
                    <div id="preview-items" class="max-h-52 overflow-y-auto space-y-1.5 pr-1"></div>
                </div>

                <div class="flex items-center justify-end pt-2">
                    <button type="submit" id="submit-btn" class="btn btn-primary w-full sm:w-auto">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        Unggah Semua Dataset
                    </button>
                </div>
            </form>
        </div>

        @if (session()->has('dw_upload_status'))
            @php
                $upStatus = session('dw_upload_status');
                $upMessage = session('dw_upload_message');
                $upResults = session('dw_upload_results', []);
            @endphp
            <div class="alert {{ $upStatus ? 'alert-success' : 'alert-danger' }} flex-col items-start">
                <p class="text-xs font-semibold">{!! $upMessage !!}</p>
                @if (!empty($upResults))
                    <ul class="mt-2 w-full space-y-1 text-xs border-t border-slate-200/60 pt-2">
                        @foreach ($upResults as $res)
                            <li class="flex items-center justify-between">
                                <span>{{ $res['name'] }}</span>
                                @if ($res['status'])
                                    <span class="text-emerald-700 font-semibold">✓ Terbaca {{ $res['rows'] }} baris</span>
                                @else
                                    <span class="text-rose-600 font-semibold">✕ {{ $res['msg'] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        <div class="g-card">
            <div class="g-card-header">
                <div>
                    <h3>Daftar Dataset Tersimpan ({{ count($existingFiles) }} File)</h3>
                    <p>Pilih dataset untuk meninjau dan menyinkronkan ke database penduduk</p>
                </div>
            </div>
            <div class="p-5 space-y-3">

            @if (empty($existingFiles))
                <p class="text-xs text-slate-400 text-center py-4">Belum ada file dataset yang tersimpan di server.</p>
            @else
                <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                    @foreach ($existingFiles as $item)
                        <div class="py-3 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2.5">
                                <div class="p-2 bg-emerald-100 text-emerald-700 rounded-lg">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-slate-800 break-all">{{ $item['filename'] }}</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">{{ $item['size'] }} KB • Diunggah: {{ \App\Helpers\DataWargaFormat::displayDateTime($item['mtime']) }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <a href="{{ route($wargaRoutePrefix . '.dataset', ['id' => $item['filename']]) }}" class="btn btn-primary text-xs py-1 px-3 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    Detail &amp; Sync
                                </a>
                                <form action="{{ route($wargaRoutePrefix . '.upload.store') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus dataset {{ $item['filename'] }} dari server?');">
                                    @csrf
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="filename" value="{{ $item['filename'] }}">
                                    <button type="submit" class="btn btn-danger text-xs py-1 px-2.5">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
            </div>
        </div>
    </div>
</x-app-layout>
