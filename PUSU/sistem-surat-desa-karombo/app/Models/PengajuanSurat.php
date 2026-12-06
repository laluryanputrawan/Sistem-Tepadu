<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanSurat extends Model
{
    protected $primaryKey = 'id_pengajuan_surat';

    protected $fillable = [
        'id_user',
        'id_jenis_surat',
        'keperluan',
        'data_pemohon',
        'file_persyaratan',
        'status',
        'keterangan',
        'tanggal_pengajuan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'datetime',
            'data_pemohon'      => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function jenisSurat()
    {
        return $this->belongsTo(JenisSurat::class, 'id_jenis_surat', 'id_jenis_surat');
    }

    public function surat()
    {
        return $this->hasOne(Surat::class, 'id_pengajuan_surat', 'id_pengajuan_surat');
    }
}
