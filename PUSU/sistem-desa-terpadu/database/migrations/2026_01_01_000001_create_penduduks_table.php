<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penduduks', function (Blueprint $table) {
            $table->id('id_penduduk');

            // 24 Kolom Manajemen Data Warga
            $table->integer('no_urut')->nullable()->index();
            $table->string('no_kk', 30)->nullable()->index();
            $table->integer('jumlah_jiwa')->nullable()->default(1);
            $table->string('nama', 255)->index();
            $table->string('tempat_lahir', 150)->nullable();
            $table->string('no_nik', 30)->unique()->nullable();
            $table->integer('umur')->nullable();
            $table->date('tgl_lahir')->nullable();
            $table->string('agama', 50)->nullable();
            $table->string('pendidikan', 150)->nullable();
            $table->string('golongan_darah', 10)->nullable();
            $table->string('status_perkawinan', 50)->nullable()->default('Belum Kawin');
            $table->date('tanggal_perkawinan')->nullable();
            $table->string('kewarganegaraan', 50)->nullable()->default('WNI');
            $table->string('no_paspor', 50)->nullable();
            $table->string('no_kitap', 50)->nullable();
            $table->string('ayah', 255)->nullable();
            $table->string('ibu', 255)->nullable();
            $table->string('status_dalam_keluarga', 100)->nullable();
            $table->enum('jenis_kelamin', ['Laki-laki', 'Perempuan'])->nullable()->index();
            $table->string('pekerjaan', 150)->nullable();
            $table->string('dusun', 150)->nullable()->index();
            $table->string('desa', 150)->nullable()->default('GEGERUNG')->index();
            $table->string('kecamatan', 150)->nullable()->default('LINGSAR');

            // Kolom Tambahan Sistem Surat Desa Karombo
            $table->text('alamat')->nullable();
            $table->string('pin', 100)->nullable();
            $table->integer('login_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->enum('status_warga', ['Aktif', 'Pindah', 'Meninggal'])->default('Aktif')->index();
            $table->string('alamat_tujuan_pindah', 255)->nullable();
            $table->date('tanggal_pindah')->nullable();
            $table->text('keterangan_pindah')->nullable();

            $table->timestamps();
            $table->index(['nama', 'tgl_lahir'], 'idx_nama_tgl');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('id_penduduk')
                ->references('id_penduduk')
                ->on('penduduks')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['id_penduduk']);
        });
        Schema::dropIfExists('penduduks');
    }
};
