<?php

use App\Enums\ApplicationStatus;
use App\Enums\Education;
use App\Enums\Gender;
use App\Models\Application;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Nama pendaftar yang tampil di tabel untuk query string tertentu.
 *
 * @return list<string>
 */
function listedNames(string $query = ''): array
{
    $names = [];

    test()->actingAs(User::factory()->admin()->create())
        ->get('/dashboard/pendaftar'.($query !== '' ? '?'.$query : ''))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$names) {
            $page->component('admin/applications/index');
            $names = collect($page->toArray()['props']['applications']['data'])->pluck('name')->all();
        });

    return $names;
}

function applicant(string $name, array $user = [], array $application = [], string $state = 'submitted'): Application
{
    return Application::factory()->{$state}()
        ->for(User::factory()->state(['name' => $name, ...$user]))
        ->create($application);
}

test('default hanya menampilkan yang sudah kirim, terbaru di atas', function () {
    applicant('Lama', application: ['submitted_at' => now()->subDays(3)]);
    applicant('Baru', application: ['submitted_at' => now()->subHour()]);
    applicant('Diproses', application: ['status' => ApplicationStatus::InReview, 'submitted_at' => now()->subDays(1)]);
    Application::factory()->for(User::factory()->state(['name' => 'Masih Draft']))->create();

    expect(listedNames())->toBe(['Baru', 'Diproses', 'Lama']);
});

test('filter status draft dan semua', function () {
    applicant('Terkirim');
    Application::factory()->for(User::factory()->state(['name' => 'Masih Draft']))->create();

    expect(listedNames('status=draft'))->toBe(['Masih Draft'])
        ->and(listedNames('status=semua'))->toHaveCount(2)
        ->and(listedNames('status=in_review'))->toBe([]);
});

test('cari nama, email, dan NIK', function () {
    applicant('Budi Santoso', ['email' => 'budi.s@example.com'], ['nik' => '3308011205030001']);
    applicant('Siti Aminah', ['email' => 'siti@example.com'], ['nik' => '3171015208020002']);

    expect(listedNames('q=budi'))->toBe(['Budi Santoso'])
        ->and(listedNames('q=SITI%40EXAMPLE'))->toBe(['Siti Aminah'])
        ->and(listedNames('q=3171015208'))->toBe(['Siti Aminah'])
        ->and(listedNames('q=tidak-ada'))->toBe([]);
});

test('cari nomor WA dengan format 62 atau +62 menemukan nomor 08', function () {
    applicant('Rina', ['phone' => '081234567890']);
    applicant('Joko', ['phone' => '085711112222']);

    expect(listedNames('q=6281234567890'))->toBe(['Rina'])
        ->and(listedNames('q='.urlencode('+62 812-3456')))->toBe(['Rina'])
        ->and(listedNames('q=0857'))->toBe(['Joko']);
});

test('karakter wildcard di pencarian tidak menampilkan semua data', function () {
    applicant('Budi');

    expect(listedNames('q=%25'))->toBe([]);
});

test('filter pendidikan (multi), jenis kelamin, dan rentang tanggal kirim', function () {
    applicant('SMK Laki', application: ['education' => Education::Smk, 'gender' => Gender::Male, 'submitted_at' => '2026-12-01 10:00:00']);
    applicant('SMA Perempuan', application: ['education' => Education::Sma, 'gender' => Gender::Female, 'submitted_at' => '2026-12-05 23:59:00']);
    applicant('S1 Perempuan', application: ['education' => Education::S1, 'gender' => Gender::Female, 'submitted_at' => '2026-12-10 08:00:00']);

    expect(listedNames('pendidikan[]=smk&pendidikan[]=sma&urut=nama'))->toBe(['SMA Perempuan', 'SMK Laki'])
        ->and(listedNames('jk=P&urut=nama'))->toBe(['S1 Perempuan', 'SMA Perempuan'])
        ->and(listedNames('dari=2026-12-02&sampai=2026-12-05'))->toBe(['SMA Perempuan'])
        // Tanggal terbalik ditukar, tidak menghasilkan tabel kosong.
        ->and(listedNames('dari=2026-12-10&sampai=2026-12-05&urut=terlama'))->toBe(['SMA Perempuan', 'S1 Perempuan']);
});

test('urut berdasarkan usia, tanggal lahir kosong selalu di bawah', function () {
    applicant('Muda', application: ['birth_date' => '2007-01-01']);
    applicant('Tua', application: ['birth_date' => '1997-01-01']);
    Application::factory()->for(User::factory()->state(['name' => 'Kosong']))->create(['status' => ApplicationStatus::Submitted, 'submitted_at' => now()]);

    expect(listedNames('urut=termuda'))->toBe(['Muda', 'Tua', 'Kosong'])
        ->and(listedNames('urut=tertua'))->toBe(['Tua', 'Muda', 'Kosong']);
});

test('nilai filter yang tidak dikenal diabaikan', function () {
    applicant('Budi');

    $this->actingAs(User::factory()->admin()->create())
        ->get('/dashboard/pendaftar?status=hapus&pendidikan[]=smk&pendidikan[]=sd&pendidikan[]=x&jk=Z&dari=2026-13-45&urut=id;drop&q[]=a&referral=1%20or%201&seleksi=magelang')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters', [
                'q' => '',
                'status' => 'terkirim',
                // SD/SMP bukan pilihan lagi (K-30).
                'pendidikan' => ['smk'],
                'jk' => '',
                'dari' => '',
                'sampai' => '',
                'urut' => 'terbaru',
                'referral' => '',
                'seleksi' => '',
            ])
            ->where('filtered', true));
});

test('paginasi 25 per halaman dan membawa filter ke link halaman berikutnya', function () {
    Application::factory()->count(27)->submitted()->create(['education' => Education::Smk]);

    $this->actingAs(User::factory()->admin()->create())
        ->get('/dashboard/pendaftar?pendidikan[]=smk')
        ->assertInertia(fn (Assert $page) => $page
            ->has('applications.data', 25)
            ->where('applications.total', 27)
            ->where('applications.last_page', 2)
            ->where('applications.next_page_url', fn (string $url) => str_contains(urldecode($url), 'pendidikan[0]=smk') && str_contains($url, 'page=2'))
            ->has('applications.data.0', fn (Assert $row) => $row
                ->hasAll(['id', 'reference', 'name', 'phone', 'whatsapp_url', 'education', 'gender', 'age', 'status', 'status_label', 'submitted_at', 'created_at', 'referral_code', 'selection'])
                ->where('whatsapp_url', fn (string $url) => str_starts_with($url, 'https://wa.me/628'))));
});
