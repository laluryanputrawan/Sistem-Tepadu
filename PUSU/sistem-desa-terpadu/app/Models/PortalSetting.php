<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PortalSetting extends Model
{
    protected $table = 'portal_settings';
    protected $primaryKey = 'id_portal_setting';

    protected $fillable = [
        'nama_desa',
        'hero_judul',
        'hero_deskripsi',
        'pengumuman_aktif',
        'pengumuman_label',
        'pengumuman_judul',
        'pengumuman_hari',
        'pengumuman_waktu',
        'pengumuman_catatan',
        'layanan_aktif',
        'layanan_judul',
        'layanan_subjudul',
        'footer_aktif',
        'footer_nama',
        'footer_alamat',
        'footer_copyright',
    ];

    protected $casts = [
        'pengumuman_aktif' => 'boolean',
        'layanan_aktif'    => 'boolean',
        'footer_aktif'     => 'boolean',
    ];

    public static function defaults(): array
    {
        return [
            'nama_desa'          => 'Desa Karombo',
            'hero_judul'         => 'Sistem Informasi Layanan Surat',
            'hero_deskripsi'     => 'Platform digital pelayanan pembuatan surat untuk masyarakat Desa Karombo. Ajukan permohonan surat secara online, mudah, cepat, dan transparan.',
            'pengumuman_aktif'   => true,
            'pengumuman_label'   => 'Pengumuman',
            'pengumuman_judul'   => 'Jam Operasional Pelayanan Kantor Desa Karombo:',
            'pengumuman_hari'    => 'Senin - Jumat',
            'pengumuman_waktu'   => '08:00 - 15:30 WITA',
            'pengumuman_catatan' => 'Pengajuan surat online dapat dilakukan 24 jam via portal ini. Verifikasi berkas diproses pada jam operasional kantor.',
            'layanan_aktif'      => true,
            'layanan_judul'      => 'Jenis Layanan Surat',
            'layanan_subjudul'   => 'Kami menyediakan berbagai jenis surat keterangan resmi dari Desa Karombo',
            'footer_aktif'       => true,
            'footer_nama'        => 'Kantor Desa Karombo',
            'footer_alamat'      => 'Jln. Lintas Persiapan Karombo, Desa Karombo, NTB',
            'footer_copyright'   => 'Sistem Informasi Layanan Surat Desa Karombo - All rights reserved.',
        ];
    }

    public static function getSettings(): self
    {
        if (!Schema::hasTable('portal_settings')) {
            return new self(self::defaults());
        }

        return self::firstOrCreate([], self::defaults());
    }
}
