<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Penduduk extends Model
{
    use HasFactory;

    protected $table = 'penduduks';
    protected $primaryKey = 'id_penduduk';

    protected $fillable = [
        'no_urut',
        'no_kk',
        'jumlah_jiwa',
        'nama',
        'tempat_lahir',
        'no_nik',
        'umur',
        'tgl_lahir',
        'agama',
        'pendidikan',
        'golongan_darah',
        'status_perkawinan',
        'tanggal_perkawinan',
        'kewarganegaraan',
        'no_paspor',
        'no_kitap',
        'ayah',
        'ibu',
        'status_dalam_keluarga',
        'jenis_kelamin',
        'pekerjaan',
        'dusun',
        'desa',
        'kecamatan',
        'alamat',
        'pin',
        'login_attempts',
        'locked_until',
        'status_warga',
        'alamat_tujuan_pindah',
        'tanggal_pindah',
        'keterangan_pindah',
    ];

    protected $hidden = ['pin'];

    protected $casts = [
        'tgl_lahir' => 'date',
        'tanggal_perkawinan' => 'date',
        'tanggal_pindah' => 'date',
        'locked_until' => 'datetime',
        'pin' => 'hashed',
    ];

    /**
     * Alias Karombo `nik` -> `no_nik` untuk keseragaman antar modul.
     */
    protected function nik(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->no_nik,
            set: fn (?string $value) => ['no_nik' => $value],
        );
    }

    /**
     * Alias Karombo `tanggal_lahir` -> `tgl_lahir`.
     */
    protected function tanggalLahir(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->tgl_lahir,
            set: fn ($value) => ['tgl_lahir' => $value],
        );
    }

    /**
     * Alamat lengkap untuk surat, fallback ke dusun/desa/kecamatan bila alamat kosong.
     */
    public function getAlamatLengkapAttribute(): string
    {
        if (!empty($this->alamat)) {
            return $this->alamat;
        }

        $parts = array_filter([
            $this->dusun ? 'Dusun ' . $this->dusun : null,
            $this->desa ? 'Desa ' . $this->desa : null,
            $this->kecamatan ? 'Kec. ' . $this->kecamatan : null,
        ]);

        return !empty($parts) ? implode(', ', $parts) : '-';
    }

    public function isAktif(): bool
    {
        return ($this->status_warga ?? 'Aktif') === 'Aktif';
    }

    public function isPindah(): bool
    {
        return ($this->status_warga ?? 'Aktif') === 'Pindah';
    }

    public function user()
    {
        return $this->hasOne(User::class, 'id_penduduk', 'id_penduduk');
    }

    public function pengajuanSurats()
    {
        return $this->hasMany(PengajuanSurat::class, 'id_penduduk', 'id_penduduk');
    }
}
