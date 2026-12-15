<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Laravolt\Indonesia\Seeds\DatabaseSeeder as RegionSeeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Data wilayah untuk dropdown alamat (K-29). Aman diulang: upsert per kode.
        $this->call(RegionSeeder::class);
        $this->call(AdminSeeder::class);

        // Pendaftar palsu hanya untuk lokal, dijalankan terpisah:
        // php artisan db:seed --class=DemoSeeder
    }
}
