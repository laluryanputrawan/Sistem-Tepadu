<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TemplateSurat extends Model
{
    use HasFactory;

    protected $table = 'template_surats';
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

    public function jenisSurat()
    {
        return $this->belongsTo(JenisSurat::class, 'id_jenis_surat', 'id_jenis_surat');
    }

    public function getPersyaratanListAttribute(): array
    {
        if (empty($this->persyaratan)) {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', explode("\n", $this->persyaratan))
        ));
    }
}
