<?php

use App\Enums\DocumentType;
use App\Enums\Gender;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('detail menampilkan data, berkas versi admin, transisi, dan riwayat', function () {
    // TB/BB ditetapkan supaya IMT pasti dalam rentang (tidak ada peringatan).
    $application = Application::factory()->submitted()->create(['height_cm' => 165, 'weight_kg' => '58.0']);
    $application->statusLogs()->create(['from_status' => 'draft', 'to_status' => 'submitted', 'changed_by' => $application->user_id]);

    $this->actingAs(User::factory()->admin()->create())
        ->get("/dashboard/pendaftar/{$application->ulid}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/applications/show')
            ->where('application.id', $application->ulid)
            ->where('application.reference', $application->referenceNumber())
            ->where('application.data.nik', $application->nik)
            ->where('application.data.bpjs_number', $application->bpjs_number)
            ->where('application.data.school_name', $application->school_name)
            ->where('options.regionNames', [
                '33' => 'Jawa Tengah',
                '3308' => 'Kabupaten Magelang',
                '330810' => 'Mertoyudan',
                '3308101009' => 'Sumberrejo',
            ])
            ->where('applicant.name', $application->user->name)
            ->where('applicant.whatsapp_url', fn (string $url) => str_starts_with($url, 'https://wa.me/62'))
            ->has('documents', 5)
            ->where('documents.0.file.url', fn (string $url) => str_starts_with($url, "/dashboard/pendaftar/{$application->ulid}/berkas/ktp?v="))
            ->where('transitions', [
                ['value' => 'in_review', 'label' => 'Sedang Diproses'],
                ['value' => 'selection', 'label' => 'Seleksi'],
                ['value' => 'accepted', 'label' => 'Diterima'],
                ['value' => 'rejected', 'label' => 'Tidak Lolos'],
            ])
            ->where('warnings', [])
            ->has('logs', 1)
            ->where('logs.0.to', 'submitted')
            ->where('logs.0.by_participant', true));
});

test('draft bisa dilihat tetapi tidak punya pilihan status', function () {
    $application = Application::factory()->filled()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get("/dashboard/pendaftar/{$application->ulid}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('application.status', 'draft')
            ->where('transitions', [])
            ->where('documents.0.file', null));
});

test('peringatan otomatis: NIK tidak cocok dan IMT di luar rentang', function () {
    $application = Application::factory()->submitted()->create([
        'birth_date' => '2003-05-12',
        'gender' => Gender::Male,
        'nik' => '3308015206030001', // tanggal 52 = perempuan, lahir 12-06-03
        'height_cm' => 160,
        'weight_kg' => '90.0',
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->get("/dashboard/pendaftar/{$application->ulid}")
        ->assertInertia(fn (Assert $page) => $page->where('warnings', [
            'NIK tidak cocok dengan tanggal lahir.',
            'NIK tidak cocok dengan jenis kelamin.',
            'IMT 35,2, di luar rentang 17–30.',
        ]));
});

test('admin membuka dan mengunduh berkas dengan nama yang rapi', function () {
    Storage::fake('local');
    $application = Application::factory()->filled()
        ->for(User::factory()->state(['name' => 'Budi Santoso']))
        ->create();
    $document = ApplicationDocument::factory()->for($application)->create(['type' => DocumentType::Ktp]);
    Storage::disk('local')->put($document->path, 'isi-gambar');

    $admin = User::factory()->admin()->create();
    $url = "/dashboard/pendaftar/{$application->ulid}/berkas/ktp";

    $inline = $this->actingAs($admin)->get($url)->assertOk();
    expect($inline->headers->get('Content-Disposition'))->toBe('inline; filename=BUDI-SANTOSO-KTP.jpg')
        ->and($inline->headers->get('Content-Security-Policy'))->toStartWith('sandbox;')
        ->and($inline->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    $download = $this->actingAs($admin)->get($url.'?download=1')->assertOk();
    expect($download->headers->get('Content-Disposition'))->toBe('attachment; filename=BUDI-SANTOSO-KTP.jpg');

    $this->actingAs($admin)->get("/dashboard/pendaftar/{$application->ulid}/berkas/kk")->assertNotFound();
    $this->actingAs($admin)->get("/dashboard/pendaftar/{$application->ulid}/berkas/../../.env")->assertNotFound();
});
