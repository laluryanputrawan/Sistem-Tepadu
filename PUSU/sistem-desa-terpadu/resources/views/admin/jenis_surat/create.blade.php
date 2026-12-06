@php
    $routePrefix = $routePrefix ?? 'staf.jenis_surat';
@endphp

<x-app-layout>
    <x-slot name="header">Tambah Jenis Surat</x-slot>

    <div class="g-card" style="max-width:640px;box-shadow:0 1px 4px rgba(0,0,0,.07)">
        <div class="g-card-header">
            <div>
                <h3>Tambah Jenis Surat Baru</h3>
                <p>Masukkan kode unik dan nama jenis surat</p>
            </div>
            <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline btn-sm">← Kembali</a>
        </div>

        <form action="{{ route($routePrefix . '.store') }}" method="POST" style="padding:24px;display:flex;flex-direction:column;gap:16px">
            @csrf
            @if($errors->any())
                <div class="alert-error">
                    <ul style="list-style:disc;list-style-position:inside">
                        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <div>
                <label class="f-label">Kode Surat <span style="color:#dc2626">*</span></label>
                <input type="text" name="kode_surat" class="f-input" value="{{ old('kode_surat') }}" placeholder="Contoh: SKD" maxlength="20" required>
            </div>

            <div>
                <label class="f-label">Nama Jenis Surat <span style="color:#dc2626">*</span></label>
                <input type="text" name="nama_surat" class="f-input" value="{{ old('nama_surat') }}" placeholder="Contoh: Surat Keterangan Domisili" maxlength="150" required>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:8px">
                <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Jenis Surat</button>
            </div>
        </form>
    </div>
</x-app-layout>
