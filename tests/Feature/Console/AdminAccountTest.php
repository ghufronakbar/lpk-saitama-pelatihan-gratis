<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Support\Facades\Hash;

test('AdminSeeder membuat admin dari konfigurasi', function () {
    config()->set('lpk.admin', [
        'name' => 'Admin LPK',
        'email' => 'Admin@LPK.test',
        'phone' => '+62 812 0000 0000',
        'password' => 'kata-sandi-admin-panjang',
    ]);

    $this->seed(AdminSeeder::class);

    $admin = User::firstWhere('email', 'admin@lpk.test');
    expect($admin->role)->toBe(UserRole::Admin)
        ->and($admin->phone)->toBe('081200000000')
        ->and(Hash::check('kata-sandi-admin-panjang', $admin->password))->toBeTrue();
});

test('AdminSeeder bisa dijalankan ulang tanpa duplikat', function () {
    config()->set('lpk.admin', ['name' => 'Admin', 'email' => 'admin@lpk.test', 'phone' => null, 'password' => 'kata-sandi-admin-panjang']);

    $this->seed(AdminSeeder::class);
    $this->seed(AdminSeeder::class);

    expect(User::where('role', UserRole::Admin)->count())->toBe(1);
});

test('AdminSeeder menolak kata sandi pendek', function () {
    config()->set('lpk.admin', ['name' => 'Admin', 'email' => 'admin@lpk.test', 'phone' => null, 'password' => 'pendek']);

    $this->seed(AdminSeeder::class);
})->throws(RuntimeException::class, 'minimal 12 karakter');

test('app:create-admin membuat admin baru', function () {
    $this->artisan('app:create-admin')
        ->expectsQuestion('Nama admin', 'Admin Kedua')
        ->expectsQuestion('Email admin', 'kedua@lpk.test')
        ->expectsQuestion('Nomor WhatsApp admin (opsional)', '')
        ->expectsQuestion('Kata sandi (min. 12 karakter)', 'kata-sandi-admin-panjang')
        ->expectsQuestion('Ulangi kata sandi', 'kata-sandi-admin-panjang')
        ->assertSuccessful();

    expect(User::firstWhere('email', 'kedua@lpk.test')->role)->toBe(UserRole::Admin);
});

test('app:reset-password --generate mengganti kata sandi peserta via nomor HP', function () {
    $user = User::factory()->create(['phone' => '081234567890']);
    $oldHash = $user->password;

    $this->artisan('app:reset-password', ['identity' => '+6281234567890', '--generate' => true])
        ->expectsConfirmation("Atur ulang kata sandi untuk {$user->name} ({$user->email})?", 'yes')
        ->assertSuccessful();

    expect($user->refresh()->password)->not->toBe($oldHash);
});

test('app:reset-password gagal untuk akun yang tidak ada', function () {
    $this->artisan('app:reset-password', ['identity' => 'tidak-ada@example.com'])
        ->assertFailed();
});
