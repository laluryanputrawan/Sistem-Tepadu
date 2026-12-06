<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PengajuanSurat extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_surats';
    protected $primaryKey = 'id_pengajuan_surat';

    protected $fillable = [
        'id_user',
        'id_penduduk',
        'id_jenis_surat',
        'keperluan',
        'data_pemohon',
        'file_persyaratan',
        'status',
        'keterangan',
        'tanggal_pengajuan',
    ];

    protected $casts = [
        'data_pemohon' => 'array',
        'tanggal_pengajuan' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function penduduk()
    {
        return $this->belongsTo(Penduduk::class, 'id_penduduk', 'id_penduduk');
    }

    public function jenisSurat()
    {
        return $this->belongsTo(JenisSurat::class, 'id_jenis_surat', 'id_jenis_surat');
    }

    public function surat()
    {
        return $this->hasOne(Surat::class, 'id_pengajuan_surat', 'id_pengajuan_surat');
    }

    public function getResolvedPendudukAttribute(): ?Penduduk
    {
        return $this->penduduk ?? $this->user?->penduduk;
    }
}
