<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Potongan kecil data wilayah asli (kode Kepmendagri) untuk tes otomatis,
 * supaya tes tidak perlu mengisi 83 ribu desa. Data lengkap:
 * php artisan laravolt:indonesia:seed (K-29).
 */
class RegionSampleSeeder extends Seeder
{
    /** Jawa Tengah → Kabupaten Magelang → Mertoyudan → Sumberrejo. */
    public const MAGELANG = [
        'province_code' => '33',
        'city_code' => '3308',
        'district_code' => '330810',
        'village_code' => '3308101009',
    ];

    /** DI Yogyakarta → Kota Yogyakarta → Gondokusuman → Demangan. */
    public const YOGYAKARTA = [
        'province_code' => '34',
        'city_code' => '3471',
        'district_code' => '347103',
        'village_code' => '3471031001',
    ];

    public function run(): void
    {
        $prefix = config()->string('laravolt.indonesia.table_prefix');

        DB::table($prefix.'provinces')->insertOrIgnore([
            ['code' => '33', 'name' => 'JAWA TENGAH'],
            ['code' => '34', 'name' => 'DAERAH ISTIMEWA YOGYAKARTA'],
        ]);

        DB::table($prefix.'cities')->insertOrIgnore([
            ['code' => '3308', 'province_code' => '33', 'name' => 'KABUPATEN MAGELANG'],
            ['code' => '3471', 'province_code' => '34', 'name' => 'KOTA YOGYAKARTA'],
        ]);

        DB::table($prefix.'districts')->insertOrIgnore([
            ['code' => '330810', 'city_code' => '3308', 'name' => 'MERTOYUDAN'],
            ['code' => '347103', 'city_code' => '3471', 'name' => 'GONDOKUSUMAN'],
        ]);

        DB::table($prefix.'villages')->insertOrIgnore([
            ['code' => '3308101009', 'district_code' => '330810', 'name' => 'SUMBERREJO'],
            ['code' => '3308102001', 'district_code' => '330810', 'name' => 'DEYANGAN'],
            ['code' => '3471031001', 'district_code' => '347103', 'name' => 'DEMANGAN'],
        ]);
    }
}
