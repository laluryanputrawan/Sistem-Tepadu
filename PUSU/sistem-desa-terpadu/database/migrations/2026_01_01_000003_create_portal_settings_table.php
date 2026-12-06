<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_settings', function (Blueprint $table) {
            $table->id('id_portal_setting');

            // Identitas & Hero Portal
            $table->string('nama_desa', 150)->default('Desa Karombo');
            $table->string('hero_judul', 255)->default('Sistem Informasi Layanan Surat');
            $table->text('hero_deskripsi')->nullable();

            // Pengumuman (Running Text / Marquee)
            $table->boolean('pengumuman_aktif')->default(true);
            $table->string('pengumuman_label', 60)->default('Pengumuman');
            $table->string('pengumuman_judul', 255)->nullable();
            $table->string('pengumuman_hari', 150)->nullable();
            $table->string('pengumuman_waktu', 150)->nullable();
            $table->text('pengumuman_catatan')->nullable();

            // Seksi Jenis Layanan Surat (diambil dari Template Surat)
            $table->boolean('layanan_aktif')->default(true);
            $table->string('layanan_judul', 255)->default('Jenis Layanan Surat');
            $table->text('layanan_subjudul')->nullable();

            // Footer Portal
            $table->boolean('footer_aktif')->default(true);
            $table->string('footer_nama', 255)->default('Kantor Desa Karombo');
            $table->string('footer_alamat', 255)->nullable();
            $table->string('footer_copyright', 255)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_settings');
    }
};
