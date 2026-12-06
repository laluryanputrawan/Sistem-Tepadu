<x-app-layout>
    <x-slot name="header">Detail Pengajuan Surat</x-slot>

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <div class="space-y-6">
        <div class="g-card">
            <div class="g-card-header">
                <div>
                    <h3>Data Pengajuan / Pemohon</h3>
                    <p>Informasi lengkap pemohon dan jenis surat</p>
                </div>
                <a href="{{ route('admin.pengajuan_surat.index') }}" class="btn btn-outline btn-sm">← Kembali ke Daftar</a>
            </div>
            <div class="p-6 text-gray-900">
                @php
                    $penduduk = $pengajuan->resolved_penduduk;
                    $dp = $pengajuan->data_pemohon ?? [];
                    $nama = $dp['nama'] ?? ($penduduk?->nama ?? ($pengajuan->user?->name ?? 'N/A'));
                    $nik = $dp['nik'] ?? ($penduduk?->no_nik ?? 'N/A');
                    $tempatLahir = $dp['tempat_lahir'] ?? ($penduduk?->tempat_lahir ?? '-');
                    $tglLahir = $dp['tanggal_lahir'] ?? ($penduduk?->tgl_lahir ?? null);
                    $jk = $dp['jenis_kelamin'] ?? ($penduduk?->jenis_kelamin ?? '-');
                    $statusKawin = $dp['status_perkawinan'] ?? ($penduduk?->status_perkawinan ?? 'Belum Kawin');
                    $kwnAdmin = $dp['kewarganegaraan'] ?? ($penduduk?->kewarganegaraan ?? 'WNI');
                    $agama = $dp['agama'] ?? ($penduduk?->agama ?? '-');
                    $pekerjaan = $dp['pekerjaan'] ?? ($penduduk?->pekerjaan ?? '-');
                    $alamat = $dp['alamat'] ?? ($penduduk?->alamat_lengkap ?? '-');
                    $tglFormatted = $tglLahir ? \Carbon\Carbon::parse($tglLahir)->format('d-m-Y') : '-';
                @endphp
                <table style="width:100%;border-collapse:collapse">
                    @foreach([
                        'Nama Lengkap'          => '<strong>' . e($nama) . '</strong>',
                        'NIK'                   => e($nik),
                        'Tempat, Tanggal Lahir' => e("$tempatLahir, $tglFormatted"),
                        'Jenis Kelamin'         => e($jk),
                        'Kewarganegaraan'       => e($kwnAdmin === 'WNI' ? 'Indonesia (WNI)' : $kwnAdmin),
                        'Agama'                 => e($agama),
                        'Status Perkawinan'     => e($statusKawin),
                        'Pekerjaan'             => e($pekerjaan),
                        'Alamat Lengkap'        => e($alamat),
                    ] as $label => $val)
                    <tr style="border-bottom:1px solid #f3f4f6">
                        <td style="padding:10px 0;width:180px;font-size:.85rem;font-weight:600;color:#6b7280">{{ $label }}</td>
                        <td style="padding:10px 0;font-size:.88rem;color:#111827">{!! $val !!}</td>
                    </tr>
                    @endforeach
                </table>

                @if($pengajuan->jenisSurat->kode_surat === 'SKM' || $pengajuan->id_jenis_surat == 4)
                    <div class="mt-4 border-t pt-4">
                        <h4 class="font-medium text-md text-gray-800 mb-2">Data Kematian &amp; Pelapor</h4>
                        <table style="width:100%;border-collapse:collapse">
                            @foreach([
                                'Hari Meninggal'    => $dp['kematian_hari'] ?? '-',
                                'Tanggal Meninggal' => isset($dp['kematian_tanggal']) ? \Carbon\Carbon::parse($dp['kematian_tanggal'])->translatedFormat('d F Y') : '-',
                                'Jam Kematian'      => $dp['kematian_jam'] ?? '-',
                                'Tempat Meninggal'  => $dp['kematian_tempat'] ?? '-',
                                'Penyebab Kematian' => $dp['kematian_penyebab'] ?? '-',
                                'Nama Pelapor'      => $dp['pelapor_nama'] ?? '-',
                                'NIK Pelapor'       => $dp['pelapor_nik'] ?? '-',
                                'TTL Pelapor'       => $dp['pelapor_ttl'] ?? '-',
                                'Pekerjaan Pelapor' => $dp['pelapor_pekerjaan'] ?? '-',
                                'Alamat Pelapor'    => $dp['pelapor_alamat'] ?? '-',
                                'Hubungan Pelapor'  => $dp['pelapor_hubungan'] ?? '-',
                            ] as $lbl => $v)
                            <tr style="border-bottom:1px solid #f3f4f6">
                                <td style="padding:6px 0;width:180px;font-size:.85rem;font-weight:600;color:#6b7280">{{ $lbl }}</td>
                                <td style="padding:6px 0;font-size:.88rem;color:#111827">{{ $v }}</td>
                            </tr>
                            @endforeach
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="g-card">
            <div class="g-card-header">
                <div>
                    <h3>Detail Pengajuan &amp; Verifikasi</h3>
                    <p>Berkas persyaratan, status proses, dan penerbitan PDF</p>
                </div>
            </div>
            <div class="p-6 text-gray-900">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Jenis Surat</p>
                        <p class="mt-1 text-sm text-gray-900 font-bold">{{ $pengajuan->jenisSurat->nama_surat }} ({{ $pengajuan->jenisSurat->kode_surat }})</p>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500">Tanggal Pengajuan</p>
                        <p class="mt-1 text-sm text-gray-900">{{ \Carbon\Carbon::parse($pengajuan->tanggal_pengajuan)->format('d F Y, H:i') }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-sm font-medium text-gray-500">Keperluan</p>
                        <p class="mt-1 text-sm text-gray-900 bg-gray-50 p-3 rounded border">{{ $pengajuan->keperluan }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-sm font-medium text-gray-500">File Persyaratan</p>
                        <div class="mt-2">
                            @if($pengajuan->file_persyaratan)
                                @php $isZip = str_ends_with(strtolower($pengajuan->file_persyaratan), '.zip'); @endphp
                                @if($isZip && count($zipEntries) > 0)
                                    <div style="background:#f0fdf4;border:1.5px solid #bbf7d0;border-radius:10px;padding:14px">
                                        <span style="font-size:.82rem;font-weight:700;color:#15803d;display:block;margin-bottom:10px">{{ count($zipEntries) }} Berkas Persyaratan Diunggah</span>
                                        <div style="display:flex;flex-direction:column;gap:8px">
                                            @foreach($zipEntries as $entry)
                                                <div style="display:flex;align-items:center;justify-content:space-between;background:#fff;border:1.5px solid #d1fae5;border-radius:8px;padding:10px 14px">
                                                    <span style="font-size:.82rem;font-weight:600;color:#111827">Berkas {{ $loop->iteration }}: {{ $entry['name'] }}</span>
                                                    <a href="{{ route('admin.pengajuan_surat.syarat.download', [$pengajuan->id_pengajuan_surat, $entry['index']]) }}" target="_blank" class="btn btn-sm btn-primary">Buka</a>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div style="margin-top:10px">
                                            <a href="{{ Storage::url($pengajuan->file_persyaratan) }}" download style="font-size:.75rem;color:#6b7280">Unduh Semua (ZIP)</a>
                                        </div>
                                    </div>
                                @else
                                    <div style="display:inline-flex;align-items:center;gap:10px;background:#f0fdf4;border:1.5px solid #bbf7d0;border-radius:8px;padding:10px 16px">
                                        <span style="font-size:.82rem;color:#374151;font-weight:600">1 Berkas Persyaratan</span>
                                        <a href="{{ Storage::url($pengajuan->file_persyaratan) }}" target="_blank" class="btn btn-sm btn-primary">Buka / Lihat</a>
                                    </div>
                                @endif
                            @else
                                <span class="text-sm text-gray-500 italic">Tidak ada file persyaratan yang dilampirkan.</span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500">Status Saat Ini</p>
                        <p class="mt-1">
                            @if($pengajuan->status == 'Menunggu')
                                <span class="badge-yellow">Menunggu Proses</span>
                            @elseif($pengajuan->status == 'Menunggu Kades')
                                <span style="padding:3px 10px;background:#eff6ff;color:#1d4ed8;border-radius:99px;font-size:.75rem;font-weight:700">Menunggu TTD Kades</span>
                            @elseif($pengajuan->status == 'Disetujui')
                                <span class="badge-green">Selesai / Disetujui</span>
                            @elseif($pengajuan->status == 'Perbaikan')
                                <span style="padding:3px 10px;background:#fff7ed;color:#c2410c;border-radius:99px;font-size:.75rem;font-weight:700">Perlu Perbaikan</span>
                            @else
                                <span class="badge-red">Ditolak</span>
                            @endif
                        </p>
                    </div>
                </div>

                @if(in_array($pengajuan->status, ['Menunggu', 'Menunggu Kades']))
                    <form action="{{ route('admin.pengajuan_surat.verify', $pengajuan->id_pengajuan_surat) }}" method="POST" class="mt-4 border-t pt-4">
                        @csrf
                        @method('PUT')
                        <h4 class="font-medium text-md mb-4 text-gray-800">Verifikasi &amp; Penerbitan Surat</h4>

                        <div class="mb-4">
                            <x-input-label for="status" value="Aksi Verifikasi" />
                            <select id="status" name="status" class="f-input mt-1" required onchange="toggleKeterangan()">
                                <option value="">-- Pilih Aksi --</option>
                                <option value="Disetujui">Setujui &amp; Terbitkan Surat PDF Resmi (QR Code)</option>
                                <option value="Menunggu Kades">Data Benar, Teruskan ke Kepala Desa</option>
                                <option value="Perbaikan">Data Tidak Lengkap, Kembalikan untuk Diperbaiki</option>
                                <option value="Ditolak">Tolak Pengajuan (Fatal)</option>
                            </select>
                        </div>

                        <div class="mb-4 hidden" id="keterangan_container">
                            <x-input-label for="keterangan" value="Keterangan / Alasan Penolakan" />
                            <textarea id="keterangan" name="keterangan" rows="3" class="f-input mt-1"></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-3 mt-4">
                            <a href="{{ route('admin.pengajuan_surat.index') }}" class="btn btn-outline">Kembali</a>
                            <x-primary-button onclick="return confirm('Apakah Anda yakin dengan keputusan ini?')">
                                Proses Verifikasi
                            </x-primary-button>
                        </div>
                    </form>

                    <script>
                        function toggleKeterangan() {
                            var status = document.getElementById('status').value;
                            var container = document.getElementById('keterangan_container');
                            var textarea = document.getElementById('keterangan');
                            if (status === 'Ditolak' || status === 'Perbaikan') {
                                container.classList.remove('hidden');
                                textarea.setAttribute('required', 'required');
                            } else {
                                container.classList.add('hidden');
                                textarea.removeAttribute('required');
                                textarea.value = '';
                            }
                        }
                    </script>
                @else
                    <div class="mt-6 border-t pt-4">
                        <h4 class="font-medium text-md mb-2 text-gray-800">Hasil Verifikasi</h4>
                        @if($pengajuan->status == 'Disetujui' && $pengajuan->surat)
                            <div class="bg-green-50 p-4 rounded-md border border-green-200">
                                <p class="text-green-800 font-semibold mb-2">Surat telah berhasil diterbitkan dan ditandatangani.</p>
                                <p class="text-sm text-gray-700">Nomor Surat: <strong>{{ $pengajuan->surat->nomor_surat }}</strong></p>
                                <div class="mt-4 flex gap-3">
                                    <a href="{{ asset('storage/' . $pengajuan->surat->file_pdf) }}" target="_blank" class="btn btn-primary">Unduh / Lihat PDF</a>
                                    @if($pengajuan->surat->kode_verifikasi)
                                        <a href="{{ route('verifikasi.surat', $pengajuan->surat->kode_verifikasi) }}" target="_blank" class="btn btn-outline">Halaman Verifikasi QR</a>
                                    @endif
                                </div>
                            </div>
                        @elseif($pengajuan->status == 'Ditolak')
                            <div class="bg-red-50 p-4 rounded-md border border-red-200">
                                <p class="text-red-800 font-semibold mb-2">Permohonan ditolak.</p>
                                <p class="text-sm text-gray-700"><strong>Alasan:</strong> {{ $pengajuan->keterangan ?? 'Tidak ada keterangan.' }}</p>
                            </div>
                        @endif

                        <div class="mt-6 text-right">
                            <a href="{{ route('admin.pengajuan_surat.index') }}" class="btn btn-outline">Kembali ke Daftar</a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
