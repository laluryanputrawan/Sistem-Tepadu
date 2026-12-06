<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Pastikan akun Admin tidak tersimpan di tabel users database utama.
        DB::table('users')->where('role', 'admin')->delete();
    }

    public function down(): void
    {
        // Tidak memulihkan akun admin ke database utama.
    }
};
