<?php

use App\Enums\DocumentType;
use App\Models\Announcement;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/** @param  array<string, mixed>  $data */
function activeAnnouncement(array $data = []): Announcement
{
    return Announcement::query()->forceCreate([
        'title' => 'Info penting',
        'body' => "Penutupan pendaftaran: 25 Desember\nSeleksi: 28 Desember",
        'is_active' => true,
        'revision' => 1,
        ...$data,
    ]);
}

/** Props bersama `announcementPopup` di halaman /form untuk peserta ini. */
function popupFor(User $user): mixed
{
    $props = null;

    test()->actingAs($user)->get('/form')
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$props) {
            $props = $page->toArray()['props']['announcementPopup'];
        });

    return $props;
}

// Popup pengumuman untuk peserta (K-52).

test('peserta melihat popup aktif, lengkap dengan progres formulir', function () {
    activeAnnouncement(['cta_label' => 'Gabung grup', 'cta_url' => 'https://chat.whatsapp.com/abc']);
    $user = User::factory()->create();

    $popup = popupFor($user);

    expect($popup)
        ->toMatchArray([
            'revision' => 1,
            'title' => 'Info penting',
            'body' => "Penutupan pendaftaran: 25 Desember\nSeleksi: 28 Desember",
            'image' => null,
            'cta' => ['label' => 'Gabung grup', 'url' => 'https://chat.whatsapp.com/abc'],
            'progress' => ['current_step' => 1, 'documents_uploaded' => 0, 'documents_total' => 5],
        ])
        ->and($popup['key'])->toMatch('/^1-[A-Za-z0-9]{12}$/');
});

test('progres mengikuti langkah dan jumlah berkas yang sudah diupload', function () {
    activeAnnouncement();
    $application = Application::factory()->filled()->create();
    ApplicationDocument::factory()->for($application)->create(['type' => DocumentType::Ktp]);
    ApplicationDocument::factory()->for($application)->create(['type' => DocumentType::Kk]);

    expect(popupFor($application->user)['progress'])
        ->toBe(['current_step' => 3, 'documents_uploaded' => 2, 'documents_total' => 5]);
});

test('peserta yang sudah mengirim tetap melihat popup, tanpa checklist', function () {
    activeAnnouncement();
    $application = Application::factory()->submitted()->create();

    expect(popupFor($application->user))
        ->title->toBe('Info penting')
        ->progress->toBeNull();
});

test('tidak ada popup jika nonaktif, belum diisi, atau untuk admin', function () {
    $user = User::factory()->create();
    expect(popupFor($user))->toBeNull();

    activeAnnouncement(['is_active' => false]);
    expect(popupFor($user))->toBeNull();

    Announcement::query()->update(['is_active' => true]);
    $this->actingAs(User::factory()->admin()->create())->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('announcementPopup', null));
});

test('halaman admin Pengumuman tidak memunculkan popup untuk admin', function () {
    activeAnnouncement();

    // Props halaman `announcement` tidak boleh tertukar dengan props bersama popup.
    $this->actingAs(User::factory()->admin()->create())->get('/dashboard/pengumuman')
        ->assertInertia(fn (Assert $page) => $page
            ->where('announcement.title', 'Info penting')
            ->where('announcementPopup', null));
});

test('tamu di landing page tidak mendapat popup', function () {
    activeAnnouncement();

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('announcementPopup', null));
});

test('setelah ditutup, popup tidak muncul lagi di sesi yang sama', function () {
    activeAnnouncement(['revision' => 4]);
    $user = User::factory()->create();

    expect(popupFor($user))->not->toBeNull();

    $this->actingAs($user)->postJson('/pengumuman/tutup', ['revision' => 4])->assertNoContent();

    expect(popupFor($user))->toBeNull();
});

test('menutup revisi lama tidak menyembunyikan revisi baru', function () {
    activeAnnouncement(['revision' => 4]);
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/pengumuman/tutup', ['revision' => 3])->assertNoContent();

    expect(popupFor($user))->revision->toBe(4);
});

test('popup muncul lagi saat admin mengubah isinya', function () {
    $announcement = activeAnnouncement();
    $user = User::factory()->create();
    $this->actingAs($user)->postJson('/pengumuman/tutup', ['revision' => 1]);

    $this->actingAs(User::factory()->admin()->create())
        ->post('/dashboard/pengumuman', ['title' => 'Info penting', 'body' => 'Seleksi diundur ke 29 Desember']);

    expect($announcement->fresh()->revision)->toBe(2);
    expect(popupFor($user))->body->toBe('Seleksi diundur ke 29 Desember');
});

test('popup muncul lagi setelah logout lalu login, dengan kunci baru', function () {
    activeAnnouncement();
    $user = User::factory()->create();

    $firstKey = popupFor($user)['key'];
    $this->actingAs($user)->postJson('/pengumuman/tutup', ['revision' => 1]);
    expect(popupFor($user))->toBeNull();

    $this->actingAs($user)->post('/logout');
    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password'])->assertRedirect('/form');

    $popup = popupFor($user);
    expect($popup)->not->toBeNull()
        ->and($popup['key'])->not->toBe($firstKey);
});

test('menutup popup butuh revisi berupa angka dan hanya untuk peserta', function () {
    activeAnnouncement();

    $this->actingAs(User::factory()->create())->postJson('/pengumuman/tutup', ['revision' => 'x'])
        ->assertUnprocessable();
    $this->actingAs(User::factory()->admin()->create())->postJson('/pengumuman/tutup', ['revision' => 1])
        ->assertForbidden();
});

test('gambar popup: peserta selama aktif, admin selalu, tamu tidak', function () {
    Storage::fake('local');
    Storage::disk('local')->put('pengumuman/poster.jpg', 'jpeg-bytes');
    $announcement = activeAnnouncement(['image_path' => 'pengumuman/poster.jpg', 'image_width' => 800, 'image_height' => 1200]);
    $participant = User::factory()->create();

    expect(popupFor($participant)['image'])
        ->toBe(['url' => '/pengumuman/gambar?v=1', 'width' => 800, 'height' => 1200]);

    $this->actingAs($participant)->get('/pengumuman/gambar?v=1')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $announcement->update(['title' => 'Nonaktif']);
    $announcement->forceFill(['is_active' => false])->save();

    $this->actingAs($participant)->get('/pengumuman/gambar')->assertNotFound();
    $this->actingAs(User::factory()->admin()->create())->get('/pengumuman/gambar')->assertOk();

    auth()->logout();
    $this->get('/pengumuman/gambar')->assertRedirect('/login');
});
