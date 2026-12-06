<?php

namespace Database\Seeders;

use App\Models\KopSurat;
use App\Models\TandaTangan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            KepalaDesaSeeder::class,
            StafDesaSeeder::class,
            JenisSuratSeeder::class,
        ]);

        KopSurat::getSettings();
        TandaTangan::getSettings();
    }
}
