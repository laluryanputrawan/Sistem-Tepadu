<?php

namespace App\Services;

use App\Models\Penduduk;
use Carbon\Carbon;

class ValidasiSuratService
{
    /**
     * Validasi kelayakan pemohon berdasarkan jenis surat dan data penduduk.
     */
    public function validate(Penduduk $penduduk, ?string $kodeSurat): array
    {
        $errors   = [];
        $warnings = [];
        $info     = [];

        $statusKawin = strtolower($penduduk->status_perkawinan ?? '');
        $usia        = $penduduk->tgl_lahir ? Carbon::parse($penduduk->tgl_lahir)->age : null;
        $jenisKode   = strtoupper($kodeSurat ?? '');
        $hasAlamat   = !empty(trim((string) $penduduk->alamat))
            || !empty(trim((string) $penduduk->dusun))
            || $penduduk->alamat_lengkap !== '-';

        switch ($jenisKode) {
            case 'SKD':
                if (!$hasAlamat) {
                    $errors[] = 'Data alamat domisili Anda masih kosong. Hubungi admin desa untuk melengkapi data alamat.';
                }
                break;

            case 'SKP':
                if (!$hasAlamat) {
                    $errors[] = 'Data alamat asal Anda masih kosong. Hubungi admin desa terlebih dahulu.';
                }
                if ($usia !== null && $usia < 17) {
                    $info[] = 'Pemohon berusia di bawah 17 tahun — surat pengantar pindah perlu diketahui oleh Kepala Keluarga / Orang Tua.';
                }
                break;

            case 'SKL':
                $info[] = 'Pastikan Anda melampirkan dokumen pendukung kelahiran (Surat Bidan / RS & Buku Nikah / KK).';
                break;

            case 'SKM':
                $info[] = 'Pelapor wajib melampirkan dokumen bukti kematian (Surat Keterangan Dokter/RS atau pengantar RT/Dusun).';
                break;

            case 'SKBK':
                if (in_array($statusKawin, ['kawin', 'menikah'], true)) {
                    $errors[] = "Data kependudukan Anda tercatat berstatus \"{$penduduk->status_perkawinan}\". Surat Keterangan Belum Menikah hanya untuk warga dengan status Belum Kawin / Cerai.";
                } elseif (in_array($statusKawin, ['cerai hidup', 'cerai mati'], true)) {
                    $warnings[] = "Status Anda tercatat \"{$penduduk->status_perkawinan}\". Surat ini biasanya untuk warga berstatus Belum Kawin — pastikan admin mengetahuinya.";
                }
                if ($usia !== null && $usia < 17) {
                    $info[] = "Usia pemohon ({$usia} tahun) di bawah 17 tahun — pengajuan dapat diproses dengan sepengetahuan orang tua/wali.";
                }
                break;

            case 'SKBN':
                $info[] = 'Wajib melampirkan bukti dokumen yang memiliki perbedaan identitas (misal: Ijazah, KTP, KK, atau Akta Kelahiran).';
                break;

            case 'SKU':
                if (empty(trim((string) $penduduk->pekerjaan))) {
                    $warnings[] = 'Data pekerjaan Anda belum tercatat. Sebutkan nama dan jenis usaha Anda di kolom Keperluan.';
                }
                if ($usia !== null && $usia < 17) {
                    $errors[] = "Surat Keterangan Usaha hanya untuk warga berusia minimal 17 tahun. Usia Anda saat ini {$usia} tahun.";
                }
                break;

            case 'SKTM':
                $warnings[] = 'Keterangan Tidak Mampu akan diverifikasi langsung oleh perangkat desa berdasarkan kondisi sosial ekonomi keluarga.';
                if (empty(trim((string) $penduduk->pekerjaan))) {
                    $info[] = 'Lengkapi deskripsi kebutuhan bantuan / penghasilan di kolom Keperluan.';
                }
                break;

            case 'SKDU':
                if (!$hasAlamat) {
                    $errors[] = 'Data alamat Anda masih kosong. Lengkapi data alamat atau cantumkan alamat lokasi usaha di kolom Keperluan.';
                }
                if ($usia !== null && $usia < 17) {
                    $errors[] = "Surat Keterangan Domisili Usaha minimal untuk usia 17 tahun. Usia Anda saat ini {$usia} tahun.";
                }
                break;

            case 'SP-SKCK':
                if ($usia !== null && $usia < 17) {
                    $errors[] = "Pemohon berusia {$usia} tahun. Surat Pengantar SKCK umumnya diperuntukkan bagi warga berusia minimal 17 tahun.";
                }
                break;

            case 'SP-N1':
                if ($statusKawin === 'kawin') {
                    $warnings[] = 'Status perkawinan Anda tercatat sudah Kawin. Jika untuk menikah kembali, harap pastikan syarat izin/cerai terpenuhi.';
                }
                if ($usia !== null && $usia < 19) {
                    $warnings[] = "Batas usia minimal menikah adalah 19 tahun (UU No. 16 Tahun 2019). Usia Anda saat ini {$usia} tahun — diperlukan surat dispensasi pengadilan jika mengajukan.";
                }
                break;

            case 'SP-KTP':
                if ($usia !== null && $usia < 17) {
                    $info[] = 'Untuk perekaman e-KTP, usia minimal adalah 17 tahun (atau sudah/pernah menikah). Untuk pembaruan KK tidak ada batasan usia.';
                }
                break;

            default:
                break;
        }

        if (empty(trim((string) $penduduk->tempat_lahir)) || empty($penduduk->tgl_lahir)) {
            $warnings[] = 'Data Tempat/Tanggal Lahir Anda belum lengkap di database desa. Admin mungkin perlu memperbaikinya saat verifikasi.';
        }

        return [
            'valid'    => empty($errors),
            'errors'   => $errors,
            'warnings' => $warnings,
            'info'     => $info,
        ];
    }

    /**
     * Label ringkas hasil validasi untuk UI/API.
     */
    public function getStatusLabel(array $validationResult): string
    {
        if (!($validationResult['valid'] ?? true)) {
            return 'Tidak Memenuhi Syarat';
        }
        if (!empty($validationResult['warnings'])) {
            return 'Perlu Perhatian';
        }
        return 'Memenuhi Syarat';
    }
}
