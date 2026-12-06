<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TandaTangan extends Model
{
    protected $primaryKey = 'id_tanda_tangan';

    protected $fillable = ['nipd', 'nama', 'gambar_qr'];

    public static function getSettings(): self
    {
        return self::firstOrCreate(['id_tanda_tangan' => 1], [
            'nipd' => '',
            'nama' => 'Kepala Desa Karombo',
        ]);
    }
}
