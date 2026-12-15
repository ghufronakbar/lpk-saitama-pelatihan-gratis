<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

function registrationData(array $overrides = []): array
{
    return [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'phone' => '081234567890',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
        ...$overrides,
    ];
}

beforeEach(fn () => RateLimiter::clear('register:127.0.0.1'));

test('halaman register bisa dibuka', function () {
    $this->get(route('register'))->assertOk();
});

test('peserta baru bisa mendaftar lalu diarahkan ke formulir', function () {
    $response = $this->post(route('register.store'), registrationData());

    $this->assertAuthenticated();
    $response->assertRedirect(route('form', absolute: false));

    $user = User::firstWhere('email', 'budi@example.com');
    expect($user->role)->toBe(UserRole::Participant)
        ->and($user->phone)->toBe('081234567890');
});

test('nomor HP dinormalisasi ke format 08…', function () {
    $this->post(route('register.store'), registrationData(['phone' => '+62 812-3456-7890']));

    expect(User::first()->phone)->toBe('081234567890');
});

test('email disimpan lowercase dan nama dirapikan', function () {
    $this->post(route('register.store'), registrationData([
        'name' => '  Budi    Santoso ',
        'email' => ' Budi@Example.COM ',
    ]));

    $user = User::first();
    expect($user->email)->toBe('budi@example.com')
        ->and($user->name)->toBe('Budi Santoso');
});

test('nomor yang sama dalam format lain ditolak', function () {
    User::factory()->create(['phone' => '081234567890']);

    $this->post(route('register.store'), registrationData(['phone' => '6281234567890']))
        ->assertSessionHasErrors(['phone' => 'Nomor WhatsApp ini sudah terdaftar. Silakan masuk.']);

    $this->assertGuest();
});

test('email yang sama dengan huruf berbeda ditolak', function () {
    User::factory()->create(['email' => 'budi@example.com']);

    $this->post(route('register.store'), registrationData(['email' => 'BUDI@example.com']))
        ->assertSessionHasErrors('email');
});

test('nomor yang bukan HP Indonesia ditolak', function (string $phone) {
    $this->post(route('register.store'), registrationData(['phone' => $phone]))
        ->assertSessionHasErrors('phone');
})->with(['0274123456', '0812345', '+1 555 123 4567', 'bukan-nomor']);

test('nama dengan karakter aneh ditolak', function () {
    $this->post(route('register.store'), registrationData(['name' => 'Budi <script>']))
        ->assertSessionHasErrors('name');
});

test('kata sandi minimal 8 karakter dan harus dikonfirmasi', function () {
    $this->post(route('register.store'), registrationData(['password' => 'pendek', 'password_confirmation' => 'pendek']))
        ->assertSessionHasErrors('password');

    $this->post(route('register.store'), registrationData(['password_confirmation' => 'berbeda123']))
        ->assertSessionHasErrors('password');
});

test('peserta tidak bisa mendaftarkan dirinya sebagai admin', function () {
    $this->post(route('register.store'), registrationData(['role' => 'admin']));

    expect(User::first()->role)->toBe(UserRole::Participant);
});

test('register dibatasi 5 kali per menit per IP', function () {
    foreach (range(1, 5) as $i) {
        $this->post(route('register.store'), registrationData(['email' => "x{$i}@example.com", 'phone' => 'salah']));
    }

    $this->post(route('register.store'), registrationData())
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});
