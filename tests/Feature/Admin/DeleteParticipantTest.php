<?php

use App\Enums\ApplicationStatus;
use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationStatusLog;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

// Hapus peserta (K-49).

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

/** Tulis file untuk berkas KTP pendaftaran ini, di folder yang sama dengan hasil DocumentStorage::store. */
function storedDocument(Filesystem $disk, Application $application): ApplicationDocument
{
    $document = $application->documents()->where('type', DocumentType::Ktp)->firstOrFail();
    $document->update(['path' => "berkas/{$application->ulid}/ktp-uji.jpg"]);
    $disk->put($document->path, 'isi');

    return $document;
}

test('admin menghapus peserta beserta akun, pendaftaran, riwayat, dan berkasnya', function () {
    $disk = Storage::fake('local');
    $application = Application::factory()->submitted()->create(['status' => ApplicationStatus::Accepted]);
    $user = $application->user;
    $document = storedDocument($disk, $application);
    // File sisa yang tidak tercatat di database ikut terhapus bersama foldernya.
    $disk->put("berkas/{$application->ulid}/sisa.jpg", 'isi');
    $application->statusLogs()->create(['from_status' => ApplicationStatus::Draft, 'to_status' => ApplicationStatus::Submitted, 'changed_by' => $user->id]);
    $application->statusLogs()->create(['from_status' => ApplicationStatus::Submitted, 'to_status' => ApplicationStatus::Accepted, 'changed_by' => $this->admin->id]);
    DB::table('sessions')->insert(['id' => 'sesi-peserta', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->getTimestamp()]);
    DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'x', 'created_at' => now()]);

    $this->actingAs($this->admin)->delete("/dashboard/pendaftar/{$application->ulid}")
        ->assertRedirect('/dashboard/pendaftar')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => "Data {$user->name} dihapus."]);

    $this->assertModelMissing($user);
    $this->assertModelMissing($application);
    $this->assertModelMissing($document);
    expect(ApplicationStatusLog::count())->toBe(0)
        ->and($disk->directoryExists("berkas/{$application->ulid}"))->toBeFalse();
    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    $this->assertModelExists($this->admin);
});

test('peserta lain dan berkasnya tidak ikut terhapus', function () {
    $disk = Storage::fake('local');
    $target = Application::factory()->submitted()->create();
    $other = Application::factory()->submitted()->create();
    storedDocument($disk, $target);
    $kept = storedDocument($disk, $other);

    $this->actingAs($this->admin)->delete("/dashboard/pendaftar/{$target->ulid}")->assertRedirect();

    $this->assertModelExists($other);
    $this->assertModelExists($other->user);
    $this->assertModelExists($kept);
    expect($disk->exists($kept->path))->toBeTrue();
});

test('pendaftar yang belum mengirim formulir juga bisa dihapus', function () {
    Storage::fake('local');
    $application = Application::factory()->create();
    $user = $application->user;

    $this->actingAs($this->admin)->delete("/dashboard/pendaftar/{$application->ulid}")->assertRedirect();

    $this->assertModelMissing($user);
});

test('setelah menghapus, admin kembali ke daftar dengan filter terakhir (tanpa nomor halaman)', function () {
    Storage::fake('local');
    $application = Application::factory()->create();
    $referral = $application->user->referral_id;

    $this->actingAs($this->admin)->get("/dashboard/pendaftar?status=semua&referral={$referral}&page=2")->assertOk();
    $this->delete("/dashboard/pendaftar/{$application->ulid}")
        ->assertRedirect("/dashboard/pendaftar?status=semua&referral={$referral}");
});

test('referral bisa dihapus setelah semua pesertanya dihapus', function () {
    Storage::fake('local');
    $referral = Referral::factory()->create(['code' => 'COBA01']);
    $applications = Application::factory()->count(2)->create(['user_id' => fn () => User::factory()->for($referral)]);

    $this->actingAs($this->admin);

    $this->delete("/dashboard/pendaftar/{$applications[0]->ulid}");
    $this->delete("/dashboard/referral/{$referral->id}");
    $this->assertModelExists($referral);

    $this->delete("/dashboard/pendaftar/{$applications[1]->ulid}");
    $this->delete("/dashboard/referral/{$referral->id}")
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Referral COBA01 dihapus.']);
    $this->assertModelMissing($referral);
});

test('email, nomor, dan akun yang dihapus bisa dipakai mendaftar lagi', function () {
    Storage::fake('local');
    $referral = Referral::factory()->create(['code' => 'BUDI01']);
    $application = Application::factory()->submitted()->create();
    $user = $application->user;

    $this->actingAs($this->admin)->delete("/dashboard/pendaftar/{$application->ulid}")->assertRedirect();
    $this->post('/logout');

    $this->post('/register', [
        'name' => 'Daftar Lagi',
        'email' => $user->email,
        'phone' => $user->phone,
        'password' => 'kata-sandi-baru-1',
        'password_confirmation' => 'kata-sandi-baru-1',
        'referral_code' => $referral->code,
    ])->assertSessionHasNoErrors()->assertRedirect('/form');
});

test('tamu dan peserta tidak bisa menghapus, termasuk datanya sendiri', function () {
    $application = Application::factory()->submitted()->create();
    $url = "/dashboard/pendaftar/{$application->ulid}";

    $this->delete($url)->assertRedirect('/login');
    $this->actingAs($application->user)->delete($url)->assertForbidden();
    $this->actingAs(User::factory()->create())->delete($url)->assertForbidden();

    $this->assertModelExists($application);
});

test('akun admin tidak bisa dihapus lewat pendaftaran', function () {
    $application = Application::factory()->for($this->admin)->create();

    $this->actingAs($this->admin)->delete("/dashboard/pendaftar/{$application->ulid}")->assertForbidden();

    $this->assertModelExists($this->admin);
});

test('berkas tetap ada jika penghapusan di database gagal', function () {
    $disk = Storage::fake('local');
    $application = Application::factory()->submitted()->create();
    $document = storedDocument($disk, $application);
    User::deleting(fn () => throw new RuntimeException('gagal'));

    $this->actingAs($this->admin)->delete("/dashboard/pendaftar/{$application->ulid}")->assertServerError();

    $this->assertModelExists($application);
    expect($disk->exists($document->path))->toBeTrue();
});

test('penghapusan dicatat di log tanpa data pribadi', function () {
    Storage::fake('local');
    $application = Application::factory()->submitted()->create();
    Log::spy();

    $this->actingAs($this->admin)->delete("/dashboard/pendaftar/{$application->ulid}");

    Log::shouldHaveReceived('warning')->once()->with('Hapus peserta', [
        'admin_id' => $this->admin->id,
        'reference' => $application->referenceNumber(),
        'status' => 'submitted',
    ]);
});
