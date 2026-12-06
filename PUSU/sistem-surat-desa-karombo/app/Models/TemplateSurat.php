<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemplateSurat extends Model
{
    protected $primaryKey = 'id_template_surat';

    protected $fillable = [
        'id_jenis_surat',
        'nama_surat',
        'judul_surat',
        'keterangan',
        'isi_surat',
        'isi_pembuka',
        'isi_penutup',
        'persyaratan',
        'status',
    ];

    protected $attributes = [
        'isi_surat' => null,
    ];


    public function jenisSurat()
    {
        return $this->belongsTo(JenisSurat::class, 'id_jenis_surat', 'id_jenis_surat');
    }
}
