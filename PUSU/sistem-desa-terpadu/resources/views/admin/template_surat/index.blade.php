@php
    $routePrefix = $routePrefix ?? 'admin.template_surat';
    $isReadOnly = $isReadOnly ?? false;
@endphp

<x-app-layout>
    <x-slot name="header">Template Surat</x-slot>

    @if(session('success'))
        <div class="alert-success">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="g-card" style="box-shadow:0 1px 4px rgba(0,0,0,.07)">
        <div class="g-card-header">
            <div>
                <h3>Daftar Template Surat</h3>
                <p>{{ $isReadOnly ? 'Lihat daftar dan pratinjau template isi surat desa' : 'Kelola template isi surat berdasarkan jenis surat' }}</p>
            </div>
            @unless($isReadOnly)
                <a href="{{ route($routePrefix . '.create') }}" class="btn btn-yellow">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Template
                </a>
            @endunless
        </div>

        <div style="padding:14px 18px;border-bottom:1px solid #f3f4f6">
            <form method="GET" action="{{ route($routePrefix . '.index') }}" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <div style="position:relative;flex:1;min-width:200px">
                    <span style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#9ca3af">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
                        </svg>
                    </span>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama template atau jenis surat..."
                           style="width:100%;padding:8px 12px 8px 34px;border:1px solid #e5e7eb;border-radius:8px;font-size:.82rem;outline:none;box-sizing:border-box">
                </div>

                <select name="status" style="padding:8px 12px;border:1px solid #e5e7eb;border-radius:8px;font-size:.82rem;outline:none;background:#fff;cursor:pointer;min-width:150px" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="Aktif" {{ $status == 'Aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="Tidak Aktif" {{ $status == 'Tidak Aktif' ? 'selected' : '' }}>Tidak Aktif</option>
                </select>

                <button type="submit" class="btn btn-primary">Cari</button>
                @if($search || $status)
                    <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>

            @if($search || $status)
                <div style="margin-top:8px;font-size:.78rem;color:#6b7280">
                    Ditemukan <strong style="color:#166534">{{ $templates->total() }}</strong> hasil
                    @if($search) untuk kata kunci "<strong>{{ $search }}</strong>" @endif
                    @if($status) dengan status "<strong>{{ $status }}</strong>" @endif
                </div>
            @endif
        </div>

        <div style="overflow-x:auto">
            <table class="g-table">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Nama Surat</th>
                        <th>Jenis Surat</th>
                        <th>Keterangan</th>
                        <th style="width:100px">Status</th>
                        <th style="width:100px">Diperbarui</th>
                        <th style="text-align:center;width:140px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($templates as $i => $t)
                        <tr>
                            <td style="color:#9ca3af;font-weight:600">{{ $templates->firstItem() + $i }}</td>
                            <td>
                                <p style="font-weight:600;color:#111827">{{ $t->nama_surat ?? '-' }}</p>
                                @if($t->judul_surat)<p style="font-size:.72rem;color:#9ca3af;margin-top:1px">{{ $t->judul_surat }}</p>@endif
                            </td>
                            <td style="font-size:.82rem;color:#4b5563">{{ $t->jenisSurat->nama_surat ?? '-' }}</td>
                            <td style="font-size:.78rem;color:#6b7280;max-width:200px">{{ Str::limit(strip_tags($t->keterangan ?? '-'), 70) }}</td>
                            <td>
                                @if($t->status === 'Aktif')
                                    <span class="badge-green"><span class="badge-dot" style="background:#16a34a"></span>Aktif</span>
                                @else
                                    <span class="badge-gray"><span class="badge-dot" style="background:#9ca3af"></span>Nonaktif</span>
                                @endif
                            </td>
                            <td style="font-size:.75rem;color:#6b7280">{{ $t->updated_at->format('d M Y') }}</td>
                            <td style="text-align:center">
                                @if($isReadOnly)
                                    <a href="{{ route($routePrefix . '.show', $t->id_template_surat) }}" class="btn btn-sm btn-primary">
                                        Lihat Detail
                                    </a>
                                @else
                                    <div style="display:flex;align-items:center;justify-content:center;gap:6px">
                                        <a href="{{ route($routePrefix . '.edit', $t->id_template_surat) }}" class="btn btn-sm btn-primary">Edit</a>
                                        <form action="{{ route($routePrefix . '.destroy', $t->id_template_surat) }}" method="POST" onsubmit="return confirm('Hapus template ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:60px 0">
                                <p style="font-weight:600;color:#6b7280">Belum ada template surat</p>
                                @unless($isReadOnly)
                                    <a href="{{ route($routePrefix . '.create') }}" style="font-size:.82rem;color:#15803d;font-weight:600;margin-top:6px;display:inline-block">+ Buat template pertama</a>
                                @endunless
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($templates->hasPages())
            <div style="padding:14px 18px;border-top:1px solid #f3f4f6;display:flex;align-items:center;justify-content:space-between">
                <span style="font-size:.76rem;color:#6b7280">Total: {{ $templates->total() }} template</span>
                {{ $templates->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
