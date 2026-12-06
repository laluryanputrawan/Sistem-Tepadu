<?php

namespace App\Validators;

use App\Helpers\Sanitizer;

class ResidentValidator
{
    /**
     * Validate and sanitize resident data payload
     */
    public static function sanitizePayload(array $data): array
    {
        return [
            'no_urut'               => Sanitizer::int($data['no_urut'] ?? null, 0, 999999999),
            'no_kk'                 => Sanitizer::string($data['no_kk'] ?? null),
            'jumlah_jiwa'           => Sanitizer::int($data['jumlah_jiwa'] ?? null, 0, 9999),
            'nama'                  => Sanitizer::string($data['nama'] ?? null),
            'tempat_lahir'          => Sanitizer::string($data['tempat_lahir'] ?? null),
            'no_nik'                => Sanitizer::string($data['no_nik'] ?? null),
            'umur'                  => Sanitizer::int($data['umur'] ?? null, 0, 150),
            'tgl_lahir'             => Sanitizer::string($data['tgl_lahir'] ?? null),
            'agama'                 => Sanitizer::string($data['agama'] ?? null),
            'pendidikan'            => Sanitizer::string($data['pendidikan'] ?? null),
            'golongan_darah'        => Sanitizer::string($data['golongan_darah'] ?? null),
            'status_perkawinan'     => Sanitizer::string($data['status_perkawinan'] ?? null),
            'tanggal_perkawinan'    => Sanitizer::string($data['tanggal_perkawinan'] ?? null),
            'kewarganegaraan'       => Sanitizer::string($data['kewarganegaraan'] ?? null) ?: 'WNI',
            'no_paspor'             => Sanitizer::string($data['no_paspor'] ?? null),
            'no_kitap'              => Sanitizer::string($data['no_kitap'] ?? null),
            'ayah'                  => Sanitizer::string($data['ayah'] ?? null),
            'ibu'                   => Sanitizer::string($data['ibu'] ?? null),
            'status_dalam_keluarga' => Sanitizer::string($data['status_dalam_keluarga'] ?? null),
            'jenis_kelamin'         => Sanitizer::gender($data['jenis_kelamin'] ?? null),
            'pekerjaan'             => Sanitizer::string($data['pekerjaan'] ?? null),
            'dusun'                 => Sanitizer::string($data['dusun'] ?? null),
            'desa'                  => Sanitizer::string($data['desa'] ?? null),
            'kecamatan'             => Sanitizer::string($data['kecamatan'] ?? null),
        ];
    }
}

