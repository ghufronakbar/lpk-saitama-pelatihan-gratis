<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\SelectionSchedule;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

beforeEach(function () {
    $this->travelTo('2026-12-16 10:00:00');
});

function selectionAdmin(): TestCase
{
    return test()->actingAs(User::factory()->admin()->create());
}

function magelang(array $data = []): SelectionSchedule
{
    return SelectionSchedule::factory()->create(['place' => 'Magelang', 'date' => '2026-12-25', ...$data]);
}

/** Pendaftar berstatus Seleksi dengan jadwal tertentu. */
function inSelection(SelectionSchedule $schedule, ApplicationStatus $status = ApplicationStatus::Selection, array $user = []): Application
{
    return Application::factory()->submitted()->for(User::factory()->state($user))
        ->create(['status' => $status, 'selection_schedule_id' => $schedule->id]);
}

// Menu Seleksi (K-44).

test('halaman seleksi: yang akan datang dulu, lalu yang sudah lewat, dengan jumlah pendaftar', function () {
    $lewat = magelang(['place' => 'Semarang', 'date' => '2026-12-15']);
    $magelang = magelang(['time' => '09:00', 'description' => 'Kantor LPK']);
    $hariIni = magelang(['place' => 'Kudus', 'date' => '2026-12-16']);
    inSelection($magelang);
    inSelection($magelang, ApplicationStatus::Accepted);

    selectionAdmin()->get('/dashboard/seleksi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/selections/index')
            ->where('today', '2026-12-16')
            ->has('schedules', 3)
            ->where('schedules.0.id', $hariIni->id)
            ->where('schedules.0.is_past', false)
            ->where('schedules.1', [
                'id' => $magelang->id,
                'label' => 'Magelang, 25 Desember 2026, pukul 09.00',
                'place' => 'Magelang',
                'date' => '2026-12-25',
                'time' => '09:00',
                'description' => 'Kantor LPK',
                'is_past' => false,
                'applications_count' => 2,
            ])
            ->where('schedules.2.id', $lewat->id)
            ->where('schedules.2.is_past', true));
});

test('admin menambah jadwal; waktu dan keterangan boleh kosong', function () {
    selectionAdmin()->post('/dashboard/seleksi', ['place' => '  Magelang ', 'date' => '2026-12-25', 'time' => '', 'description' => '  '])
        ->assertRedirect('/dashboard/seleksi')
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Jadwal Magelang, 25 Desember 2026 ditambahkan.']);

    expect(SelectionSchedule::sole())
        ->place->toBe('Magelang')
        ->date->toDateString()->toBe('2026-12-25')
        ->time->toBeNull()
        ->description->toBeNull();
});

test('keterangan dirapikan per baris, baris baru dipertahankan', function () {
    selectionAdmin()->post('/dashboard/seleksi', [
        'place' => 'Magelang', 'date' => '2026-12-25', 'time' => '09:30',
        'description' => "  Jl.  Melati No. 12 \r\n\r\n\r\n\r\nBawa KTP asli  ",
    ])->assertSessionHasNoErrors();

    expect(SelectionSchedule::sole())
        ->time->toBe('09:30')
        ->description->toBe("Jl. Melati No. 12\n\nBawa KTP asli")
        ->label()->toBe('Magelang, 25 Desember 2026, pukul 09.30');
});

test('validasi jadwal seleksi', function (array $data, array $errors) {
    magelang();

    selectionAdmin()->post('/dashboard/seleksi', ['place' => 'Yogyakarta', 'date' => '2026-12-25', ...$data])
        ->assertSessionHasErrors($errors);

    expect(SelectionSchedule::count())->toBe(1);
})->with([
    'tempat kosong' => [['place' => ' '], ['place' => 'Tempat wajib diisi.']],
    'tanggal kosong' => [['date' => ''], ['date' => 'Tanggal wajib diisi.']],
    'tanggal ngawur' => [['date' => '2026-02-31'], ['date' => 'Tanggal tidak valid.']],
    'tanggal sudah lewat' => [['date' => '2026-12-15'], ['date' => 'Tanggal seleksi sudah lewat.']],
    'waktu ngawur' => [['time' => '25:00'], ['time' => 'Waktu tidak valid. Contoh: 09:00.']],
    'keterangan terlalu panjang' => [['description' => str_repeat('a', 501)], ['description' => 'Keterangan maksimal 500 karakter.']],
    'jadwal kembar' => [['place' => 'Magelang'], ['place' => 'Jadwal dengan tempat, tanggal, dan waktu ini sudah ada.']],
]);

test('tempat dan tanggal sama dengan waktu berbeda boleh', function () {
    magelang(['time' => '09:00']);

    selectionAdmin()->post('/dashboard/seleksi', ['place' => 'Magelang', 'date' => '2026-12-25', 'time' => '13:00'])
        ->assertSessionHasNoErrors();
    selectionAdmin()->post('/dashboard/seleksi', ['place' => 'Magelang', 'date' => '2026-12-25', 'time' => '13:00'])
        ->assertSessionHasErrors('place');

    expect(SelectionSchedule::count())->toBe(2);
});

test('jadwal yang sudah dipakai bisa diubah, pendaftarnya ikut melihat yang baru', function () {
    $schedule = magelang();
    $application = inSelection($schedule);

    selectionAdmin()->put("/dashboard/seleksi/{$schedule->id}", ['place' => 'Magelang', 'date' => '2026-12-28', 'time' => '08:00'])
        ->assertRedirect('/dashboard/seleksi')
        ->assertSessionHasNoErrors();

    expect($application->fresh()->selectionSchedule->label())->toBe('Magelang, 28 Desember 2026, pukul 08.00');
});

test('keterangan jadwal yang sudah lewat masih bisa diperbaiki, tanggalnya tidak bisa dimundurkan', function () {
    $schedule = magelang(['date' => '2026-12-10']);

    selectionAdmin()->put("/dashboard/seleksi/{$schedule->id}", ['place' => 'Magelang', 'date' => '2026-12-10', 'description' => 'Kantor LPK'])
        ->assertSessionHasNoErrors();
    selectionAdmin()->put("/dashboard/seleksi/{$schedule->id}", ['place' => 'Magelang', 'date' => '2026-12-09'])
        ->assertSessionHasErrors(['date' => 'Tanggal seleksi sudah lewat.']);

    expect($schedule->fresh())->description->toBe('Kantor LPK')->date->toDateString()->toBe('2026-12-10');
});

test('jadwal hanya bisa dihapus jika belum dipakai', function () {
    $kosong = magelang(['place' => 'Semarang']);
    $dipakai = magelang();
    inSelection($dipakai);

    selectionAdmin()->delete("/dashboard/seleksi/{$kosong->id}")
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Jadwal Semarang, 25 Desember 2026 dihapus.']);
    selectionAdmin()->delete("/dashboard/seleksi/{$dipakai->id}")
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => 'Jadwal Magelang, 25 Desember 2026 sudah dipakai 1 pendaftar, jadi tidak bisa dihapus.',
        ]);

    expect(SelectionSchedule::sole()->id)->toBe($dipakai->id)
        // Dijaga juga oleh foreign key di database.
        ->and(fn () => DB::table('selection_schedules')->where('id', $dipakai->id)->delete())->toThrow(QueryException::class);
});

test('peserta tidak bisa mengelola atau memilih jadwal seleksi', function () {
    $schedule = magelang();
    $lain = magelang(['place' => 'Semarang']);
    $application = inSelection($schedule);
    $participant = $application->user;
    $data = ['place' => 'Rumah Saya', 'date' => '2026-12-30'];

    $this->actingAs($participant)->get('/dashboard/seleksi')->assertRedirect('/form');
    $this->actingAs($participant)->post('/dashboard/seleksi', $data)->assertForbidden();
    $this->actingAs($participant)->put("/dashboard/seleksi/{$schedule->id}", $data)->assertForbidden();
    $this->actingAs($participant)->delete("/dashboard/seleksi/{$lain->id}")->assertForbidden();
    $this->actingAs($participant)
        ->patch("/dashboard/pendaftar/{$application->ulid}/jadwal-seleksi", ['selection_schedule_id' => $lain->id])
        ->assertForbidden();

    expect(SelectionSchedule::count())->toBe(2)
        ->and($application->fresh()->selection_schedule_id)->toBe($schedule->id);
});

// Status Seleksi + pilih jadwal (K-45).

test('status Seleksi menyimpan jadwal dan mencatatnya di riwayat', function (string $from) {
    $schedule = magelang();
    $application = Application::factory()->submitted()->create(['status' => $from]);

    selectionAdmin()->patch("/dashboard/pendaftar/{$application->ulid}/status", ['status' => 'selection', 'selection_schedule_id' => $schedule->id])
        ->assertSessionHasNoErrors()
        ->assertRedirect("/dashboard/pendaftar/{$application->ulid}")
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Status diubah menjadi Seleksi: Magelang, 25 Desember 2026.']);

    $application->refresh();

    expect($application->status)->toBe(ApplicationStatus::Selection)
        ->and($application->selection_schedule_id)->toBe($schedule->id)
        ->and($application->statusLogs()->sole())
        ->to_status->toBe(ApplicationStatus::Selection)
        ->selection_label->toBe('Magelang, 25 Desember 2026');
})->with(['submitted', 'in_review']);

test('status Seleksi wajib dengan jadwal yang ada dan belum lewat', function (Closure $id, string $message) {
    $application = Application::factory()->submitted()->create();

    selectionAdmin()->patch("/dashboard/pendaftar/{$application->ulid}/status", ['status' => 'selection', 'selection_schedule_id' => $id()])
        ->assertSessionHasErrors(['selection_schedule_id' => $message]);

    expect($application->fresh()->status)->toBe(ApplicationStatus::Submitted)
        ->and($application->statusLogs()->count())->toBe(0);
})->with([
    'kosong' => [fn () => null, 'Pilih jadwal seleksi.'],
    'bukan angka' => [fn () => 'magelang', 'Jadwal seleksi tidak ditemukan.'],
    'tidak ada' => [fn () => 999, 'Jadwal seleksi tidak ditemukan.'],
    'sudah lewat' => [fn () => magelang(['date' => '2026-12-15'])->id, 'Jadwal seleksi ini sudah lewat.'],
]);

test('jadwal diabaikan jika status tujuannya bukan Seleksi', function () {
    $schedule = magelang();
    $application = Application::factory()->submitted()->create();

    selectionAdmin()->patch("/dashboard/pendaftar/{$application->ulid}/status", ['status' => 'in_review', 'selection_schedule_id' => $schedule->id])
        ->assertSessionHasNoErrors();

    expect($application->fresh())
        ->status->toBe(ApplicationStatus::InReview)
        ->selection_schedule_id->toBeNull();
});

test('batal seleksi mengosongkan jadwal; hasil seleksi dan koreksinya tetap menyimpan jadwal', function () {
    $schedule = magelang();
    $batal = inSelection($schedule);
    $lolos = inSelection($schedule);
    $ubah = fn (Application $application, string $status) => selectionAdmin()
        ->patch("/dashboard/pendaftar/{$application->ulid}/status", ['status' => $status])
        ->assertSessionHasNoErrors();

    $ubah($batal, 'in_review');
    expect($batal->fresh()->selection_schedule_id)->toBeNull();

    $ubah($lolos, 'rejected');
    expect($lolos->fresh()->selection_schedule_id)->toBe($schedule->id);

    // Salah klik, dikoreksi setelah tanggal seleksi lewat: jadwalnya sendiri masih bisa dipilih lagi.
    $this->travelTo('2026-12-27 10:00:00');
    $ubah($lolos, 'in_review');
    expect($lolos->fresh()->selection_schedule_id)->toBe($schedule->id);

    selectionAdmin()->patch("/dashboard/pendaftar/{$lolos->ulid}/status", ['status' => 'selection', 'selection_schedule_id' => $schedule->id])
        ->assertSessionHasNoErrors();
    $ubah($lolos, 'accepted');
    expect($lolos->fresh())
        ->status->toBe(ApplicationStatus::Accepted)
        ->selection_schedule_id->toBe($schedule->id);
});

test('ganti jadwal tanpa mengubah status, riwayat lama tidak ikut berubah', function () {
    $magelang = magelang();
    $semarang = magelang(['place' => 'Semarang', 'date' => '2026-12-30']);
    $application = Application::factory()->submitted()->create();
    $url = "/dashboard/pendaftar/{$application->ulid}";

    selectionAdmin()->patch("{$url}/status", ['status' => 'selection', 'selection_schedule_id' => $magelang->id]);
    $changedAt = $application->fresh()->status_changed_at;
    $this->travel(1)->hours();

    selectionAdmin()->patch("{$url}/jadwal-seleksi", ['selection_schedule_id' => $semarang->id])
        ->assertRedirect($url)
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Jadwal seleksi diganti menjadi Semarang, 30 Desember 2026.']);
    // Simpan ulang jadwal yang sama tidak menambah riwayat.
    selectionAdmin()->patch("{$url}/jadwal-seleksi", ['selection_schedule_id' => $semarang->id])->assertSessionHasNoErrors();
    $magelang->update(['date' => '2026-12-29']);

    $application->refresh();

    expect($application)
        ->status->toBe(ApplicationStatus::Selection)
        ->selection_schedule_id->toBe($semarang->id)
        ->status_changed_at->equalTo($changedAt)->toBeTrue()
        ->and($application->statusLogs()->orderBy('id')->pluck('selection_label')->all())
        ->toBe(['Magelang, 25 Desember 2026', 'Semarang, 30 Desember 2026']);
});

test('jadwal hanya bisa diganti selama status Seleksi', function () {
    $schedule = magelang();
    $lain = magelang(['place' => 'Semarang']);
    $application = inSelection($schedule, ApplicationStatus::Accepted);

    selectionAdmin()->patch("/dashboard/pendaftar/{$application->ulid}/jadwal-seleksi", ['selection_schedule_id' => $lain->id])
        ->assertSessionHasErrors(['selection_schedule_id' => 'Jadwal hanya bisa diganti selama status pendaftar "Seleksi".']);

    expect($application->fresh()->selection_schedule_id)->toBe($schedule->id);
});

test('detail pendaftar membawa jadwal saat ini dan pilihan yang belum lewat', function () {
    $lewat = magelang(['date' => '2026-12-10']);
    magelang(['place' => 'Semarang', 'date' => '2026-12-11']);
    $depan = magelang();
    $sudahDites = inSelection($lewat);
    $baru = Application::factory()->submitted()->create();

    selectionAdmin()->get("/dashboard/pendaftar/{$baru->ulid}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('selection', null)
            ->has('schedules', 1)
            ->where('schedules.0.id', $depan->id)
            ->where('schedules.0.label', 'Magelang, 25 Desember 2026'));

    selectionAdmin()->get("/dashboard/pendaftar/{$sudahDites->ulid}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('selection.id', $lewat->id)
            ->where('schedules.0.id', $depan->id)
            ->where('schedules.1.id', $lewat->id)
            ->has('schedules', 2));
});

// Daftar & ringkasan. Export: ExportTest.

test('daftar dan ringkasan mengenal jadwal seleksi', function () {
    $magelang = magelang(['time' => '09:00']);
    $semarang = magelang(['place' => 'Semarang']);
    inSelection($magelang, user: ['name' => 'Peserta Magelang']);
    inSelection($semarang, user: ['name' => 'Peserta Semarang']);
    Application::factory()->submitted()->create();

    selectionAdmin()->get("/dashboard/pendaftar?seleksi={$magelang->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->has('applications.data', 1)
            ->where('applications.data.0.name', 'Peserta Magelang')
            ->where('applications.data.0.selection', 'Magelang, 25 Desember 2026, pukul 09.00')
            ->where('filters.seleksi', (string) $magelang->id)
            ->where('filtered', true)
            ->where('options.selection.0', ['value' => '', 'label' => 'Semua jadwal'])
            ->has('options.selection', 3));

    selectionAdmin()->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.statuses.selection', 2)
            ->where('stats.sent', 3));
});

// Halaman peserta (K-46).

test('peserta melihat tempat dan jadwal hanya selama status Seleksi', function () {
    $schedule = magelang(['time' => '09:00', 'description' => 'Bawa KTP asli']);
    $application = inSelection($schedule);

    $this->actingAs($application->user)->get('/form')
        ->assertInertia(fn (Assert $page) => $page
            ->where('application.status', 'selection')
            ->where('application.status_label', 'Seleksi')
            ->where('selection.place', 'Magelang')
            ->where('selection.date', '2026-12-25')
            ->where('selection.time', '09:00')
            ->where('selection.description', 'Bawa KTP asli'));

    $application->forceFill(['status' => ApplicationStatus::Accepted])->save();

    $this->actingAs($application->user->fresh())->get('/form')
        ->assertInertia(fn (Assert $page) => $page->where('selection', null));
});
