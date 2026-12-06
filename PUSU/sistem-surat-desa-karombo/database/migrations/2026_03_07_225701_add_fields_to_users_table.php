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
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'masyarakat'])->default('masyarakat')->after('password');
            $table->foreignId('id_penduduk')->nullable()->after('role')->constrained('penduduks', 'id_penduduk')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['id_penduduk']);
            $table->dropColumn(['role', 'id_penduduk']);
        });
    }
};
