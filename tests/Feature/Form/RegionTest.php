<?php

use App\Models\User;

test('peserta mendapat daftar provinsi, urut nama dan sudah dirapikan', function () {
    $this->actingAs(User::factory()->create())
        ->getJson('/form/wilayah')
        ->assertOk()
        ->assertHeader('Cache-Control', 'max-age=86400, private')
        ->assertExactJson([
            ['code' => '34', 'name' => 'Daerah Istimewa Yogyakarta'],
            ['code' => '33', 'name' => 'Jawa Tengah'],
        ]);
});

test('kode induk menentukan tingkat: kab/kota, kecamatan, lalu desa', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/form/wilayah/33')
        ->assertExactJson([['code' => '3308', 'name' => 'Kabupaten Magelang']]);

    $this->actingAs($user)->getJson('/form/wilayah/3308')
        ->assertExactJson([['code' => '330810', 'name' => 'Mertoyudan']]);

    $this->actingAs($user)->getJson('/form/wilayah/330810')
        ->assertExactJson([
            ['code' => '3308102001', 'name' => 'Deyangan'],
            ['code' => '3308101009', 'name' => 'Sumberrejo'],
        ]);

    // Kode yang formatnya benar tetapi tidak ada: daftar kosong.
    $this->actingAs($user)->getJson('/form/wilayah/99')->assertExactJson([]);
});

test('kode induk dengan format lain tidak dikenal', function (string $code) {
    $this->actingAs(User::factory()->create())
        ->getJson("/form/wilayah/{$code}")
        ->assertNotFound();
})->with(['3', '330', '3308101009', 'ab']);

test('daftar wilayah hanya untuk peserta yang login', function () {
    $this->getJson('/form/wilayah')->assertUnauthorized();

    $this->actingAs(User::factory()->admin()->create())
        ->getJson('/form/wilayah')
        ->assertForbidden();
});
