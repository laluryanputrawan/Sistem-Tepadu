<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Surat extends Model
{
    use HasFactory;

    protected $table = 'surats';
    protected $primaryKey = 'id_surat';

    protected $fillable = [
        'id_pengajuan_surat',
        'nomor_surat',
        'tanggal_surat',
        'file_pdf',
        'kode_verifikasi',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
    ];

    public function pengajuanSurat()
    {
        return $this->belongsTo(PengajuanSurat::class, 'id_pengajuan_surat', 'id_pengajuan_surat');
    }
}
