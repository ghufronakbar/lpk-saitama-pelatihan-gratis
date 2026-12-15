<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\PhoneNumber;
use App\Support\Sanitizer;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Membuat / memperbarui 1 akun admin dari config('lpk.admin'), yaitu .env:
 * ADMIN_NAME, ADMIN_EMAIL, ADMIN_PHONE, ADMIN_PASSWORD.
 */
class AdminSeeder extends Seeder
{
    public const MIN_PASSWORD_LENGTH = 12;

    public function run(): void
    {
        $email = Sanitizer::email((string) config('lpk.admin.email'));
        $password = (string) config('lpk.admin.password');
        $phone = PhoneNumber::normalize((string) config('lpk.admin.phone'));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('ADMIN_EMAIL di .env kosong atau tidak valid.');
        }

        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new RuntimeException('ADMIN_PASSWORD di .env minimal '.self::MIN_PASSWORD_LENGTH.' karakter.');
        }

        $admin = User::firstOrNew(['email' => $email]);
        $admin->fill([
            'name' => Sanitizer::name((string) config('lpk.admin.name')),
            'phone' => PhoneNumber::isValid($phone) ? $phone : null,
            'password' => $password,
        ]);
        $admin->role = UserRole::Admin;
        $admin->email_verified_at ??= now();
        $admin->save();

        $this->command?->info("Admin siap: {$admin->email}");
    }
}
