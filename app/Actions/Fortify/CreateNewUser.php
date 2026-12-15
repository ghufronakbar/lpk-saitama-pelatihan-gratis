<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Referral;
use App\Models\User;
use App\Support\PhoneNumber;
use App\Support\ReferralCode;
use App\Support\Sanitizer;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /** Maksimal percobaan register per menit per IP. */
    private const MAX_ATTEMPTS_PER_MINUTE = 5;

    public const REFERRAL_INVALID = 'Kode referral tidak ditemukan atau sudah tidak berlaku. Periksa lagi, atau kosongkan jika tidak punya kode.';

    /**
     * Sanitasi, validasi, lalu buat akun peserta baru.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        $this->ensureIsNotRateLimited();

        // Sanitasi SEBELUM validasi, agar "628…" dan "08…" dianggap sama oleh aturan unique.
        $input = [
            ...$input,
            'name' => Sanitizer::name(is_string($input['name'] ?? null) ? $input['name'] : null),
            'email' => Sanitizer::email(is_string($input['email'] ?? null) ? $input['email'] : null),
            'phone' => PhoneNumber::normalize(is_string($input['phone'] ?? null) ? $input['phone'] : null),
            // Opsional (K-35): kosong = tanpa referral, diisi = harus kode aktif.
            'referral_code' => ReferralCode::normalize($input['referral_code'] ?? null) ?: null,
        ];

        Validator::make($input, [
            ...$this->profileRules(),
            'phone' => $this->phoneRules(),
            'password' => $this->passwordRules(),
            'referral_code' => [
                'nullable',
                'string',
                'regex:'.ReferralCode::PATTERN,
                Rule::exists(Referral::class, 'code')->where('is_active', true),
            ],
        ], [
            ...$this->profileMessages(),
            'referral_code.regex' => self::REFERRAL_INVALID,
            'referral_code.exists' => self::REFERRAL_INVALID,
        ], $this->profileAttributes())->validate();

        $user = new User([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'password' => $input['password'],
        ]);

        $user->referral_id = $input['referral_code'] === null
            ? null
            : Referral::query()->where('code', $input['referral_code'])->value('id');

        $user->save();

        // Kode dari tautan ?ref= sudah terpakai.
        if (request()->hasSession()) {
            request()->session()->forget(ReferralCode::SESSION_KEY);
        }

        return $user;
    }

    private function ensureIsNotRateLimited(): void
    {
        $key = 'register:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS_PER_MINUTE)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        RateLimiter::hit($key, 60);
    }
}
