<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'masyarakat', 'kepala_desa', 'staf_desa') NOT NULL DEFAULT 'admin'");
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE users SET role = 'admin' WHERE role = 'staf_desa'");
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'masyarakat', 'kepala_desa') NOT NULL DEFAULT 'admin'");
        }
    }
};
