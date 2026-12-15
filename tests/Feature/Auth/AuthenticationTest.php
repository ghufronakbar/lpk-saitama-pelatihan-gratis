<?php

use App\Models\User;

test('halaman login bisa dibuka', function () {
    $this->get(route('login'))->assertOk();
});

test('peserta bisa login dengan email (huruf apa pun)', function () {
    $user = User::factory()->create(['email' => 'budi@example.com']);

    $this->post(route('login.store'), ['login' => 'BUDI@Example.com', 'password' => 'password'])
        ->assertRedirect(route('form', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('peserta bisa login dengan nomor HP format apa pun', function (string $login) {
    $user = User::factory()->create(['phone' => '081234567890']);

    $this->post(route('login.store'), ['login' => $login, 'password' => 'password'])
        ->assertRedirect(route('form', absolute: false));

    $this->assertAuthenticatedAs($user);
})->with(['081234567890', '+62 812-3456-7890', '6281234567890', '81234567890']);

test('admin diarahkan ke dashboard setelah login', function () {
    $admin = User::factory()->admin()->create();

    $this->post(route('login.store'), ['login' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));
});

test('kata sandi salah ditolak dengan pesan umum', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'salah-sekali'])
        ->assertSessionHasErrors(['login' => 'Email/nomor WhatsApp atau kata sandi salah.']);

    $this->assertGuest();
});

test('akun yang tidak ada mendapat pesan yang sama', function () {
    $this->post(route('login.store'), ['login' => '089999999999', 'password' => 'password'])
        ->assertSessionHasErrors(['login' => 'Email/nomor WhatsApp atau kata sandi salah.']);
});

test('user bisa logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('logout'))->assertRedirect(route('home'));

    $this->assertGuest();
});

test('percobaan login ke-6 dalam semenit kena throttle, lintas format nomor', function () {
    $user = User::factory()->create(['phone' => '081234567890']);
    $formats = ['081234567890', '+6281234567890', '6281234567890', '81234567890', '0812-3456-7890'];

    foreach ($formats as $login) {
        $this->post(route('login.store'), ['login' => $login, 'password' => 'salah-sekali']);
    }

    $this->post(route('login.store'), ['login' => '081234567890', 'password' => 'password'])
        ->assertTooManyRequests();

    $this->assertGuest();
});

test('user yang sudah login diarahkan dari halaman login ke halaman perannya', function () {
    $this->actingAs(User::factory()->create())->get(route('login'))
        ->assertRedirect('/form');

    $this->actingAs(User::factory()->admin()->create())->get(route('register'))
        ->assertRedirect('/dashboard');
});
