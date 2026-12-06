<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gunakan koneksi database khusus Admin.
     */
    protected $connection = 'mysql_admin';

    public function up(): void
    {
        if (Schema::connection($this->getConnection())->hasTable('admins')) {
            return;
        }

        Schema::connection($this->getConnection())->create('admins', function (Blueprint $table) {
            $table->id('id_admin');
            $table->string('name', 100);
            $table->string('email', 100)->unique();
            $table->string('password');
            $table->string('role', 30)->default('admin');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->getConnection())->dropIfExists('admins');
    }
};
