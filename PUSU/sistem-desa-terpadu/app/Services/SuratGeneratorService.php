<?php

namespace App\Services;

use App\Models\KopSurat;
use App\Models\PengajuanSurat;
use App\Models\Surat;
use App\Models\TandaTangan;
use App\Models\TemplateSurat;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SuratGeneratorService
{
    public function generateAndApprove(PengajuanSurat $pengajuan): Surat
    {
        $pengajuan->loadMissing(['user', 'user.penduduk', 'penduduk', 'jenisSurat']);

        if ($pengajuan->surat) {
            return $pengajuan->surat;
        }

        $kopSurat = KopSurat::getSettings();
        $tandaTangan = TandaTangan::getSettings();
        $templateSurat = TemplateSurat::where('id_jenis_surat', $pengajuan->id_jenis_surat)
            ->where('status', 'Aktif')
            ->first()
            ?? TemplateSurat::where('id_jenis_surat', $pengajuan->id_jenis_surat)->first();

        $bulanRomawi = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][date('n') - 1];
        $nomorSurat = str_pad((string) $pengajuan->id_pengajuan_surat, 3, '0', STR_PAD_LEFT)
            . '/Pem.DSK/'
            . $bulanRomawi
            . '/' . date('Y');
        $tanggalSurat = Carbon::now();

        $isiSurat = null;
        if ($templateSurat && $templateSurat->isi_surat) {
            $penduduk = $pengajuan->resolved_penduduk;
            $dp = $pengajuan->data_pemohon ?? [];

            $nama = $dp['nama'] ?? ($penduduk?->nama ?? ($pengajuan->user?->name ?? '-'));
            $nik = $dp['nik'] ?? ($penduduk?->no_nik ?? '-');
            $tempatLahir = $dp['tempat_lahir'] ?? ($penduduk?->tempat_lahir ?? '-');
            $tglLahir = $dp['tanggal_lahir'] ?? ($penduduk?->tgl_lahir ?? null);
            $jenisKelamin = $dp['jenis_kelamin'] ?? ($penduduk?->jenis_kelamin ?? '-');
            $statusPerkawinan = $dp['status_perkawinan'] ?? ($penduduk?->status_perkawinan ?? 'Belum Kawin');
            $kewarganegaraan = $dp['kewarganegaraan'] ?? ($penduduk?->kewarganegaraan ?? 'WNI');
            $agama = $dp['agama'] ?? ($penduduk?->agama ?? '-');
            $pekerjaan = $dp['pekerjaan'] ?? ($penduduk?->pekerjaan ?? '-');
            $alamat = $dp['alamat'] ?? ($penduduk?->alamat_lengkap ?? '-');
            $tglFormatted = $tglLahir ? Carbon::parse($tglLahir)->translatedFormat('d F Y') : '-';

            $replacements = [
                '{$nama}'              => $nama,
                '{$nik}'               => $nik,
                '{$tempat_lahir}'      => $tempatLahir,
                '{$tanggal_lahir}'     => $tglFormatted,
                '{$jenis_kelamin}'     => $jenisKelamin,
                '{$status_perkawinan}' => $statusPerkawinan,
                '{$kewarganegaraan}'   => $kewarganegaraan,
                '{$gender}'            => $jenisKelamin,
                '{$agama}'             => $agama,
                '{$pekerjaan}'         => $pekerjaan,
                '{$alamat}'            => $alamat,
                '{$keperluan}'         => '',
                '{$name}'              => $nama,
                '{$place}'             => $tempatLahir,
                '{$birth_date}'        => $tglFormatted,
                '{$religion}'          => $agama,
                '{$job}'               => $pekerjaan,
                '{$address}'           => $alamat,
                '{$purpose}'           => '',
                '{$letter_number}'     => $nomorSurat,
                '{$date}'              => $tanggalSurat->translatedFormat('d F Y'),
            ];

            $isiSurat = str_replace(array_keys($replacements), array_values($replacements), $templateSurat->isi_surat);
        }

        $kodeVerifikasi = Str::uuid()->toString();
        $urlVerifikasi = route('verifikasi.surat', $kodeVerifikasi);

        $qrCodeSvg = QrCode::format('svg')
            ->size(100)
            ->margin(1)
            ->errorCorrection('M')
            ->generate($urlVerifikasi);

        $qrCodeBase64 = base64_encode($qrCodeSvg);

        $pdfName = 'surat_' . Str::slug($pengajuan->jenisSurat->kode_surat) . '_' . $pengajuan->id_pengajuan_surat . '_' . time() . '.pdf';
        $pdfPath = 'surat/' . $pdfName;

        $pdf = Pdf::loadView('surat_template.default', [
            'pengajuan'     => $pengajuan,
            'kopSurat'      => $kopSurat,
            'tandaTangan'   => $tandaTangan,
            'isiSurat'      => $isiSurat,
            'nomorSurat'    => $nomorSurat,
            'tanggalSurat'  => $tanggalSurat,
            'qrCodeBase64'  => $qrCodeBase64,
            'urlVerifikasi' => $urlVerifikasi,
        ])->setPaper('a4');

        Storage::disk('public')->put($pdfPath, $pdf->output());

        $surat = Surat::create([
            'id_pengajuan_surat' => $pengajuan->id_pengajuan_surat,
            'nomor_surat'        => $nomorSurat,
            'tanggal_surat'      => $tanggalSurat->toDateString(),
            'file_pdf'           => $pdfPath,
            'kode_verifikasi'    => $kodeVerifikasi,
        ]);

        $pengajuan->status = 'Disetujui';
        $pengajuan->save();

        return $surat;
    }
}
