<?php

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;

function personalData(array $overrides = []): array
{
    return [
        'nik' => '3308011205030001',
        'birth_place' => 'Magelang',
        'birth_date' => '2003-05-12',
        'ktp_address' => 'Jl. Pahlawan No. 9, Mertoyudan',
        'domicile_same_as_ktp' => true,
        'domicile_address' => '',
        'gender' => 'L',
        'education' => 'smk',
        ...$overrides,
    ];
}

function physicalData(array $overrides = []): array
{
    return [
        'height_cm' => '168',
        'weight_kg' => '58,5',
        'has_scar_tattoo_piercing' => false,
        'scar_tattoo_piercing_note' => '',
        'has_keloid' => false,
        'has_scoliosis_xo_legs' => false,
        'has_fracture_history' => false,
        'has_eye_condition' => false,
        'eye_minus' => '',
        'eye_cylinder' => '',
        'eye_plus' => '',
        'has_serious_disease' => false,
        'has_asthma_tb' => false,
        ...$overrides,
    ];
}

test('NIK 15 digit ditolak', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from('/form')->post('/form/langkah/1', personalData(['nik' => '330801120503000']))
        ->assertRedirect('/form')
        ->assertSessionHasErrors(['nik' => 'NIK harus 16 digit angka.']);

    expect($user->fresh()->application->current_step)->toBe(1);
});

test('langkah 1 valid tersimpan dan membuka langkah 2', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/1', personalData(['nik' => '3308 0112 0503 0001']))
        ->assertRedirect('/form')
        ->assertSessionHasNoErrors();

    $application = $user->fresh()->application;
    expect($application->current_step)->toBe(2)
        ->and($application->nik)->toBe('3308011205030001')
        ->and($application->domicile_address)->toBeNull()
        ->and($application->education->value)->toBe('smk');
});

test('alamat domisili wajib jika tidak sama dengan KTP', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/1', personalData(['domicile_same_as_ktp' => false]))
        ->assertSessionHasErrors('domicile_address');
});

test('tanggal lahir di masa depan dan tempat lahir berisi angka ditolak', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/1', personalData([
        'birth_date' => now()->addDay()->toDateString(),
        'birth_place' => 'Magelang 123',
    ]))->assertSessionHasErrors(['birth_date', 'birth_place']);
});

test('keterangan luka/tato/tindik wajib jika menjawab Ya', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/2', physicalData(['has_scar_tattoo_piercing' => true]))
        ->assertSessionHasErrors(['scar_tattoo_piercing_note' => 'Karena kamu memilih "Ya", mohon tulis keterangannya.']);
});

test('keterangan skoliosis/kaki X-O wajib jika menjawab Ya', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/2', physicalData(['has_scoliosis_xo_legs' => true]))
        ->assertSessionHasErrors('scoliosis_xo_legs_note');
});

test('pertanyaan Ya/Tidak yang belum dijawab ditolak', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/2', physicalData(['has_keloid' => null]))
        ->assertSessionHasErrors(['has_keloid' => 'Pilih Ya atau Tidak.']);
});

test('kondisi mata Ya wajib minimal satu nilai, kelipatan 0,25', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/2', physicalData(['has_eye_condition' => true]))
        ->assertSessionHasErrors(['has_eye_condition' => 'Isi minimal salah satu: minus, silinder, atau plus.']);

    $this->actingAs($user)->post('/form/langkah/2', physicalData(['has_eye_condition' => true, 'eye_minus' => '1,3']))
        ->assertSessionHasErrors('eye_minus');
});

test('langkah 2 valid: keterangan "Tidak" dibuang, nilai mata kosong jadi 0', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/2', physicalData([
        'has_keloid' => false,
        'keloid_note' => 'sisa ketikan',
        'has_fracture_history' => true,
        'fracture_history_note' => 'Patah tangan kiri 2015, sudah sembuh',
        'has_eye_condition' => true,
        'eye_minus' => '1,25',
    ]))->assertSessionHasNoErrors();

    $application = $user->fresh()->application;
    expect($application->current_step)->toBe(3)
        ->and($application->weight_kg)->toBe('58.5')
        ->and($application->keloid_note)->toBeNull()
        ->and($application->fracture_history_note)->toBe('Patah tangan kiri 2015, sudah sembuh')
        ->and($application->eye_minus)->toBe('1.25')
        ->and($application->eye_cylinder)->toBe('0.00')
        ->and($application->eye_plus)->toBe('0.00');
});

test('tidak menjawab kondisi mata "Ya" mengosongkan nilai mata', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/2', physicalData(['eye_minus' => '2']))->assertSessionHasNoErrors();

    expect($user->fresh()->application->eye_minus)->toBeNull();
});

test('langkah 3 butuh kelima berkas', function () {
    $application = Application::factory()->filled()->create();

    $this->actingAs($application->user)->post('/form/langkah/3')
        ->assertSessionHasErrors('documents');

    foreach (['ktp', 'kk', 'akta', 'bpjs', 'ijazah'] as $type) {
        ApplicationDocument::factory()->for($application)->create(['type' => $type]);
    }

    $this->actingAs($application->user)->post('/form/langkah/3')->assertSessionHasNoErrors();
    expect($application->fresh()->current_step)->toBe(4);
});

test('kembali ke langkah sebelumnya tidak menurunkan langkah terjauh', function () {
    $application = Application::factory()->filled()->create(['current_step' => 3]);

    $this->actingAs($application->user)->post('/form/langkah/1', personalData())->assertSessionHasNoErrors();

    expect($application->fresh()->current_step)->toBe(3);
});

test('langkah di luar 1–3 tidak ada', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/4')->assertNotFound();
    $this->actingAs($user)->post('/form/langkah/0')->assertNotFound();
});
