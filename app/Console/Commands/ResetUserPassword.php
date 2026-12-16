<?php

namespace App\Console\Commands;

use App\Providers\FortifyServiceProvider;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;

#[Signature('app:reset-password {identity : Email atau nomor WhatsApp akun} {--generate : Buat kata sandi acak dan tampilkan sekali}')]
#[Description('Atur ulang kata sandi akun (jalur cadangan jika peserta tidak bisa memakai email reset)')]
class ResetUserPassword extends Command
{
    public function handle(): int
    {
        $user = FortifyServiceProvider::findUserByIdentifier($this->argument('identity'));

        if ($user === null) {
            $this->components->error('Akun tidak ditemukan.');

            return self::FAILURE;
        }

        if (! confirm("Atur ulang kata sandi untuk {$user->name} ({$user->email})?", default: false)) {
            return self::FAILURE;
        }

        $newPassword = $this->option('generate')
            ? Str::password(12, symbols: false)
            : password(
                label: 'Kata sandi baru (min. 8 karakter)',
                required: true,
                validate: fn (string $value): ?string => mb_strlen($value) < 8 ? 'Minimal 8 karakter.' : null,
            );

        $user->forceFill([
            'password' => $newPassword,
            'remember_token' => Str::random(60),
        ])->save();

        $this->components->info('Kata sandi diperbarui. Semua perangkat yang sedang masuk otomatis keluar.');

        if ($this->option('generate')) {
            $this->line("Kata sandi baru: <comment>{$newPassword}</comment> (sampaikan langsung ke pemilik akun, jangan disimpan).");
        }

        return self::SUCCESS;
    }
}
