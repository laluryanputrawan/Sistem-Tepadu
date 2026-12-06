<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_surats', function (Blueprint $table) {
            $table->id('id_jenis_surat');
            $table->string('kode_surat', 20)->unique();
            $table->string('nama_surat', 150);
            $table->timestamps();
        });

        Schema::create('template_surats', function (Blueprint $table) {
            $table->id('id_template_surat');
            $table->unsignedBigInteger('id_jenis_surat');
            $table->string('nama_surat', 150)->nullable();
            $table->string('judul_surat', 150)->nullable();
            $table->text('keterangan')->nullable();
            $table->text('isi_surat')->nullable();
            $table->text('isi_pembuka')->nullable();
            $table->text('isi_penutup')->nullable();
            $table->text('persyaratan')->nullable();
            $table->enum('status', ['Aktif', 'Tidak Aktif'])->default('Aktif');
            $table->timestamps();

            $table->foreign('id_jenis_surat')
                ->references('id_jenis_surat')
                ->on('jenis_surats')
                ->cascadeOnDelete();
        });

        Schema::create('kop_surats', function (Blueprint $table) {
            $table->id('id_kop_surat');
            $table->string('logo', 255)->nullable();
            $table->string('baris_1', 255)->nullable();
            $table->string('baris_2', 255)->nullable();
            $table->string('baris_3', 255)->nullable();
            $table->string('baris_4', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('tanda_tangans', function (Blueprint $table) {
            $table->id('id_tanda_tangan');
            $table->string('nipd', 50)->nullable();
            $table->string('nama', 100);
            $table->string('gambar_qr', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('pengajuan_surats', function (Blueprint $table) {
            $table->id('id_pengajuan_surat');
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_penduduk')->nullable();
            $table->unsignedBigInteger('id_jenis_surat');
            $table->text('keperluan');
            $table->json('data_pemohon')->nullable();
            $table->string('file_persyaratan', 255)->nullable();
            $table->enum('status', ['Menunggu', 'Menunggu Kades', 'Disetujui', 'Ditolak', 'Perbaikan'])->default('Menunggu');
            $table->text('keterangan')->nullable();
            $table->dateTime('tanggal_pengajuan');
            $table->timestamps();

            $table->foreign('id_user')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('id_penduduk')
                ->references('id_penduduk')
                ->on('penduduks')
                ->nullOnDelete();

            $table->foreign('id_jenis_surat')
                ->references('id_jenis_surat')
                ->on('jenis_surats')
                ->cascadeOnDelete();
        });

        Schema::create('surats', function (Blueprint $table) {
            $table->id('id_surat');
            $table->unsignedBigInteger('id_pengajuan_surat');
            $table->string('nomor_surat', 100)->unique();
            $table->date('tanggal_surat');
            $table->string('file_pdf', 255)->nullable();
            $table->string('kode_verifikasi', 100)->unique()->nullable();
            $table->timestamps();

            $table->foreign('id_pengajuan_surat')
                ->references('id_pengajuan_surat')
                ->on('pengajuan_surats')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surats');
        Schema::dropIfExists('pengajuan_surats');
        Schema::dropIfExists('tanda_tangans');
        Schema::dropIfExists('kop_surats');
        Schema::dropIfExists('template_surats');
        Schema::dropIfExists('jenis_surats');
    }
};
