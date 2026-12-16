<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Peserta dengan referral tertentu dan pendaftaran berstatus $status (null = belum membuka /form). */
function referredApplicant(Referral $referral, ?ApplicationStatus $status = null): User
{
    $user = User::factory()->create(['referral_id' => $referral->id]);

    if ($status !== null) {
        $factory = Application::factory()->for($user);
        $factory = $status === ApplicationStatus::Draft ? $factory : $factory->submitted();
        $factory->create(['status' => $status]);
    }

    return $user;
}

function asAdmin(): TestCase
{
    return test()->actingAs(User::factory()->admin()->create());
}

test('halaman referral menampilkan kode, tautan, dan jumlah pendaftar per referral', function () {
    $budi = Referral::factory()->create(['name' => 'Budi Santoso', 'code' => 'BUDI01']);
    $lama = Referral::factory()->inactive()->create(['name' => 'Pameran Lama', 'code' => 'LAMA01']);
    Referral::factory()->create(['name' => 'Agus', 'code' => 'AGUS01']);

    referredApplicant($budi);
    referredApplicant($budi, ApplicationStatus::Draft);
    referredApplicant($budi, ApplicationStatus::Submitted);
    referredApplicant($budi, ApplicationStatus::Accepted);
    referredApplicant($lama, ApplicationStatus::Rejected);

    asAdmin()->get('/dashboard/referral')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/referrals/index')
            // Aktif dulu (urut nama), nonaktif di bawah.
            ->where('referrals.0.code', 'AGUS01')
            ->where('referrals.1', [
                'id' => $budi->id,
                'name' => 'Budi Santoso',
                'code' => 'BUDI01',
                'is_active' => true,
                'link' => url('/register?ref=BUDI01'),
                'users_count' => 4,
                'submitted_count' => 2,
                'accepted_count' => 1,
                'created_at' => $budi->created_at->toIso8601String(),
            ])
            ->where('referrals.2.code', 'LAMA01')
            ->where('referrals.2.is_active', false)
            ->where('referrals.2.submitted_count', 1));
});

test('admin menambah referral, kode dirapikan jadi huruf besar', function () {
    asAdmin()->post('/dashboard/referral', ['name' => '  SMK Negeri 1   Magelang ', 'code' => ' smkn 1 ', 'is_active' => 'on'])
        ->assertRedirect('/dashboard/referral')
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Referral SMKN1 ditambahkan.']);

    expect(Referral::sole())
        ->name->toBe('SMK Negeri 1 Magelang')
        ->code->toBe('SMKN1')
        ->is_active->toBeTrue();
});

test('checkbox aktif yang tidak dicentang menyimpan referral nonaktif', function () {
    asAdmin()->post('/dashboard/referral', ['name' => 'Instagram', 'code' => 'IG2026'])->assertSessionHasNoErrors();

    expect(Referral::sole()->is_active)->toBeFalse();
});

test('validasi tambah referral', function (array $data, array $errors) {
    Referral::factory()->create(['code' => 'BUDI01']);

    asAdmin()->post('/dashboard/referral', [...['name' => 'Budi', 'code' => 'BARU01'], ...$data])
        ->assertSessionHasErrors($errors);

    expect(Referral::count())->toBe(1);
})->with([
    'nama kosong' => [['name' => ' '], ['name' => 'Nama referral wajib diisi.']],
    'kode kosong' => [['code' => ''], ['code' => 'Kode wajib diisi.']],
    'kode sudah dipakai (beda huruf besar/kecil)' => [['code' => 'budi01'], ['code' => 'Kode ini sudah dipakai referral lain.']],
    'kode dengan tanda baca' => [['code' => 'BUDI-01'], ['code' => 'Kode hanya boleh huruf dan angka, 3–20 karakter.']],
    'kode terlalu pendek' => [['code' => 'AB'], ['code' => 'Kode hanya boleh huruf dan angka, 3–20 karakter.']],
]);

test('admin mengubah nama, kode, dan status aktif; kode sendiri tidak dianggap duplikat', function () {
    $referral = Referral::factory()->create(['name' => 'Budi', 'code' => 'BUDI01']);
    $user = referredApplicant($referral);

    asAdmin()->put("/dashboard/referral/{$referral->id}", ['name' => 'Budi Santoso', 'code' => 'budi01'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/dashboard/referral');

    expect($referral->fresh())
        ->name->toBe('Budi Santoso')
        ->is_active->toBeFalse();

    asAdmin()->put("/dashboard/referral/{$referral->id}", ['name' => 'Budi Santoso', 'code' => 'BUDI2026', 'is_active' => '1'])
        ->assertSessionHasNoErrors();

    // Akun yang sudah tercatat tetap terhubung walaupun kodenya berganti.
    expect($referral->fresh()->code)->toBe('BUDI2026')
        ->and($user->fresh()->referral_id)->toBe($referral->id);
});

test('referral yang belum dipakai bisa dihapus', function () {
    $referral = Referral::factory()->create(['code' => 'BUDI01']);

    asAdmin()->delete("/dashboard/referral/{$referral->id}")
        ->assertRedirect('/dashboard/referral')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Referral BUDI01 dihapus.']);

    expect(Referral::count())->toBe(0);
});

test('referral yang sudah dipakai tidak bisa dihapus', function () {
    $referral = Referral::factory()->create(['code' => 'BUDI01']);
    referredApplicant($referral);

    asAdmin()->delete("/dashboard/referral/{$referral->id}")
        ->assertRedirect('/dashboard/referral')
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => 'Referral BUDI01 masih dipakai 1 akun, jadi tidak bisa dihapus. Hapus pesertanya dulu, atau nonaktifkan saja.',
        ]);

    expect(Referral::count())->toBe(1);
});

test('peserta tidak bisa mengelola referral', function () {
    $referral = Referral::factory()->create(['code' => 'BUDI01']);
    $participant = User::factory()->for($referral)->create();

    $this->actingAs($participant)->get('/dashboard/referral')->assertRedirect('/form');
    $this->actingAs($participant)->post('/dashboard/referral', ['name' => 'Saya', 'code' => 'SAYA01'])->assertForbidden();
    $this->actingAs($participant)->put("/dashboard/referral/{$referral->id}", ['name' => 'X', 'code' => 'X01'])->assertForbidden();
    $this->actingAs($participant)->delete("/dashboard/referral/{$referral->id}")->assertForbidden();

    expect(Referral::sole()->code)->toBe('BUDI01');
});

// Ubah referral seorang pendaftar (K-37).

test('admin mengubah referral pendaftar, termasuk ke referral nonaktif, tetapi tidak bisa mengosongkan', function () {
    $budi = Referral::factory()->create(['name' => 'Budi', 'code' => 'BUDI01']);
    $lama = Referral::factory()->inactive()->create(['name' => 'Lama', 'code' => 'LAMA01']);
    $application = Application::factory()->submitted()->create();
    $url = "/dashboard/pendaftar/{$application->ulid}/referral";

    asAdmin()->patch($url, ['referral_id' => $budi->id])
        ->assertRedirect("/dashboard/pendaftar/{$application->ulid}")
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Referral diubah menjadi Budi (BUDI01).']);
    expect($application->user->fresh()->referral_id)->toBe($budi->id);

    asAdmin()->patch($url, ['referral_id' => $lama->id])->assertSessionHasNoErrors();
    expect($application->user->fresh()->referral_id)->toBe($lama->id);

    asAdmin()->patch($url, ['referral_id' => null])
        ->assertSessionHasErrors(['referral_id' => 'Referral wajib dipilih.']);
    expect($application->user->fresh()->referral_id)->toBe($lama->id);
});

test('referral yang tidak ada ditolak', function () {
    $application = Application::factory()->submitted()->create();

    asAdmin()->patch("/dashboard/pendaftar/{$application->ulid}/referral", ['referral_id' => 999])
        ->assertSessionHasErrors(['referral_id' => 'Referral tidak ditemukan.']);
});

test('peserta tidak bisa mengubah referral, termasuk miliknya sendiri', function () {
    $referral = Referral::factory()->create();
    $application = Application::factory()->submitted()->create();

    $this->actingAs($application->user)
        ->patch("/dashboard/pendaftar/{$application->ulid}/referral", ['referral_id' => $referral->id])
        ->assertForbidden();

    expect($application->user->fresh()->referral_id)->not->toBe($referral->id);
});

// Kewajiban di database (K-41).

test('database menolak akun peserta tanpa referral, akun admin boleh', function () {
    expect(User::factory()->admin()->create()->referral_id)->toBeNull();

    expect(fn () => User::factory()->create(['referral_id' => null]))->toThrow(QueryException::class);

    $user = User::factory()->create();
    expect(fn () => DB::table('users')->where('id', $user->id)->update(['referral_id' => null]))->toThrow(QueryException::class);
});

test('migrasi berhenti jika masih ada peserta tanpa referral, dan jalan setelah diisi', function () {
    $migration = require database_path('migrations/2026_12_16_090000_require_referral_for_participants.php');
    $migration->down();

    User::factory()->admin()->create();
    $users = User::factory()->count(2)->create(['referral_id' => null]);

    expect(fn () => $migration->up())->toThrow(RuntimeException::class, '2 akun peserta belum punya referral');

    User::query()->whereKey($users->modelKeys())->update(['referral_id' => Referral::factory()->create()->id]);
    $migration->up();

    expect(fn () => User::factory()->create(['referral_id' => null]))->toThrow(QueryException::class);
});

test('detail pendaftar membawa referral saat ini dan semua pilihan referral', function () {
    $budi = Referral::factory()->create(['name' => 'Budi', 'code' => 'BUDI01']);
    Referral::factory()->inactive()->create(['name' => 'Ani', 'code' => 'ANI01']);
    $application = Application::factory()->submitted()->for(User::factory()->for($budi))->create();

    asAdmin()->get("/dashboard/pendaftar/{$application->ulid}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('options.referral', ['id' => $budi->id, 'name' => 'Budi', 'code' => 'BUDI01', 'is_active' => true])
            ->has('referrals', 2)
            ->where('referrals.0.code', 'BUDI01')
            ->where('referrals.1.code', 'ANI01'));
});

// Referral di daftar pendaftar & formulir peserta.

test('daftar pendaftar bisa difilter per referral', function () {
    $budi = Referral::factory()->create(['name' => 'Budi', 'code' => 'BUDI01']);
    Application::factory()->submitted()->for(User::factory()->for($budi)->state(['name' => 'Dari Budi']))->create();
    $siti = Referral::factory()->create(['name' => 'Siti', 'code' => 'SITI02']);
    Application::factory()->submitted()->for(User::factory()->for($siti)->state(['name' => 'Dari Siti']))->create();

    $names = fn (string $query) => collect(
        asAdmin()->get('/dashboard/pendaftar?'.$query)->viewData('page')['props']['applications']['data'],
    )->map(fn (array $row) => [$row['name'], $row['referral_code']])->all();

    expect($names("referral={$budi->id}"))->toBe([['Dari Budi', 'BUDI01']])
        ->and($names('referral=999'))->toBe([])
        // Filter lama "tanpa" sudah tidak ada: diabaikan, semua pendaftar tampil.
        ->and($names('referral=tanpa'))->toHaveCount(2);

    asAdmin()->get('/dashboard/pendaftar')
        ->assertInertia(fn (Assert $page) => $page
            ->where('options.referral.0', ['value' => '', 'label' => 'Semua referral'])
            ->has('options.referral', 3)
            ->where('options.referral.1.value', (string) $budi->id)
            ->where('options.referral.2.value', (string) $siti->id));
});

test('formulir peserta menampilkan referral akun (read-only)', function () {
    $budi = Referral::factory()->create(['name' => 'Budi', 'code' => 'BUDI01']);

    $this->actingAs(User::factory()->for($budi)->create())->get('/form')
        ->assertInertia(fn (Assert $page) => $page
            ->where('options.referral', ['id' => $budi->id, 'name' => 'Budi', 'code' => 'BUDI01', 'is_active' => true]));
});

test('peserta tidak bisa mengganti referral lewat simpan draft', function () {
    $budi = Referral::factory()->create();
    $other = Referral::factory()->create();
    $user = User::factory()->for($budi)->create();
    $user->ensureApplication();

    $this->actingAs($user)->patchJson('/form/draft', ['referral_id' => $other->id, 'referral_code' => $other->code]);

    expect($user->fresh()->referral_id)->toBe($budi->id);
});
