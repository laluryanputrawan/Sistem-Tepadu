<?php

namespace App\Validators;

use App\Helpers\DataWargaSanitizer;

class ResidentValidator
{
    public static function sanitizePayload(array $data): array
    {
        $dusun = DataWargaSanitizer::string($data['dusun'] ?? null);
        $desa = DataWargaSanitizer::string($data['desa'] ?? null);
        $kecamatan = DataWargaSanitizer::string($data['kecamatan'] ?? null);
        $alamat = DataWargaSanitizer::string($data['alamat'] ?? null);

        if ($alamat === null && ($dusun || $desa || $kecamatan)) {
            $parts = array_filter([
                $dusun ? 'Dusun ' . $dusun : null,
                $desa ? 'Desa ' . $desa : null,
                $kecamatan ? 'Kec. ' . $kecamatan : null,
            ]);
            $alamat = implode(', ', $parts);
        }

        return [
            'no_urut'               => DataWargaSanitizer::int($data['no_urut'] ?? null, 0, 999999999),
            'no_kk'                 => DataWargaSanitizer::string($data['no_kk'] ?? null),
            'jumlah_jiwa'           => DataWargaSanitizer::int($data['jumlah_jiwa'] ?? null, 0, 9999),
            'nama'                  => DataWargaSanitizer::string($data['nama'] ?? null),
            'tempat_lahir'          => DataWargaSanitizer::string($data['tempat_lahir'] ?? null),
            'no_nik'                => DataWargaSanitizer::string($data['no_nik'] ?? null),
            'umur'                  => DataWargaSanitizer::int($data['umur'] ?? null, 0, 150),
            'tgl_lahir'             => DataWargaSanitizer::string($data['tgl_lahir'] ?? null),
            'agama'                 => DataWargaSanitizer::string($data['agama'] ?? null),
            'pendidikan'            => DataWargaSanitizer::string($data['pendidikan'] ?? null),
            'golongan_darah'        => DataWargaSanitizer::string($data['golongan_darah'] ?? null),
            'status_perkawinan'     => DataWargaSanitizer::string($data['status_perkawinan'] ?? null),
            'tanggal_perkawinan'    => DataWargaSanitizer::string($data['tanggal_perkawinan'] ?? null),
            'kewarganegaraan'       => DataWargaSanitizer::string($data['kewarganegaraan'] ?? null) ?: 'WNI',
            'no_paspor'             => DataWargaSanitizer::string($data['no_paspor'] ?? null),
            'no_kitap'              => DataWargaSanitizer::string($data['no_kitap'] ?? null),
            'ayah'                  => DataWargaSanitizer::string($data['ayah'] ?? null),
            'ibu'                   => DataWargaSanitizer::string($data['ibu'] ?? null),
            'status_dalam_keluarga' => DataWargaSanitizer::string($data['status_dalam_keluarga'] ?? null),
            'jenis_kelamin'         => DataWargaSanitizer::gender($data['jenis_kelamin'] ?? null),
            'pekerjaan'             => DataWargaSanitizer::string($data['pekerjaan'] ?? null),
            'dusun'                 => $dusun,
            'desa'                  => $desa,
            'kecamatan'             => $kecamatan,
            'alamat'                => $alamat,
        ];
    }
}
