<x-app-layout>
    <x-slot name="header">Detail Persetujuan Surat</x-slot>

    <div style="background:#0f4c2a;border-radius:16px;padding:24px 28px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
        <div>
            <h2 style="color:#fff;font-size:1.3rem;font-weight:800">Detail Permohonan Surat</h2>
            <p style="color:rgba(255,255,255,.7);font-size:.8rem;margin-top:2px">Tinjau data pemohon &amp; berkas persyaratan sebelum menandatangani surat.</p>
        </div>
        <a href="{{ route('kades.persetujuan.index') }}" class="btn btn-sm" style="background:rgba(255,255,255,.14);color:#fff;border-color:rgba(255,255,255,.22)">
            &larr; Kembali Ke Semua Data
        </a>
    </div>

    @if(session('error'))
        <div class="alert-error">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="alert-error">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 flex flex-col gap-5">
            {{-- Data Surat --}}
            <div class="g-card">
                <div class="g-card-header"><div><h3>Data Surat</h3></div></div>
                <div class="p-6">
                    <table class="g-table">
                        <tbody>
                            <tr>
                                <td style="font-weight:700;color:#6b7280;width:190px">Nama Surat</td>
                                <td style="font-weight:700;color:#15803d">{{ $pengajuan->jenisSurat->nama_surat ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td style="font-weight:700;color:#6b7280">Keperluan</td>
                                <td>{{ $pengajuan->keperluan }}</td>
                            </tr>
                            <tr>
                                <td style="font-weight:700;color:#6b7280">Tanggal Pengajuan</td>
                                <td>{{ \Carbon\Carbon::parse($pengajuan->tanggal_pengajuan)->translatedFormat('d F Y, H:i') }}</td>
                            </tr>
                            <tr>
                                <td style="font-weight:700;color:#6b7280">Status</td>
                                <td>
                                    @if($pengajuan->status == 'Menunggu Kades')
                                        <span class="badge-yellow">Menunggu TTD Anda</span>
                                    @elseif($pengajuan->status == 'Disetujui')
                                        <span class="badge-green">Disetujui</span>
                                    @else
                                        <span class="badge-red">Ditolak</span>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Berkas Persyaratan --}}
            @if($pengajuan->file_persyaratan)
                <div class="g-card">
                    <div class="g-card-header"><div><h3>Berkas Persyaratan</h3></div></div>
                    <div class="p-6">
                        @php $isZip = str_ends_with(strtolower($pengajuan->file_persyaratan), '.zip'); @endphp

                        @if($isZip && count($zipEntries) > 0)
                            <div style="display:flex;flex-direction:column;gap:8px">
                                @foreach($zipEntries as $entry)
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 14px">
                                        <div>
                                            <p style="font-size:.82rem;font-weight:600;color:#1e293b">Berkas {{ $loop->iteration }}: {{ $entry['name'] }}</p>
                                            <p style="font-size:.72rem;color:#64748b">{{ round($entry['size'] / 1024, 1) }} KB</p>
                                        </div>
                                        <a href="{{ route('kades.persetujuan.syarat.download', [$pengajuan->id_pengajuan_surat, $entry['index']]) }}" target="_blank" class="btn btn-sm btn-primary">Buka</a>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <a href="{{ Storage::url($pengajuan->file_persyaratan) }}" target="_blank" class="btn btn-primary">
                                Buka / Lihat Dokumen Persyaratan
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Data Pemohon --}}
            <div class="g-card">
                <div class="g-card-header"><div><h3>Data Pemohon</h3></div></div>
                <div class="p-6">
                    @php
                        $penduduk = $pengajuan->resolved_penduduk;
                        $dp = $pengajuan->data_pemohon ?? [];
                        $tglVal = $dp['tanggal_lahir'] ?? ($penduduk?->tgl_lahir ? $penduduk->tgl_lahir->format('Y-m-d') : null);
                        $rows = [
                            'Nama Lengkap'          => $dp['nama'] ?? ($penduduk?->nama ?? ($pengajuan->user?->name ?? '-')),
                            'NIK'                   => $dp['nik'] ?? ($penduduk?->no_nik ?? '-'),
                            'Tempat, Tanggal Lahir' => ($dp['tempat_lahir'] ?? ($penduduk?->tempat_lahir ?? '-')) . ', ' . ($tglVal ? \Carbon\Carbon::parse($tglVal)->format('d-m-Y') : '-'),
                            'Jenis Kelamin'         => $dp['jenis_kelamin'] ?? ($penduduk?->jenis_kelamin ?? '-'),
                            'Kewarganegaraan'       => $dp['kewarganegaraan'] ?? ($penduduk?->kewarganegaraan ?? 'WNI'),
                            'Agama'                 => $dp['agama'] ?? ($penduduk?->agama ?? '-'),
                            'Status Perkawinan'     => $dp['status_perkawinan'] ?? ($penduduk?->status_perkawinan ?? 'Belum Kawin'),
                            'Pekerjaan'             => $dp['pekerjaan'] ?? ($penduduk?->pekerjaan ?? '-'),
                            'Alamat Lengkap'        => $dp['alamat'] ?? ($penduduk?->alamat_lengkap ?? '-'),
                        ];
                    @endphp
                    <table class="g-table">
                        <tbody>
                            @foreach($rows as $label => $val)
                                <tr>
                                    <td style="font-weight:700;color:#6b7280;width:190px">{{ $label }}</td>
                                    <td style="{{ $label === 'Nama Lengkap' ? 'font-weight:700' : '' }}">{{ $val }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @if($pengajuan->id_jenis_surat == 4 || strtoupper($pengajuan->jenisSurat?->kode_surat ?? '') === 'SKM')
                        <div class="mt-4 pt-4 border-t border-gray-200">
                            <h4 class="font-bold text-gray-700 text-sm mb-2">Data Kematian &amp; Pelapor</h4>
                            <table class="g-table">
                                <tbody>
                                    @foreach([
                                        'Hari Meninggal'    => $dp['kematian_hari'] ?? '-',
                                        'Tanggal Meninggal' => !empty($dp['kematian_tanggal']) ? \Carbon\Carbon::parse($dp['kematian_tanggal'])->translatedFormat('d F Y') : '-',
                                        'Jam Kematian'      => $dp['kematian_jam'] ?? '-',
                                        'Tempat Meninggal'  => $dp['kematian_tempat'] ?? '-',
                                        'Penyebab'          => $dp['kematian_penyebab'] ?? '-',
                                        'Nama Pelapor'      => $dp['pelapor_nama'] ?? '-',
                                        'NIK Pelapor'       => $dp['pelapor_nik'] ?? '-',
                                        'TTL Pelapor'       => $dp['pelapor_ttl'] ?? '-',
                                        'Pekerjaan Pelapor' => $dp['pelapor_pekerjaan'] ?? '-',
                                        'Alamat Pelapor'    => $dp['pelapor_alamat'] ?? '-',
                                        'Hubungan Pelapor'  => $dp['pelapor_hubungan'] ?? '-',
                                    ] as $lbl => $v)
                                        <tr>
                                            <td style="font-weight:600;color:#6b7280;width:190px">{{ $lbl }}</td>
                                            <td>{{ $v }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right Column: Approval Action --}}
        <div>
            <div class="g-card">
                <div class="g-card-header"><div><h3>Persetujuan Surat</h3></div></div>
                <div class="p-6">
                    @if($pengajuan->status == 'Menunggu Kades')
                        <p class="text-sm text-gray-600 mb-5">
                            Tinjau data pemohon di samping. Jika sesuai, klik tombol di bawah untuk menyetujui dan menerbitkan PDF bertanda tangan QR.
                        </p>

                        <form action="{{ route('kades.persetujuan.setuju', $pengajuan->id_pengajuan_surat) }}" method="POST" style="margin-bottom:10px">
                            @csrf
                            @method('PATCH')
                            <button type="submit" onclick="return confirm('Apakah Anda yakin menyetujui dan menandatangani surat ini?')" class="btn btn-primary" style="width:100%;padding:11px">
                                Setujui &amp; Tandatangani
                            </button>
                        </form>

                        <button type="button" onclick="document.getElementById('rejectModal').classList.remove('hidden')" class="btn btn-danger" style="width:100%;padding:11px">
                            Tolak Permohonan
                        </button>
                    @elseif($pengajuan->status == 'Disetujui' && $pengajuan->surat)
                        <div style="text-align:center;padding:12px 0">
                            <p style="font-weight:800;color:#15803d;font-size:1.05rem;margin-bottom:4px">Telah Disetujui</p>
                            <p style="font-size:.8rem;color:#6b7280;margin-bottom:16px">Nomor: {{ $pengajuan->surat->nomor_surat }}</p>
                            <a href="{{ Storage::url($pengajuan->surat->file_pdf) }}" target="_blank" class="btn btn-primary" style="width:100%;padding:11px">
                                Lihat / Unduh PDF
                            </a>
                        </div>
                    @elseif($pengajuan->status == 'Ditolak')
                        <div style="padding:8px 0">
                            <p style="font-weight:800;color:#dc2626;margin-bottom:8px">Permohonan Ditolak</p>
                            <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:12px">
                                <p style="font-size:.75rem;font-weight:700;color:#991b1b">Alasan Penolakan:</p>
                                <p style="font-size:.83rem;color:#b91c1c;margin-top:4px">{{ $pengajuan->keterangan ?? 'Tidak ada keterangan.' }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($pengajuan->status == 'Menunggu Kades')
        <div id="rejectModal" class="hidden fixed inset-0 bg-gray-900/60 overflow-y-auto h-full w-full z-50 flex items-center justify-center backdrop-blur-sm">
            <div class="relative w-full max-w-md p-6 border shadow-2xl rounded-xl bg-white m-4">
                <form action="{{ route('kades.persetujuan.tolak', $pengajuan->id_pengajuan_surat) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Tolak Permohonan</h3>
                    <p class="text-xs text-gray-600 mb-3">Sertakan alasan penolakan (minimal 5 karakter).</p>
                    <textarea name="keterangan" rows="4" class="f-input" required placeholder="Tuliskan alasan penolakan..."></textarea>
                    <div class="flex justify-end gap-2 mt-4">
                        <button type="button" onclick="document.getElementById('rejectModal').classList.add('hidden')" class="btn btn-outline">Batal</button>
                        <button type="submit" class="btn btn-danger">Kirim Penolakan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-app-layout>
