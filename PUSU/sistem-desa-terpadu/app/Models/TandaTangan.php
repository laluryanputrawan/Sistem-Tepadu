<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TandaTangan extends Model
{
    protected $table = 'tanda_tangans';
    protected $primaryKey = 'id_tanda_tangan';

    protected $fillable = [
        'nipd',
        'nama',
        'gambar_qr',
    ];

    public static function getSettings(): self
    {
        return self::firstOrCreate([], [
            'nama' => 'Kepala Desa Karombo',
            'nipd' => null,
        ]);
    }
}
