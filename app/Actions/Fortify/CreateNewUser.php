<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Support\PhoneNumber;
use App\Support\Sanitizer;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /** Maksimal percobaan register per menit per IP. */
    private const MAX_ATTEMPTS_PER_MINUTE = 5;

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
        ];

        Validator::make($input, [
            ...$this->profileRules(),
            'phone' => $this->phoneRules(),
            'password' => $this->passwordRules(),
        ], $this->profileMessages(), $this->profileAttributes())->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'password' => $input['password'],
        ]);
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
