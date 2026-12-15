<?php

namespace App\Concerns;

use App\Models\User;
use App\Support\PhoneNumber;
use App\Support\Sanitizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Aturan validasi data akun. Input harus sudah disanitasi
 * (Sanitizer::name/email, PhoneNumber::normalize) sebelum divalidasi.
 */
trait ProfileValidationRules
{
    /**
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
        ];
    }

    /**
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'min:3', 'max:100', 'regex:'.Sanitizer::NAME_PATTERN];
    }

    /**
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email:rfc',
            'max:191',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }

    /**
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function phoneRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'regex:'.PhoneNumber::PATTERN,
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }

    /**
     * Pesan validasi khusus (bahasa Indonesia).
     *
     * @return array<string, string>
     */
    protected function profileMessages(): array
    {
        return [
            'name.regex' => 'Nama lengkap hanya boleh berisi huruf, spasi, dan tanda \' . , -',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'phone.regex' => 'Nomor WhatsApp harus nomor HP Indonesia yang valid, contoh 081234567890.',
            'phone.unique' => 'Nomor WhatsApp ini sudah terdaftar. Silakan masuk.',
        ];
    }

    /**
     * Nama atribut yang tampil di pesan validasi.
     *
     * @return array<string, string>
     */
    protected function profileAttributes(): array
    {
        return [
            'name' => 'nama lengkap',
            'email' => 'email',
            'phone' => 'nomor WhatsApp',
            'password' => 'kata sandi',
        ];
    }
}
