<?php

use App\Models\Application;
use App\Models\User;

function saveDraft(User $user, array $data)
{
    return test()->actingAs($user)->patchJson('/form/draft', $data);
}

test('autosave menyimpan sebagian field dan tetap ada setelah refresh', function () {
    $user = User::factory()->create();

    saveDraft($user, ['nik' => '3308 0112', 'birth_place' => '  Kab.   Magelang ', 'has_keloid' => false])
        ->assertOk()
        ->assertJsonPath('rejected', []);

    $this->actingAs($user)->get('/form')
        ->assertInertia(fn ($page) => $page
            ->where('application.data.nik', '33080112')
            ->where('application.data.birth_place', 'Kab. Magelang')
            ->where('application.data.has_keloid', false)
            ->where('application.current_step', 1));
});

test('draft yang sama terlihat dari sesi/perangkat lain', function () {
    $user = User::factory()->create();

    saveDraft($user, ['ktp_address' => "Jl. Pahlawan No. 9\nMertoyudan"])->assertOk();

    // Sesi baru: logout lalu login ulang sebagai user yang sama.
    $this->post(route('logout'));
    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password']);

    $this->get('/form')->assertInertia(fn ($page) => $page
        ->where('application.data.ktp_address', "Jl. Pahlawan No. 9\nMertoyudan"));
});

test('nilai yang salah tipe ditolak per field, field lain tetap tersimpan', function () {
    $user = User::factory()->create();

    saveDraft($user, ['nik' => '33ab', 'height_cm' => 'seratus', 'birth_place' => 'Magelang'])
        ->assertOk()
        ->assertJsonPath('rejected.nik', 'NIK hanya boleh berisi angka, maksimal 16 digit.')
        ->assertJsonStructure(['saved_at', 'rejected' => ['nik', 'height_cm']]);

    $application = $user->fresh()->application;
    expect($application->birth_place)->toBe('Magelang')
        ->and($application->nik)->toBeNull()
        ->and($application->height_cm)->toBeNull();
});

test('desimal dengan koma diterima', function () {
    $user = User::factory()->create();

    saveDraft($user, ['weight_kg' => '55,5', 'eye_minus' => '1,25'])->assertOk()->assertJsonPath('rejected', []);

    expect($user->fresh()->application->only(['weight_kg', 'eye_minus']))
        ->toBe(['weight_kg' => '55.5', 'eye_minus' => '1.25']);
});

test('NIK lengkap milik pendaftar yang sudah kirim ditolak, NIK sebagian tidak bentrok', function () {
    $other = Application::factory()->submitted()->create(['nik' => '3308011205030001']);
    $draftOther = Application::factory()->create(['nik' => '3308']);
    $user = User::factory()->create();

    saveDraft($user, ['nik' => '3308'])->assertJsonPath('rejected', []);
    saveDraft($user, ['nik' => $other->nik])->assertJsonPath('rejected.nik', 'NIK ini sudah terdaftar. Hubungi admin jika ini NIK milikmu.');

    expect($draftOther->fresh()->nik)->toBe('3308');
});

test('field di luar formulir diabaikan', function () {
    $user = User::factory()->create();

    saveDraft($user, ['status' => 'accepted', 'current_step' => 4, 'user_id' => 999])->assertOk();

    $application = $user->fresh()->application;
    expect($application->status->value)->toBe('draft')
        ->and($application->current_step)->toBe(1)
        ->and($application->user_id)->toBe($user->id);
});

test('autosave ditolak setelah pendaftaran dikirim', function () {
    $application = Application::factory()->submitted()->create();

    saveDraft($application->user, ['birth_place' => 'Jakarta'])->assertForbidden();

    expect($application->fresh()->birth_place)->not->toBe('Jakarta');
});

test('admin dan tamu tidak bisa memakai autosave peserta', function () {
    $this->patchJson('/form/draft', ['nik' => '1'])->assertUnauthorized();
    saveDraft(User::factory()->admin()->create(), ['nik' => '1'])->assertForbidden();
});
