<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\PhoneNumber;
use App\Support\Sanitizer;
use Database\Seeders\AdminSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('app:create-admin')]
#[Description('Buat akun admin baru secara interaktif')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $name = Sanitizer::name(text(
            label: 'Nama admin',
            default: 'Admin LPK Saitama',
            required: true,
        ));

        $email = Sanitizer::email(text(
            label: 'Email admin',
            required: true,
            validate: function (string $value): ?string {
                $value = Sanitizer::email($value);

                return match (true) {
                    ! filter_var($value, FILTER_VALIDATE_EMAIL) => 'Format email tidak valid.',
                    User::where('email', $value)->exists() => 'Email sudah dipakai akun lain.',
                    default => null,
                };
            },
        ));

        $phone = PhoneNumber::normalize(text(
            label: 'Nomor WhatsApp admin (opsional)',
            validate: function (string $value): ?string {
                if (trim($value) === '') {
                    return null;
                }

                $value = PhoneNumber::normalize($value);

                return match (true) {
                    ! PhoneNumber::isValid($value) => 'Nomor HP tidak valid (contoh 081234567890).',
                    User::where('phone', $value)->exists() => 'Nomor sudah dipakai akun lain.',
                    default => null,
                };
            },
        ));

        $password = password(
            label: 'Kata sandi (min. '.AdminSeeder::MIN_PASSWORD_LENGTH.' karakter)',
            required: true,
            validate: fn (string $value): ?string => mb_strlen($value) < AdminSeeder::MIN_PASSWORD_LENGTH
                ? 'Minimal '.AdminSeeder::MIN_PASSWORD_LENGTH.' karakter.'
                : null,
        );

        password(
            label: 'Ulangi kata sandi',
            required: true,
            validate: fn (string $value): ?string => $value !== $password ? 'Kata sandi tidak sama.' : null,
        );

        $admin = new User([
            'name' => $name,
            'email' => $email,
            'phone' => $phone !== '' ? $phone : null,
            'password' => $password,
        ]);
        $admin->role = UserRole::Admin;
        $admin->email_verified_at = now();
        $admin->save();

        $this->components->info("Admin dibuat: {$admin->email}");

        return self::SUCCESS;
    }
}
