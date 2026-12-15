<?php

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Database\Seeders\RegionSampleSeeder;

/**
 * @param  array<string, string>  $regions
 * @return array<string, string>
 */
function addressData(string $prefix, array $regions = RegionSampleSeeder::MAGELANG): array
{
    $address = [];

    foreach ($regions as $part => $code) {
        $address["{$prefix}_{$part}"] = $code;
    }

    return [
        ...$address,
        "{$prefix}_rt" => '3',
        "{$prefix}_rw" => '012',
        "{$prefix}_address" => ' Jl.  Pahlawan No. 9 ',
    ];
}

function personalData(array $overrides = []): array
{
    return [
        'nik' => '3308011205030001',
        'birth_place' => 'Magelang',
        'birth_date' => '2003-05-12',
        'gender' => 'L',
        'education' => 'smk',
        'school_name' => 'SMK Negeri 1 Magelang',
        ...addressData('ktp'),
        'domicile_same_as_ktp' => true,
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
        ->and($application->education->value)->toBe('smk')
        ->and($application->school_name)->toBe('SMK Negeri 1 Magelang')
        ->and($application->only(['ktp_province_code', 'ktp_city_code', 'ktp_district_code', 'ktp_village_code']))
        ->toBe(['ktp_province_code' => '33', 'ktp_city_code' => '3308', 'ktp_district_code' => '330810', 'ktp_village_code' => '3308101009'])
        // RT/RW ditulis 3 digit seperti di KTP; spasi berlebih dirapikan.
        ->and($application->only(['ktp_rt', 'ktp_rw', 'ktp_address']))
        ->toBe(['ktp_rt' => '003', 'ktp_rw' => '012', 'ktp_address' => 'Jl. Pahlawan No. 9'])
        ->and($application->domicile_village_code)->toBeNull();
});

test('alamat domisili wajib lengkap jika tidak sama dengan KTP', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/1', personalData(['domicile_same_as_ktp' => false]))
        ->assertSessionHasErrors([
            'domicile_province_code' => 'Pilih provinsi.',
            'domicile_city_code' => 'Pilih kabupaten/kota.',
            'domicile_district_code' => 'Pilih kecamatan.',
            'domicile_village_code' => 'Pilih desa/kelurahan.',
            'domicile_rt' => 'Isi RT. Tulis 0 jika tidak ada.',
            'domicile_rw' => 'Isi RW. Tulis 0 jika tidak ada.',
            'domicile_address' => 'Isi nama jalan, dusun, atau nomor rumah.',
        ]);

    $this->actingAs($user)->post('/form/langkah/1', personalData([
        'domicile_same_as_ktp' => false,
        ...addressData('domicile', RegionSampleSeeder::YOGYAKARTA),
    ]))->assertSessionHasNoErrors();

    expect($user->fresh()->application->domicile_city_code)->toBe('3471');
});

test('domisili yang sama dengan KTP mengosongkan isian domisili lama', function () {
    $application = Application::factory()->filled()->livingElsewhere()->create();

    $this->actingAs($application->user)->post('/form/langkah/1', personalData())->assertSessionHasNoErrors();

    $application->refresh();
    expect($application->domicile_same_as_ktp)->toBeTrue()
        ->and($application->domicile_province_code)->toBeNull()
        ->and($application->domicile_village_code)->toBeNull()
        ->and($application->domicile_address)->toBeNull();
});

test('wilayah yang tidak berjenjang benar atau tidak ada ditolak', function () {
    $user = User::factory()->create();

    // Kota Yogyakarta bukan bagian dari Jawa Tengah.
    $this->actingAs($user)->post('/form/langkah/1', personalData(['ktp_city_code' => '3471']))
        ->assertSessionHasErrors(['ktp_city_code' => 'Pilihan wilayah tidak valid. Pilih ulang.', 'ktp_district_code']);

    $this->actingAs($user)->post('/form/langkah/1', personalData(['ktp_village_code' => '3308109999']))
        ->assertSessionHasErrors('ktp_village_code');
});

test('RT/RW lebih dari 3 digit ditolak, 0 diterima', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/1', personalData(['ktp_rt' => '1234']))
        ->assertSessionHasErrors(['ktp_rt' => 'RT berupa angka, maksimal 3 digit.']);

    $this->actingAs($user)->post('/form/langkah/1', personalData(['ktp_rt' => '0', 'ktp_rw' => '0']))
        ->assertSessionHasNoErrors();

    expect($user->fresh()->application->only(['ktp_rt', 'ktp_rw']))->toBe(['ktp_rt' => '000', 'ktp_rw' => '000']);
});

test('asal sekolah wajib diisi', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/1', personalData(['school_name' => '  ']))
        ->assertSessionHasErrors(['school_name' => 'Isi nama sekolah atau kampus asalmu.']);
});

test('SD dan SMP bukan pilihan pendidikan terakhir', function (string $education) {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/form/langkah/1', personalData(['education' => $education]))
        ->assertSessionHasErrors('education');
})->with(['sd', 'smp']);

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

test('langkah 3 butuh kelima berkas dan nomor BPJS 13 digit', function () {
    $application = Application::factory()->filled()->create();

    $this->actingAs($application->user)->post('/form/langkah/3')
        ->assertSessionHasErrors(['documents', 'bpjs_number' => 'Isi nomor kartu BPJS Kesehatan.']);

    foreach (['ktp', 'kk', 'akta', 'bpjs', 'ijazah'] as $type) {
        ApplicationDocument::factory()->for($application)->create(['type' => $type]);
    }

    $this->actingAs($application->user)->post('/form/langkah/3', ['bpjs_number' => '0001234'])
        ->assertSessionHasErrors(['bpjs_number' => 'Nomor BPJS Kesehatan harus 13 digit angka.'])
        ->assertSessionDoesntHaveErrors('documents');

    $this->actingAs($application->user)->post('/form/langkah/3', ['bpjs_number' => '0001 2345 6789 0'])
        ->assertSessionHasNoErrors();

    $application->refresh();
    expect($application->current_step)->toBe(4)
        ->and($application->bpjs_number)->toBe('0001234567890');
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
