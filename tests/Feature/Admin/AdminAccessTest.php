<?php

use App\Models\Application;
use App\Models\User;

dataset('admin pages', [
    '/dashboard',
    '/dashboard/pendaftar',
    '/dashboard/pendaftar/export',
    '/dashboard/referral',
    '/dashboard/seleksi',
]);

test('tamu diarahkan ke login', function (string $url) {
    $this->get($url)->assertRedirect('/login');
})->with('admin pages');

test('peserta yang membuka halaman admin diarahkan ke formulir', function (string $url) {
    $this->actingAs(User::factory()->create())->get($url)->assertRedirect('/form');
})->with('admin pages');

test('peserta tidak bisa membuka detail, berkas, atau mengubah status pendaftar lain', function () {
    $application = Application::factory()->submitted()->create();
    $participant = User::factory()->create();

    $this->actingAs($participant)->get("/dashboard/pendaftar/{$application->ulid}")->assertRedirect('/form');
    $this->actingAs($participant)->get("/dashboard/pendaftar/{$application->ulid}/berkas/ktp")->assertRedirect('/form');
    $this->actingAs($participant)
        ->patch("/dashboard/pendaftar/{$application->ulid}/status", ['status' => 'accepted'])
        ->assertForbidden();

    expect($application->fresh()->statusLogs()->count())->toBe(0);
});

test('admin bisa membuka semua halaman admin', function (string $url) {
    $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
})->with(['/dashboard', '/dashboard/pendaftar', '/dashboard/referral', '/dashboard/seleksi']);

test('detail memakai ULID, bukan ID berurutan', function () {
    $application = Application::factory()->submitted()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get("/dashboard/pendaftar/{$application->ulid}")->assertOk();
    $this->actingAs($admin)->get("/dashboard/pendaftar/{$application->id}")->assertNotFound();
});
