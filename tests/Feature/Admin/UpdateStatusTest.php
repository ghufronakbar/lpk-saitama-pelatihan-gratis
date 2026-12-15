<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;

function changeStatus(Application $application, array $data, ?User $admin = null)
{
    return test()->actingAs($admin ?? User::factory()->admin()->create())
        ->from("/dashboard/pendaftar/{$application->ulid}")
        ->patch("/dashboard/pendaftar/{$application->ulid}/status", $data);
}

test('transisi valid mengubah status dan menulis log dengan catatan', function () {
    $this->travelTo(now()->setTime(9, 0));
    $application = Application::factory()->submitted()->create(['status_changed_at' => now()->subDay()]);
    $admin = User::factory()->admin()->create();

    changeStatus($application, ['status' => 'accepted', 'note' => "  Lolos   wawancara \n "], $admin)
        ->assertRedirect("/dashboard/pendaftar/{$application->ulid}")
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Status diubah menjadi Diterima.']);

    $application->refresh();
    $log = $application->statusLogs()->sole();

    expect($application->status)->toBe(ApplicationStatus::Accepted)
        ->and($application->status_changed_at->equalTo(now()))->toBeTrue()
        ->and($log->from_status)->toBe(ApplicationStatus::Submitted)
        ->and($log->to_status)->toBe(ApplicationStatus::Accepted)
        ->and($log->changed_by)->toBe($admin->id)
        ->and($log->note)->toBe('Lolos wawancara');
});

test('koreksi: diterima bisa dikembalikan ke sedang diproses', function () {
    $application = Application::factory()->submitted()->create(['status' => ApplicationStatus::Accepted]);

    changeStatus($application, ['status' => 'in_review'])->assertSessionHasNoErrors();

    expect($application->fresh()->status)->toBe(ApplicationStatus::InReview);
});

test('transisi tidak valid ditolak dan tidak menulis log', function (string $from, string $to, string $message) {
    $application = Application::factory()->submitted()->create(['status' => $from]);

    changeStatus($application, ['status' => $to])->assertSessionHasErrors(['status' => $message]);

    expect($application->fresh()->status->value)->toBe($from)
        ->and($application->statusLogs()->count())->toBe(0);
})->with([
    'kembali ke draft' => ['submitted', 'draft', 'Status tidak bisa diubah dari Menunggu Verifikasi ke Belum Dikirim.'],
    'diterima langsung ke tidak lolos' => ['accepted', 'rejected', 'Status tidak bisa diubah dari Diterima ke Tidak Lolos.'],
    'status sama' => ['in_review', 'in_review', 'Status tidak bisa diubah dari Sedang Diproses ke Sedang Diproses.'],
    'status tidak dikenal' => ['submitted', 'lulus', 'Status tidak dikenal.'],
]);

test('admin tidak bisa mengirim draft atas nama peserta', function () {
    $application = Application::factory()->ready()->create();

    changeStatus($application, ['status' => 'submitted'])
        ->assertSessionHasErrors(['status' => 'Pendaftaran ini belum dikirim peserta, jadi statusnya belum bisa diubah.']);

    expect($application->fresh()->status)->toBe(ApplicationStatus::Draft);
});

test('catatan maksimal 255 karakter', function () {
    $application = Application::factory()->submitted()->create();

    changeStatus($application, ['status' => 'in_review', 'note' => str_repeat('a', 256)])
        ->assertSessionHasErrors(['note' => 'Catatan maksimal 255 karakter.']);
});

test('admin tidak bisa mengubah data isian lewat endpoint status', function () {
    $application = Application::factory()->submitted()->create();
    $nik = $application->nik;

    changeStatus($application, ['status' => 'in_review', 'nik' => '1111111111111111', 'submitted_at' => '2000-01-01']);

    $application->refresh();
    expect($application->nik)->toBe($nik)
        ->and($application->submitted_at->year)->not->toBe(2000);
});
