<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StafDesaSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'stafdesa@desa.com'],
            [
                'name'     => 'Staf Desa Karombo',
                'password' => Hash::make('password123'),
                'role'     => 'staf_desa',
            ]
        );
    }
}
