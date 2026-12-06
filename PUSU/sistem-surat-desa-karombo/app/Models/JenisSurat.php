<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisSurat extends Model
{
    protected $primaryKey = 'id_jenis_surat';

    protected $fillable = [
        'kode_surat',
        'nama_surat',
    ];

    public function pengajuanSurats()
    {
        return $this->hasMany(PengajuanSurat::class, 'id_jenis_surat', 'id_jenis_surat');
    }

    public function template()
    {
        return $this->hasOne(TemplateSurat::class, 'id_jenis_surat', 'id_jenis_surat');
    }
}
