<?php

return [
    'default_start_row' => 8,
    'highlight_duplicates' => true,
    'upload_max_size' => 50 * 1024 * 1024, // 50MB
    'allowed_extensions' => ['xlsx', 'xls'],
    'upload_dir' => storage_path('app/datasets'),

    'default_columns' => [
        'no_urut'               => 0,   // Kolom A
        'no_kk'                 => 1,   // Kolom B
        'jumlah_jiwa'           => 2,   // Kolom C
        'nama'                  => 3,   // Kolom D
        'tempat_lahir'          => 4,   // Kolom E
        'no_nik'                => 5,   // Kolom F
        'umur'                  => 6,   // Kolom G
        'tgl_lahir'             => 7,   // Kolom H
        'agama'                 => 8,   // Kolom I
        'pendidikan'            => 9,   // Kolom J
        'golongan_darah'        => 10,  // Kolom K
        'status_perkawinan'     => 11,  // Kolom L
        'tanggal_perkawinan'    => 12,  // Kolom M
        'kewarganegaraan'       => 13,  // Kolom N
        'no_paspor'             => 14,  // Kolom O
        'no_kitap'              => 15,  // Kolom P
        'ayah'                  => 16,  // Kolom Q
        'ibu'                   => 17,  // Kolom R
        'status_dalam_keluarga' => 18,  // Kolom S
        'jenis_kelamin'         => 19,  // Kolom T
        'pekerjaan'             => 20,  // Kolom U
        'dusun'                 => 21,  // Kolom V
        'desa'                  => 22,  // Kolom W
        'kecamatan'             => 23,  // Kolom X
    ],

    'db_field_order' => [
        'no_urut',
        'no_kk',
        'jumlah_jiwa',
        'nama',
        'tempat_lahir',
        'no_nik',
        'umur',
        'tgl_lahir',
        'agama',
        'pendidikan',
        'golongan_darah',
        'status_perkawinan',
        'tanggal_perkawinan',
        'kewarganegaraan',
        'no_paspor',
        'no_kitap',
        'ayah',
        'ibu',
        'status_dalam_keluarga',
        'jenis_kelamin',
        'pekerjaan',
        'dusun',
        'desa',
        'kecamatan',
    ],

    'excel_headers' => [
        'no_urut'               => 'NO URUT',
        'no_kk'                 => 'NO KK',
        'jumlah_jiwa'           => 'JUMLAH JIWA',
        'nama'                  => 'NAMA LENGKAP',
        'tempat_lahir'          => 'TEMPAT LAHIR',
        'no_nik'                => 'NO NIK',
        'umur'                  => 'UMUR',
        'tgl_lahir'             => 'TANGGAL LAHIR',
        'agama'                 => 'AGAMA',
        'pendidikan'            => 'PENDIDIKAN',
        'golongan_darah'        => 'GOLONGAN DARAH',
        'status_perkawinan'     => 'STATUS PERKAWINAN',
        'tanggal_perkawinan'    => 'TANGGAL PERKAWINAN',
        'kewarganegaraan'       => 'KEWARGANEGARAAN',
        'no_paspor'             => 'NO PASPOR',
        'no_kitap'              => 'NO KITAP',
        'ayah'                  => 'NAMA AYAH',
        'ibu'                   => 'NAMA IBU',
        'status_dalam_keluarga' => 'STATUS KELUARGA',
        'jenis_kelamin'         => 'JENIS KELAMIN',
        'pekerjaan'             => 'PEKERJAAN',
        'dusun'                 => 'DUSUN',
        'desa'                  => 'DESA',
        'kecamatan'             => 'KECAMATAN',
    ],
];
