<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Storage;

test('DemoSeeder membuat 50 pendaftar beserta berkas, dan bisa dijalankan ulang', function () {
    Storage::fake('local');
    User::factory()->admin()->create();

    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(User::query()->where('email', 'like', '%@demo.test')->count())->toBe(50)
        ->and(Application::query()->where('status', ApplicationStatus::Draft)->count())->toBe(12)
        ->and(Application::query()->where('status', '!=', ApplicationStatus::Draft)->count())->toBe(38);

    // Yang sudah kirim punya kelima berkas, dan semua file benar-benar ada di disk.
    Application::query()->where('status', '!=', ApplicationStatus::Draft)->each(
        fn (Application $application) => expect($application->hasAllDocuments())->toBeTrue(),
    );
    ApplicationDocument::query()->each(
        fn (ApplicationDocument $document) => Storage::disk('local')->assertExists($document->path),
    );

    // Hanya file milik demo terbaru yang tersisa.
    expect(count(Storage::disk('local')->allFiles('berkas')))->toBe(ApplicationDocument::query()->count());
});

test('DemoSeeder menolak berjalan di production', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(DemoSeeder::class)->run())->toThrow(RuntimeException::class);
    expect(User::query()->count())->toBe(0);
});
