<?php

use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportException;

function resetLinkFor(User $user): string
{
    return (new ResetPasswordNotification(Password::createToken($user)))->toMail($user)->actionUrl;
}

test('halaman lupa kata sandi bisa dibuka', function () {
    $this->get(route('password.request'))->assertOk();
});

test('peserta bisa meminta tautan dengan email huruf apa pun', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'budi@example.com']);

    $this->post(route('password.email'), ['email' => ' BUDI@Example.com '])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('passwords.sent'));

    Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
});

test('email yang belum terdaftar diberi tahu dan tidak ada email terkirim', function () {
    Notification::fake();

    $this->post(route('password.email'), ['email' => 'tidak-ada@example.com'])
        ->assertSessionHasErrors(['email' => __('passwords.user')]);

    Notification::assertNothingSent();
});

test('isi email berbahasa Indonesia dan memuat nama, tautan, dan kontak admin', function () {
    config(['lpk.whatsapp' => '085181883503']);
    $user = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi+jepang@example.com']);

    $mail = (new ResetPasswordNotification('token-contoh'))->toMail($user);
    $html = (string) $mail->render();

    expect($mail->subject)->toBe('Atur ulang kata sandi akunmu')
        ->and($mail->actionUrl)->toBe(config('app.url').'/reset-password/token-contoh?email=budi%2Bjepang%40example.com')
        ->and($html)->toContain('Halo, Budi Santoso!')
        ->toContain('Buat kata sandi baru')
        ->toContain('berlaku 60 menit')
        ->toContain('https://wa.me/6285181883503')
        ->toContain('0851-8188-3503')
        ->toContain('apple-touch-icon.png')
        ->toContain('#15406A')
        ->not->toContain('Regards')
        ->not->toContain('@include');
});

test('tautan selalu memakai APP_URL walaupun header Host dipalsukan', function () {
    Notification::fake();
    config(['app.url' => 'https://pelatihangratis.ptsaitama.com']);
    $user = User::factory()->create();

    $this->post('http://situs-jahat.test/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo(
        $user,
        ResetPasswordNotification::class,
        fn (ResetPasswordNotification $notification) => str_starts_with(
            $notification->toMail($user)->actionUrl,
            'https://pelatihangratis.ptsaitama.com/reset-password/',
        ),
    );
});

test('tautan dari email membuka halaman kata sandi baru', function () {
    $user = User::factory()->create();

    $this->get(resetLinkFor($user))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/reset-password')
            ->where('email', $user->email)
            ->has('token'));
});

test('kata sandi bisa diganti lalu dipakai login, dan tautannya hanya sekali pakai', function () {
    $user = User::factory()->create(['remember_token' => 'token-lama']);
    $payload = [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'sandi-baru-123',
        'password_confirmation' => 'sandi-baru-123',
    ];

    $this->post(route('password.update'), $payload)
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('passwords.reset'))
        ->assertRedirect(route('login'));

    $user->refresh();
    expect(Hash::check('sandi-baru-123', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe('token-lama');

    $this->post(route('password.update'), $payload)
        ->assertSessionHasErrors(['email' => __('passwords.token')]);

    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'sandi-baru-123']);
    $this->assertAuthenticatedAs($user);
});

test('kata sandi tidak berubah jika tautan salah, kedaluwarsa, atau isian tidak valid', function (Closure $payload) {
    $user = User::factory()->create();

    [$input, $field] = $payload($user);

    $this->post(route('password.update'), [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'sandi-baru-123',
        'password_confirmation' => 'sandi-baru-123',
        ...$input,
    ])->assertSessionHasErrors($field);

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
})->with([
    'token salah' => [fn () => [['token' => 'salah'], 'email']],
    'token kedaluwarsa' => [function (User $user) {
        $token = Password::createToken($user);
        test()->travel(61)->minutes();

        return [['token' => $token], 'email'];
    }],
    'token milik akun lain' => [fn () => [['token' => Password::createToken(User::factory()->create())], 'email']],
    'kurang dari 8 karakter' => [fn () => [['password' => 'pendek', 'password_confirmation' => 'pendek'], 'password']],
    'konfirmasi berbeda' => [fn () => [['password_confirmation' => 'lain-sekali-123'], 'password']],
]);

test('permintaan kedua dalam 1 menit ditolak tanpa mengirim email lagi', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();
    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasErrors(['email' => __('passwords.throttled')]);

    Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
});

test('permintaan dibatasi 5 per menit per IP', function () {
    Notification::fake();

    foreach (range(1, 5) as $i) {
        $this->post(route('password.email'), ['email' => "orang{$i}@example.com"])
            ->assertSessionHasErrors(['email' => __('passwords.user')]);
    }

    $user = User::factory()->create();
    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasErrors(['email' => 'Terlalu banyak permintaan. Silakan coba lagi dalam 1 menit.']);

    Notification::assertNothingSent();
});

test('satu email paling banyak menerima 5 tautan per jam walaupun dari IP berbeda', function () {
    Notification::fake();
    $user = User::factory()->create();

    foreach (range(1, 6) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
            ->post(route('password.email'), ['email' => $user->email]);
        $this->travel(2)->minutes();
    }

    Notification::assertSentToTimes($user, ResetPasswordNotification::class, 5);
});

test('server email yang tidak bisa dihubungi memberi pesan jelas dan bisa langsung dicoba lagi', function () {
    Exceptions::fake();
    // Port 1 selalu menolak koneksi.
    config([
        'mail.default' => 'smtp',
        'mail.mailers.smtp.host' => '127.0.0.1',
        'mail.mailers.smtp.port' => 1,
    ]);
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect()
        ->assertSessionHasErrors(['email' => PasswordResetLinkController::SEND_FAILED]);

    Exceptions::assertReported(fn (TransportException $e) => true);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

    config(['mail.default' => 'array']);

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('passwords.sent'));
});

test('sesi di perangkat lain keluar setelah kata sandi diganti', function () {
    $user = User::factory()->create();

    // Perangkat yang sedang login.
    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password']);
    $this->get(route('form'))->assertOk();

    // Kata sandi diganti dari perangkat lain.
    User::findOrFail($user->id)->forceFill(['password' => 'sandi-baru-123'])->save();
    $this->app['auth']->forgetGuards();

    $this->get(route('form'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('mengganti kata sandi dari pengaturan tidak mengeluarkan perangkat yang dipakai', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password']);
    $this->get(route('form'))->assertOk();

    $this->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'sandi-baru-123',
        'password_confirmation' => 'sandi-baru-123',
    ])->assertSessionHasNoErrors();

    $this->app['auth']->forgetGuards();
    $this->get(route('form'))->assertOk();
});
