<?php

use Database\Seeders\RegionSampleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Tes fungsional (gaya Pest) di folder Feature memakai TestCase Laravel dan
| database bersih per tes. Tes berbasis kelas mendeklarasikan trait sendiri.
|
| Setiap tes mendapat potongan kecil data wilayah asli (RegionSampleSeeder),
| karena alamat divalidasi terhadap tabel wilayah Laravolt (K-29).
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => test()->seed(RegionSampleSeeder::class))
    ->in('Feature');
