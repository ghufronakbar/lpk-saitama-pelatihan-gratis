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

    saveDraft($user, ['ktp_address' => 'Jl. Pahlawan No. 9', 'ktp_province_code' => '33'])->assertOk();

    // Sesi baru: logout lalu login ulang sebagai user yang sama.
    $this->post(route('logout'));
    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password']);

    $this->get('/form')->assertInertia(fn ($page) => $page
        ->where('application.data.ktp_address', 'Jl. Pahlawan No. 9')
        ->where('application.data.ktp_province_code', '33')
        ->where('options.regionNames', ['33' => 'Jawa Tengah']));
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

test('autosave alamat, asal sekolah, dan nomor BPJS dirapikan', function () {
    $user = User::factory()->create();

    saveDraft($user, [
        'ktp_province_code' => '33', 'ktp_city_code' => '3308', 'ktp_rt' => '7',
        'school_name' => '  SMK   Negeri 1 ', 'bpjs_number' => '0001 2345-6789',
    ])->assertOk()->assertJsonPath('rejected', []);

    expect($user->fresh()->application->only(['ktp_province_code', 'ktp_city_code', 'ktp_rt', 'school_name', 'bpjs_number']))
        ->toBe(['ktp_province_code' => '33', 'ktp_city_code' => '3308', 'ktp_rt' => '007', 'school_name' => 'SMK Negeri 1', 'bpjs_number' => '000123456789']);
});

test('autosave menolak kode wilayah, RT, dan nomor BPJS yang salah format', function () {
    $user = User::factory()->create();

    saveDraft($user, ['ktp_city_code' => '33', 'domicile_rw' => '12a', 'bpjs_number' => '00012345678901'])
        ->assertOk()
        ->assertJsonPath('rejected.ktp_city_code', 'Pilihan wilayah tidak valid. Pilih ulang.')
        ->assertJsonPath('rejected.domicile_rw', 'RW berupa angka, maksimal 3 digit.')
        ->assertJsonPath('rejected.bpjs_number', 'Nomor BPJS Kesehatan hanya angka, maksimal 13 digit.');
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
