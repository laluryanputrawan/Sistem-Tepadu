<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Drop existing foreign keys
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['penduduk_id']);
        });

        Schema::table('pengajuan_surats', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['jenis_surat_id']);
        });

        Schema::table('surats', function (Blueprint $table) {
            $table->dropForeign(['pengajuan_surat_id']);
        });

        Schema::table('template_surats', function (Blueprint $table) {
            $table->dropForeign(['jenis_surat_id']);
        });

        // 2. Rename Primary Keys
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('id', 'id_user');
        });
        Schema::table('penduduks', function (Blueprint $table) {
            $table->renameColumn('id', 'id_penduduk');
        });
        Schema::table('jenis_surats', function (Blueprint $table) {
            $table->renameColumn('id', 'id_jenis_surat');
        });
        Schema::table('pengajuan_surats', function (Blueprint $table) {
            $table->renameColumn('id', 'id_pengajuan_surat');
        });
        Schema::table('surats', function (Blueprint $table) {
            $table->renameColumn('id', 'id_surat');
        });
        Schema::table('template_surats', function (Blueprint $table) {
            $table->renameColumn('id', 'id_template_surat');
        });
        Schema::table('kop_surats', function (Blueprint $table) {
            $table->renameColumn('id', 'id_kop_surat');
        });
        Schema::table('tanda_tangans', function (Blueprint $table) {
            $table->renameColumn('id', 'id_tanda_tangan');
        });

        // 3. Rename Foreign Key Columns
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('penduduk_id', 'id_penduduk');
        });
        Schema::table('pengajuan_surats', function (Blueprint $table) {
            $table->renameColumn('user_id', 'id_user');
            $table->renameColumn('jenis_surat_id', 'id_jenis_surat');
        });
        Schema::table('surats', function (Blueprint $table) {
            $table->renameColumn('pengajuan_surat_id', 'id_pengajuan_surat');
        });
        Schema::table('template_surats', function (Blueprint $table) {
            $table->renameColumn('jenis_surat_id', 'id_jenis_surat');
        });

        // 4. Create new foreign keys referencing the renamed columns
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('id_penduduk')->references('id_penduduk')->on('penduduks')->nullOnDelete();
        });

        Schema::table('pengajuan_surats', function (Blueprint $table) {
            $table->foreign('id_user')->references('id_user')->on('users')->cascadeOnDelete();
            $table->foreign('id_jenis_surat')->references('id_jenis_surat')->on('jenis_surats')->cascadeOnDelete();
        });

        Schema::table('surats', function (Blueprint $table) {
            $table->foreign('id_pengajuan_surat')->references('id_pengajuan_surat')->on('pengajuan_surats')->cascadeOnDelete();
        });

        Schema::table('template_surats', function (Blueprint $table) {
            $table->foreign('id_jenis_surat')->references('id_jenis_surat')->on('jenis_surats')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Drop new foreign keys
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['id_penduduk']);
        });

        Schema::table('pengajuan_surats', function (Blueprint $table) {
            $table->dropForeign(['id_user']);
            $table->dropForeign(['id_jenis_surat']);
        });

        Schema::table('surats', function (Blueprint $table) {
            $table->dropForeign(['id_pengajuan_surat']);
        });

        Schema::table('template_surats', function (Blueprint $table) {
            $table->dropForeign(['id_jenis_surat']);
        });

        // 2. Rename Primary Keys back to 'id'
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('id_user', 'id');
        });
        Schema::table('penduduks', function (Blueprint $table) {
            $table->renameColumn('id_penduduk', 'id');
        });
        Schema::table('jenis_surats', function (Blueprint $table) {
            $table->renameColumn('id_jenis_surat', 'id');
        });
        Schema::table('pengajuan_surats', function (Blueprint $table) {
            $table->renameColumn('id_pengajuan_surat', 'id');
        });
        Schema::table('surats', function (Blueprint $table) {
            $table->renameColumn('id_surat', 'id');
        });
        Schema::table('template_surats', function (Blueprint $table) {
            $table->renameColumn('id_template_surat', 'id');
        });
        Schema::table('kop_surats', function (Blueprint $table) {
            $table->renameColumn('id_kop_surat', 'id');
        });
        Schema::table('tanda_tangans', function (Blueprint $table) {
            $table->renameColumn('id_tanda_tangan', 'id');
        });

        // 3. Rename Foreign Key Columns back
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('id_penduduk', 'penduduk_id');
        });
        Schema::table('pengajuan_surats', function (Blueprint $table) {
            $table->renameColumn('id_user', 'user_id');
            $table->renameColumn('id_jenis_surat', 'jenis_surat_id');
        });
        Schema::table('surats', function (Blueprint $table) {
            $table->renameColumn('id_pengajuan_surat', 'pengajuan_surat_id');
        });
        Schema::table('template_surats', function (Blueprint $table) {
            $table->renameColumn('id_jenis_surat', 'jenis_surat_id');
        });

        // 4. Create old foreign keys
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('penduduk_id')->references('id')->on('penduduks')->nullOnDelete();
        });

        Schema::table('pengajuan_surats', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('jenis_surat_id')->references('id')->on('jenis_surats')->cascadeOnDelete();
        });

        Schema::table('surats', function (Blueprint $table) {
            $table->foreign('pengajuan_surat_id')->references('id')->on('pengajuan_surats')->cascadeOnDelete();
        });

        Schema::table('template_surats', function (Blueprint $table) {
            $table->foreign('jenis_surat_id')->references('id')->on('jenis_surats')->onDelete('cascade');
        });
    }
};
