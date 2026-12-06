<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KopSurat extends Model
{
    protected $table = 'kop_surats';
    protected $primaryKey = 'id_kop_surat';

    protected $fillable = [
        'logo',
        'baris_1',
        'baris_2',
        'baris_3',
        'baris_4',
    ];

    public static function getSettings(): self
    {
        return self::firstOrCreate([], [
            'baris_1' => 'PEMERINTAH KABUPATEN DOMPU',
            'baris_2' => 'KECAMATAN PEKAT',
            'baris_3' => 'KANTOR DESA KAROMBO',
            'baris_4' => 'Alamat: Jalan Lintas Tambora, Desa Karombo, Kec. Pekat, Kab. Dompu',
        ]);
    }
}
