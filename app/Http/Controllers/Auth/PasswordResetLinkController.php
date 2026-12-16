<?php

namespace App\Http\Controllers\Auth;

use App\Support\Sanitizer;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController as FortifyPasswordResetLinkController;
use Laravel\Fortify\Http\Requests\SendPasswordResetLinkRequest;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Menggantikan controller Fortify (di-bind di FortifyServiceProvider) untuk menambah
 * batas permintaan dan pesan yang jelas saat server email bermasalah.
 * Lihat docs/teknis/modul/02-auth.md.
 */
class PasswordResetLinkController extends FortifyPasswordResetLinkController
{
    /** Maksimal permintaan per menit per IP. */
    private const MAX_PER_MINUTE_PER_IP = 5;

    /** Maksimal permintaan per jam per email, agar kotak masuk peserta tidak bisa dibanjiri. */
    private const MAX_PER_HOUR_PER_EMAIL = 5;

    public const SEND_FAILED = 'Email gagal dikirim karena gangguan di server kami. Coba lagi beberapa menit lagi, atau hubungi admin lewat WhatsApp.';

    public function store(SendPasswordResetLinkRequest $request): Responsable
    {
        $email = Sanitizer::email($request->string('email')->toString());

        $this->ensureIsNotRateLimited($email, (string) $request->ip());

        try {
            return parent::store($request);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            // Tautannya tidak pernah sampai, jadi peserta boleh langsung mencoba lagi
            // tanpa terkena jeda 1 menit dari config('auth.passwords.users.throttle').
            $user = Password::getUser(['email' => $email]);

            if ($user !== null) {
                Password::deleteToken($user);
            }

            throw ValidationException::withMessages(['email' => self::SEND_FAILED]);
        }
    }

    private function ensureIsNotRateLimited(string $email, string $ip): void
    {
        $limits = [
            ['password-reset-link:ip:'.$ip, self::MAX_PER_MINUTE_PER_IP, 60],
            ['password-reset-link:email:'.sha1($email), self::MAX_PER_HOUR_PER_EMAIL, 3600],
        ];

        foreach ($limits as [$key, $maxAttempts]) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

                throw ValidationException::withMessages([
                    'email' => "Terlalu banyak permintaan. Silakan coba lagi dalam {$minutes} menit.",
                ]);
            }
        }

        foreach ($limits as [$key, , $decaySeconds]) {
            RateLimiter::hit($key, $decaySeconds);
        }
    }
}
