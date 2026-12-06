@php
    $routePrefix = $routePrefix ?? 'staf.jenis_surat';
    $isReadOnly = $isReadOnly ?? false;
@endphp

<x-app-layout>
    <x-slot name="header">Daftar Jenis Surat</x-slot>

    @if(session('success'))
        <div class="alert-success">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="g-card" style="box-shadow:0 1px 4px rgba(0,0,0,.07)">
        <div class="g-card-header">
            <div>
                <h3>Daftar Jenis Surat</h3>
                <p>{{ $isReadOnly ? 'Lihat daftar jenis surat yang dapat diterbitkan desa (dikelola Staf Desa)' : 'Kelola jenis-jenis surat yang dapat diterbitkan desa' }}</p>
            </div>
            @unless($isReadOnly)
                <a href="{{ route($routePrefix . '.create') }}" class="btn btn-yellow">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Jenis Surat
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
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari kode atau nama jenis surat..."
                           style="width:100%;padding:8px 12px 8px 34px;border:1px solid #e5e7eb;border-radius:8px;font-size:.82rem;outline:none;box-sizing:border-box">
                </div>
                <button type="submit" class="btn btn-primary">Cari</button>
                @if($search)
                    <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline">Reset</a>
                @endif
            </form>

            @if($search)
                <div style="margin-top:8px;font-size:.78rem;color:#6b7280">
                    Ditemukan <strong style="color:#166534">{{ $jenisSurats->total() }}</strong> hasil untuk kata kunci "<strong>{{ $search }}</strong>"
                </div>
            @endif
        </div>

        <div style="overflow-x:auto">
            <table class="g-table">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th style="width:140px">Kode Surat</th>
                        <th>Nama Surat</th>
                        @unless($isReadOnly)
                            <th style="text-align:center;width:160px">Aksi</th>
                        @endunless
                    </tr>
                </thead>
                <tbody>
                    @forelse($jenisSurats as $i => $j)
                        <tr>
                            <td style="color:#9ca3af;font-weight:600">{{ $jenisSurats->firstItem() + $i }}</td>
                            <td><span class="badge-green">{{ $j->kode_surat }}</span></td>
                            <td style="font-weight:500;color:#111827">{{ $j->nama_surat }}</td>
                            @unless($isReadOnly)
                                <td style="text-align:center">
                                    <div style="display:flex;align-items:center;justify-content:center;gap:8px">
                                        <a href="{{ route($routePrefix . '.edit', $j->id_jenis_surat) }}" class="btn btn-sm btn-primary">Edit</a>
                                        <form action="{{ route($routePrefix . '.destroy', $j->id_jenis_surat) }}" method="POST" onsubmit="return confirm('Hapus jenis surat ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            @endunless
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isReadOnly ? 3 : 4 }}" style="text-align:center;padding:60px 0;color:#9ca3af">
                                <p style="font-weight:600;color:#6b7280">Belum ada jenis surat</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($jenisSurats->hasPages())
            <div style="padding:14px 18px;border-top:1px solid #f3f4f6">{{ $jenisSurats->links() }}</div>
        @endif
    </div>
</x-app-layout>
