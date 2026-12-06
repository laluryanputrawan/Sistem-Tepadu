<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_surats', function (Blueprint $table) {
            $table->id('id_template_surat');
            $table->foreignId('id_jenis_surat')->constrained('jenis_surats', 'id_jenis_surat')->onDelete('cascade');
            $table->text('isi_surat');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_surats');
    }
};
