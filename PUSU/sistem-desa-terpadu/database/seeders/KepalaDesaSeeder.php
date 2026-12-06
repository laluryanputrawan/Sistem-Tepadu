<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KepalaDesaSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'kades@desa.com'],
            [
                'name'     => 'Kepala Desa Karombo',
                'password' => Hash::make('password123'),
                'role'     => 'kepala_desa',
            ]
        );
    }
}
