<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('peserta melihat data akun secara read-only', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/profile')
            ->where('canEditProfile', false)
            ->has('contactWhatsApp'));
});

test('peserta tidak bisa mengubah nama atau email', function () {
    $user = User::factory()->create(['name' => 'Nama Asli', 'email' => 'asli@example.com']);

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'Nama Palsu', 'email' => 'palsu@example.com'])
        ->assertForbidden();

    expect($user->refresh()->only(['name', 'email']))
        ->toBe(['name' => 'Nama Asli', 'email' => 'asli@example.com']);
});

test('admin bisa mengubah profilnya, email disimpan lowercase', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('profile.update'), ['name' => '  Admin   Baru ', 'email' => 'Admin.Baru@Example.com'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($admin->refresh()->only(['name', 'email']))
        ->toBe(['name' => 'Admin Baru', 'email' => 'admin.baru@example.com']);
});

test('fitur hapus akun tidak tersedia', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->delete('/settings/profile')->assertMethodNotAllowed();

    expect(User::find($user->id))->not->toBeNull();
});

test('kata sandi bisa diganti', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('security.edit'));

    expect(Hash::check('kata-sandi-baru', $user->refresh()->password))->toBeTrue();
});

test('kata sandi lama harus benar untuk menggantinya', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'salah',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])
        ->assertSessionHasErrors('current_password');
});

test('halaman kata sandi bisa dibuka tanpa konfirmasi ulang', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('settings/security')->has('passwordRules'));
});
