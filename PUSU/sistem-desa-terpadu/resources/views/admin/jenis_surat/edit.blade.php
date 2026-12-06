@php
    $routePrefix = $routePrefix ?? 'staf.jenis_surat';
@endphp

<x-app-layout>
    <x-slot name="header">Edit Jenis Surat</x-slot>

    <div class="g-card" style="max-width:640px;box-shadow:0 1px 4px rgba(0,0,0,.07)">
        <div class="g-card-header">
            <div>
                <h3>Edit Jenis Surat</h3>
                <p>Perbarui data jenis surat</p>
            </div>
            <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline btn-sm">← Kembali</a>
        </div>

        <form action="{{ route($routePrefix . '.update', $jenisSurat->id_jenis_surat) }}" method="POST" style="padding:24px;display:flex;flex-direction:column;gap:16px">
            @csrf @method('PATCH')
            @if($errors->any())
                <div class="alert-error">
                    <ul style="list-style:disc;list-style-position:inside">
                        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <div>
                <label class="f-label">Kode Surat <span style="color:#dc2626">*</span></label>
                <input type="text" name="kode_surat" class="f-input" value="{{ old('kode_surat', $jenisSurat->kode_surat) }}" maxlength="20" readonly>
            </div>

            <div>
                <label class="f-label">Nama Jenis Surat <span style="color:#dc2626">*</span></label>
                <input type="text" name="nama_surat" class="f-input" value="{{ old('nama_surat', $jenisSurat->nama_surat) }}" maxlength="150" required>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:8px">
                <a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">Perbarui Jenis Surat</button>
            </div>
        </form>
    </div>
</x-app-layout>
