<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JenisSurat extends Model
{
    use HasFactory;

    protected $table = 'jenis_surats';
    protected $primaryKey = 'id_jenis_surat';

    protected $fillable = [
        'kode_surat',
        'nama_surat',
    ];

    public function pengajuanSurats()
    {
        return $this->hasMany(PengajuanSurat::class, 'id_jenis_surat', 'id_jenis_surat');
    }

    public function templateSurat()
    {
        return $this->hasOne(TemplateSurat::class, 'id_jenis_surat', 'id_jenis_surat');
    }
}
