<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationStatusLog;
use App\Models\User;

$consent = ['declaration' => true, 'consent' => true];

test('kirim tanpa kelima berkas ditolak', function () use ($consent) {
    $application = Application::factory()->filled()->create(['current_step' => 4]);

    $this->actingAs($application->user)->post('/form/kirim', $consent)
        ->assertSessionHasErrors(['documents', 'bpjs_number']);

    expect($application->fresh()->status)->toBe(ApplicationStatus::Draft);
});

test('kirim tanpa centang pernyataan dan persetujuan ditolak', function () {
    $application = Application::factory()->ready()->create();

    $this->actingAs($application->user)->post('/form/kirim', [])
        ->assertSessionHasErrors(['declaration', 'consent']);
});

test('kirim dengan data langkah 1 yang belum lengkap ditolak', function () use ($consent) {
    $application = Application::factory()->ready()->create(['birth_place' => null]);

    $this->actingAs($application->user)->post('/form/kirim', $consent)
        ->assertSessionHasErrors('birth_place');
});

test('kirim lengkap: status menunggu verifikasi dan tercatat di log', function () use ($consent) {
    $application = Application::factory()->ready()->create(['domicile_same_as_ktp' => true]);

    $this->actingAs($application->user)->post('/form/kirim', $consent)
        ->assertRedirect('/form')
        ->assertSessionHasNoErrors();

    $application->refresh();
    expect($application->status)->toBe(ApplicationStatus::Submitted)
        ->and($application->submitted_at)->not->toBeNull()
        ->and($application->consent_at)->not->toBeNull()
        ->and($application->status_changed_at)->not->toBeNull();

    // Domisili "sama dengan KTP" disalin utuh supaya data terkirim berdiri sendiri.
    foreach (Application::ADDRESS_PARTS as $part) {
        expect($application->getAttribute("domicile_{$part}"))
            ->not->toBeNull()
            ->toBe($application->getAttribute("ktp_{$part}"));
    }

    $log = ApplicationStatusLog::sole();
    expect($log->from_status)->toBe(ApplicationStatus::Draft)
        ->and($log->to_status)->toBe(ApplicationStatus::Submitted)
        ->and($log->changed_by)->toBe($application->user_id);
});

test('kirim tanpa nomor BPJS ditolak dan diarahkan ke langkah berkas', function () use ($consent) {
    $application = Application::factory()->ready()->create(['bpjs_number' => null]);

    $this->actingAs($application->user)->post('/form/kirim', $consent)
        ->assertSessionHasErrors('bpjs_number');

    expect($application->fresh()->status)->toBe(ApplicationStatus::Draft);
});

test('kirim dengan domisili berbeda menyimpan alamat domisili sendiri', function () use ($consent) {
    $application = Application::factory()->ready()->livingElsewhere()->create();

    $this->actingAs($application->user)->post('/form/kirim', $consent)->assertSessionHasNoErrors();

    $application->refresh();
    expect($application->domicile_city_code)->toBe('3471')
        ->and($application->ktp_city_code)->toBe('3308');
});

test('kirim dua kali hanya menghasilkan satu log', function () use ($consent) {
    $application = Application::factory()->ready()->create();

    $this->actingAs($application->user)->post('/form/kirim', $consent)->assertSessionHasNoErrors();
    $this->actingAs($application->user)->post('/form/kirim', $consent)->assertForbidden();

    expect(ApplicationStatusLog::count())->toBe(1);
});

test('setelah dikirim, data tidak bisa diubah (403)', function () {
    $application = Application::factory()->submitted()->create();

    $this->actingAs($application->user)->post('/form/langkah/1', ['nik' => '1'])->assertForbidden();
    $this->actingAs($application->user)->post('/form/langkah/2', [])->assertForbidden();
    $this->actingAs($application->user)->patchJson('/form/draft', ['nik' => '1'])->assertForbidden();
});

test('NIK yang sudah dipakai pendaftar lain tidak bisa dikirim', function () use ($consent) {
    $first = Application::factory()->submitted()->create();
    $second = Application::factory()->ready()->create(['nik' => $first->nik]);

    $this->actingAs($second->user)->post('/form/kirim', $consent)
        ->assertSessionHasErrors('nik');

    expect($second->fresh()->status)->toBe(ApplicationStatus::Draft);
});

test('peserta tidak bisa mengirim pendaftaran orang lain', function () use ($consent) {
    // Rute tidak menerima ID: selalu pendaftaran milik user yang login.
    $other = Application::factory()->ready()->create();
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/kirim', $consent)->assertSessionHasErrors();

    expect($other->fresh()->status)->toBe(ApplicationStatus::Draft);
});
