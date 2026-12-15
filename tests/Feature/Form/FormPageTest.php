<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;

test('membuka /form pertama kali membuat draft kosong di langkah 1', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/form')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('form/index')
            ->where('application.status', 'draft')
            ->where('application.current_step', 1)
            ->where('application.data.nik', '')
            ->where('application.data.has_keloid', null)
            ->has('documents', 5)
            ->has('options.education', 8)
            ->has('options.gender', 2)
            ->where('options.regionNames', []));

    expect($user->application)->not->toBeNull()
        ->and($user->application->status)->toBe(ApplicationStatus::Draft);
});

test('membuka /form berulang kali tidak membuat draft ganda', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/form');
    $this->actingAs($user)->get('/form');

    expect(Application::count())->toBe(1);
});

test('isian tersimpan muncul lagi dengan format input', function () {
    $application = Application::factory()->filled()->create([
        'weight_kg' => '55.0',
        'has_eye_condition' => true,
        'eye_minus' => '1.50',
    ]);

    $this->actingAs($application->user)->get('/form')
        ->assertInertia(fn ($page) => $page
            ->where('application.current_step', 3)
            ->where('application.data.nik', $application->nik)
            ->where('application.data.birth_date', $application->birth_date->toDateString())
            ->where('application.data.weight_kg', '55')
            ->where('application.data.eye_minus', '1,5')
            ->where('application.data.has_eye_condition', true));
});

test('pendaftaran yang sudah dikirim menampilkan nomor pendaftaran', function () {
    $application = Application::factory()->submitted()->create();

    $this->actingAs($application->user)->get('/form')
        ->assertInertia(fn ($page) => $page
            ->where('application.status', 'submitted')
            ->where('application.reference', $application->referenceNumber())
            ->whereNot('application.submitted_at', null));

    expect($application->referenceNumber())->toMatch('/^PG-[0-9A-Z]{8}$/');
});
