<?php

use App\Actions\Fortify\CreateNewUser;
use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Referral;
use App\Models\User;
use App\Support\ReferralCode;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

function registrationData(array $overrides = []): array
{
    return [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'phone' => '081234567890',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
        'referral_code' => 'UJI001',
        ...$overrides,
    ];
}

beforeEach(function () {
    RateLimiter::clear('register:127.0.0.1');
    Referral::factory()->create(['code' => 'UJI001']);
});

test('halaman register bisa dibuka', function () {
    $this->get(route('register'))->assertOk();
});

test('peserta baru bisa mendaftar lalu diarahkan ke formulir', function () {
    $response = $this->post(route('register.store'), registrationData());

    $this->assertAuthenticated();
    $response->assertRedirect(route('form', absolute: false));

    $user = User::firstWhere('email', 'budi@example.com');
    expect($user->role)->toBe(UserRole::Participant)
        ->and($user->phone)->toBe('081234567890')
        // Langsung punya pendaftaran: muncul di dashboard walaupun /form belum dibuka (K-49).
        ->and($user->application?->status)->toBe(ApplicationStatus::Draft);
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

test('peserta tidak bisa mengisi referral_id langsung', function () {
    $referral = Referral::factory()->create();

    $this->post(route('register.store'), registrationData(['referral_id' => $referral->id]));

    expect(User::first()->referral->code)->toBe('UJI001');
});

// Referral (K-34 s.d. K-36 dan K-41, docs/teknis/modul/06-referral.md).

test('kode referral wajib: kosong ditolak, akun tidak dibuat', function (?string $code) {
    $this->post(route('register.store'), registrationData(['referral_code' => $code]))
        ->assertSessionHasErrors(['referral_code' => CreateNewUser::REFERRAL_REQUIRED]);

    $this->assertGuest();
    expect(User::count())->toBe(0);
})->with(['kosong' => [''], 'spasi' => ['   '], 'tidak dikirim' => [null]]);

test('kode referral yang valid mencatat referral, huruf kecil dan spasi dirapikan', function () {
    $referral = Referral::factory()->create(['code' => 'BUDI01']);

    $this->post(route('register.store'), registrationData(['referral_code' => ' budi 01 ']))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/form');

    expect(User::first()->referral_id)->toBe($referral->id);
});

test('kode referral salah atau nonaktif ditolak, akun tidak dibuat', function (string $code) {
    Referral::factory()->create(['code' => 'BUDI01']);
    Referral::factory()->inactive()->create(['code' => 'LAMA01']);

    $this->post(route('register.store'), registrationData(['referral_code' => $code]))
        ->assertSessionHasErrors(['referral_code' => CreateNewUser::REFERRAL_INVALID]);

    $this->assertGuest();
    expect(User::count())->toBe(0);
})->with([
    'tidak ada' => ['BUDI02'],
    'nonaktif' => ['LAMA01'],
    'karakter aneh' => ["BUDI01' OR 1=1"],
    'terlalu panjang' => [str_repeat('A', 21)],
]);

test('tautan referral mengisi kode di halaman register, juga setelah lewat landing page', function () {
    $this->get('/?ref=budi01')->assertOk();

    $this->get(route('register'))
        ->assertInertia(fn (Assert $page) => $page->component('auth/register')->where('referralCode', 'BUDI01'));

    // Tautan langsung ke /register menimpa kode sebelumnya.
    $this->get(route('register', ['ref' => 'siti02']))
        ->assertInertia(fn (Assert $page) => $page->where('referralCode', 'SITI02'));
});

test('tanpa tautan atau dengan kode berbentuk tidak valid, kolom referral kosong', function () {
    $this->get(route('register'))
        ->assertInertia(fn (Assert $page) => $page->where('referralCode', ''));

    $this->get(route('register', ['ref' => '<script>']))
        ->assertInertia(fn (Assert $page) => $page->where('referralCode', ''));
});

test('kolom referral terkunci hanya jika URL /register membawa ?ref= berisi kode', function (string $query, string $code, bool $locked) {
    $this->get('/register'.$query)
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/register')
            ->where('referralCode', $code)
            ->where('referralLocked', $locked));
})->with([
    'berisi kode' => ['?ref=MSLMN02', 'MSLMN02', true],
    'huruf kecil' => ['?ref=mslmn02', 'MSLMN02', true],
    'tanpa query' => ['', '', false],
    '?ref' => ['?ref', '', false],
    '?ref=' => ['?ref=', '', false],
    'spasi' => ['?ref=%20%20', '', false],
    'bentuk tidak valid' => ['?ref=%3Cscript%3E', '', false],
    'array' => ['?ref[]=MSLMN02', '', false],
]);

test('kode yang tersimpan dari tautan sebelumnya tetap terisi tetapi tidak terkunci', function (string $url) {
    $this->get('/?ref=BUDI01');

    $this->get($url)
        ->assertInertia(fn (Assert $page) => $page
            ->where('referralCode', 'BUDI01')
            ->where('referralLocked', false));
})->with(['/register', '/register?ref', '/register?ref=']);

test('kode dari tautan dilupakan setelah akun dibuat', function () {
    Referral::factory()->create(['code' => 'BUDI01']);

    $this->get('/?ref=BUDI01');
    $this->post(route('register.store'), registrationData(['referral_code' => 'BUDI01']))->assertSessionHasNoErrors();

    expect(session()->has(ReferralCode::SESSION_KEY))->toBeFalse();
});

test('user yang sudah login tidak menyimpan kode dari tautan', function () {
    $this->actingAs(User::factory()->create())->get('/?ref=BUDI01');

    expect(session()->has(ReferralCode::SESSION_KEY))->toBeFalse();
});
