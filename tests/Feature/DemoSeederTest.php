<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Referral;
use App\Models\SelectionSchedule;
use App\Models\User;
use App\Presenters\ApplicationPresenter;
use App\Support\ApplicationRules;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

test('DemoSeeder membuat 50 pendaftar beserta berkas, dan bisa dijalankan ulang', function () {
    Storage::fake('local');
    User::factory()->admin()->create();

    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(User::query()->where('email', 'like', '%@demo.test')->count())->toBe(50)
        ->and(Application::query()->where('status', ApplicationStatus::Draft)->count())->toBe(12)
        ->and(Application::query()->where('status', '!=', ApplicationStatus::Draft)->count())->toBe(38)
        // Jadwal seleksi demo tidak dobel; semua pendaftar berstatus Seleksi punya jadwal.
        ->and(SelectionSchedule::query()->count())->toBe(3)
        ->and(Application::query()->where('status', ApplicationStatus::Selection)->whereNotNull('selection_schedule_id')->count())->toBe(4)
        // Referral demo dipakai ulang (tidak dobel), semua pendaftar punya referral.
        ->and(Referral::query()->where('code', 'like', 'DEMO%')->count())->toBe(5)
        ->and(User::query()->where('email', 'like', '%@demo.test')->whereNotNull('referral_id')->count())->toBe(50);

    // Yang sudah kirim lolos validasi yang sama dengan tombol "Kirim" (termasuk
    // wilayah berjenjang dan nomor BPJS), punya kelima berkas, dan file-nya ada di disk.
    Application::query()->where('status', '!=', ApplicationStatus::Draft)->each(function (Application $application) {
        $data = ApplicationPresenter::validationData($application);
        $validator = Validator::make($data, [
            ...ApplicationRules::personal($application, $data),
            ...ApplicationRules::physical($data),
            ...ApplicationRules::documents(),
        ]);

        expect($validator->errors()->all())->toBe([])
            ->and($application->hasAllDocuments())->toBeTrue();
    });
    ApplicationDocument::query()->each(
        fn (ApplicationDocument $document) => Storage::disk('local')->assertExists($document->path),
    );

    // Hanya file milik demo terbaru yang tersisa.
    expect(count(Storage::disk('local')->allFiles('berkas')))->toBe(ApplicationDocument::query()->count());
});

test('DemoSeeder meminta data wilayah diisi dulu', function () {
    foreach (['villages', 'districts', 'cities', 'provinces'] as $table) {
        DB::table('indonesia_'.$table)->delete();
    }

    expect(fn () => app(DemoSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'php artisan laravolt:indonesia:seed');
});

test('DemoSeeder menolak berjalan di production', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(DemoSeeder::class)->run())->toThrow(RuntimeException::class);
    expect(User::query()->count())->toBe(0);
});
