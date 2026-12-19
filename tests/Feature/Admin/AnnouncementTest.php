<?php

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

beforeEach(function () {
    Storage::fake('local');
});

function announcementAdmin(?User $admin = null): TestCase
{
    return test()->actingAs($admin ?? User::factory()->admin()->create());
}

/** PNG asli (dibuat GD), supaya MIME terdeteksi dari isi file seperti di production. */
function posterUpload(int $width = 1200, int $height = 1800, string $name = 'Poster Gelombang 1.png'): UploadedFile
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 21, 64, 106));
    $path = tempnam(sys_get_temp_dir(), 'poster');
    imagepng($image, $path);

    return new UploadedFile($path, $name, null, UPLOAD_ERR_OK, true);
}

/** @param  array<string, mixed>  $data */
function savedAnnouncement(array $data = []): Announcement
{
    return Announcement::query()->forceCreate([
        'title' => 'Info penting',
        'body' => "Penutupan pendaftaran: 25 Desember\nSeleksi: 28 Desember",
        'revision' => 1,
        ...$data,
    ]);
}

// Halaman admin (K-52).

test('halaman pengumuman kosong sebelum pernah diisi', function () {
    announcementAdmin()->get('/dashboard/pengumuman')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/announcement/edit')
            ->where('announcement', null)
            ->where('limits', ['title' => 120, 'body' => 1000, 'cta_label' => 40, 'image_kilobytes' => 5120]));
});

test('peserta tidak bisa membuka atau mengubah pengumuman', function () {
    $participant = User::factory()->create();

    $this->actingAs($participant)->get('/dashboard/pengumuman')->assertRedirect('/form');
    $this->actingAs($participant)->post('/dashboard/pengumuman', ['title' => 'Info'])->assertForbidden();
    $this->actingAs($participant)->patch('/dashboard/pengumuman/status', ['active' => true])->assertForbidden();

    expect(Announcement::count())->toBe(0);
});

test('admin menyimpan pengumuman: teks dirapikan, revisi 1, masih nonaktif', function () {
    $admin = User::factory()->admin()->create(['name' => 'Admin Saitama']);

    announcementAdmin($admin)->post('/dashboard/pengumuman', [
        'title' => '  Info   penting ',
        'body' => "  Penutupan pendaftaran:  25 Desember \r\n\r\n\r\nSeleksi: 28 Desember  ",
        'cta_label' => ' Gabung grup WhatsApp ',
        'cta_url' => ' https://chat.whatsapp.com/abc123 ',
    ])
        ->assertRedirect('/dashboard/pengumuman')
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Pengumuman disimpan. Popup masih nonaktif.']);

    expect(Announcement::sole())
        ->title->toBe('Info penting')
        ->body->toBe("Penutupan pendaftaran: 25 Desember\n\nSeleksi: 28 Desember")
        ->cta_label->toBe('Gabung grup WhatsApp')
        ->cta_url->toBe('https://chat.whatsapp.com/abc123')
        ->is_active->toBeFalse()
        ->revision->toBe(1)
        ->updated_by->toBe($admin->id);

    $this->get('/dashboard/pengumuman')
        ->assertInertia(fn (Assert $page) => $page
            ->where('announcement.title', 'Info penting')
            ->where('announcement.is_active', false)
            ->where('announcement.updated_by', 'Admin Saitama')
            ->where('announcement.image', null)
            ->where('announcement.cta', ['label' => 'Gabung grup WhatsApp', 'url' => 'https://chat.whatsapp.com/abc123']));
});

test('validasi isi pengumuman', function (array $input, string $field, string $message) {
    announcementAdmin()->post('/dashboard/pengumuman', ['title' => 'Info', 'body' => 'Isi', ...$input])
        ->assertSessionHasErrors([$field => $message]);

    expect(Announcement::count())->toBe(0);
})->with([
    'judul kosong' => [['title' => '   '], 'title', 'Judul wajib diisi.'],
    'judul terlalu panjang' => [['title' => str_repeat('a', 121)], 'title', 'Judul maksimal 120 karakter.'],
    'tanpa teks dan gambar' => [['body' => " \n "], 'body', 'Isi teks pengumuman, atau upload gambar/poster.'],
    'isi terlalu panjang' => [['body' => str_repeat('a', 1001)], 'body', 'Isi maksimal 1000 karakter.'],
    'teks tombol tanpa link' => [['cta_label' => 'Daftar'], 'cta_url', 'Link wajib diisi jika teks tombol diisi.'],
    'link tanpa teks tombol' => [['cta_url' => 'https://ptsaitama.com'], 'cta_label', 'Teks tombol wajib diisi jika link diisi.'],
    'link javascript' => [['cta_label' => 'Klik', 'cta_url' => 'javascript:alert(1)'], 'cta_url', 'Link harus lengkap, diawali https://. Contoh: https://chat.whatsapp.com/…'],
    'link tanpa protokol' => [['cta_label' => 'Klik', 'cta_url' => 'ptsaitama.com'], 'cta_url', 'Link harus lengkap, diawali https://. Contoh: https://chat.whatsapp.com/…'],
    'bukan gambar' => [['image' => UploadedFile::fake()->create('poster.pdf', 10, 'application/pdf')], 'image', 'Format gambar harus JPG atau PNG.'],
    'gambar terlalu besar' => [['image' => UploadedFile::fake()->image('poster.jpg')->size(6000)], 'image', 'Ukuran gambar maksimal 5 MB.'],
]);

test('simpan tanpa perubahan tidak menaikkan revisi', function () {
    $announcement = savedAnnouncement(['revision' => 3, 'is_active' => true]);

    announcementAdmin()->post('/dashboard/pengumuman', ['title' => 'Info penting', 'body' => $announcement->body])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Tidak ada perubahan.']);

    expect($announcement->fresh()->revision)->toBe(3);
});

test('mengubah isi pengumuman yang aktif menaikkan revisi', function () {
    $announcement = savedAnnouncement(['revision' => 3, 'is_active' => true]);

    announcementAdmin()->post('/dashboard/pengumuman', ['title' => 'Info penting', 'body' => 'Seleksi diundur ke 29 Desember'])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Pengumuman disimpan. Peserta yang sedang login akan melihatnya lagi.']);

    expect($announcement->fresh())
        ->revision->toBe(4)
        ->is_active->toBeTrue()
        ->body->toBe('Seleksi diundur ke 29 Desember');
});

test('poster di-encode ulang ke JPEG, diperkecil, dan boleh tanpa teks', function () {
    announcementAdmin()->post('/dashboard/pengumuman', ['title' => 'Poster', 'image' => posterUpload(2400, 3600)])
        ->assertSessionHasNoErrors();

    $announcement = Announcement::sole();
    $path = $announcement->image_path;

    expect($announcement)
        ->body->toBeNull()
        ->image_width->toBe(1067)
        ->image_height->toBe(1600);
    expect($path)->toStartWith('pengumuman/')->toEndWith('.jpg');
    Storage::disk('local')->assertExists($path);
    expect(Storage::disk('local')->mimeType($path))->toBe('image/jpeg');
});

test('mengganti poster menghapus file lama; hapus gambar mengosongkannya', function () {
    announcementAdmin()->post('/dashboard/pengumuman', ['title' => 'Poster', 'body' => 'Isi', 'image' => posterUpload()]);
    $first = Announcement::sole()->image_path;

    $this->post('/dashboard/pengumuman', ['title' => 'Poster', 'body' => 'Isi', 'image' => posterUpload(800, 600)]);
    $second = Announcement::sole()->image_path;

    expect($second)->not->toBe($first);
    Storage::disk('local')->assertMissing($first);
    Storage::disk('local')->assertExists($second);
    expect(Announcement::sole()->revision)->toBe(2);

    $this->post('/dashboard/pengumuman', ['title' => 'Poster', 'body' => 'Isi', 'remove_image' => '1'])
        ->assertSessionHasNoErrors();

    expect(Announcement::sole())
        ->image_path->toBeNull()
        ->image_width->toBeNull()
        ->revision->toBe(3);
    Storage::disk('local')->assertMissing($second);
});

test('poster lama tetap dipakai jika tidak diganti, jadi teks boleh kosong', function () {
    announcementAdmin()->post('/dashboard/pengumuman', ['title' => 'Poster', 'image' => posterUpload()]);

    $this->post('/dashboard/pengumuman', ['title' => 'Poster baru'])->assertSessionHasNoErrors();

    expect(Announcement::sole())->title->toBe('Poster baru')->image_path->not->toBeNull();

    $this->post('/dashboard/pengumuman', ['title' => 'Poster baru', 'remove_image' => '1'])
        ->assertSessionHasErrors(['body' => 'Isi teks pengumuman, atau upload gambar/poster.']);
});

test('popup tidak bisa diaktifkan sebelum ada isinya', function () {
    announcementAdmin()->patch('/dashboard/pengumuman/status', ['active' => true])
        ->assertRedirect('/dashboard/pengumuman')
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Isi dan simpan pengumumannya dulu, baru aktifkan.']);

    expect(Announcement::count())->toBe(0);
});

test('mengaktifkan menaikkan revisi; menonaktifkan tidak', function () {
    $announcement = savedAnnouncement(['revision' => 2]);

    announcementAdmin()->patch('/dashboard/pengumuman/status', ['active' => true])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Popup aktif. Peserta melihatnya setelah login, atau saat membuka halaman berikutnya.']);

    expect($announcement->fresh())->is_active->toBeTrue()->revision->toBe(3);

    $this->patch('/dashboard/pengumuman/status', ['active' => false])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Popup dinonaktifkan. Peserta tidak melihatnya lagi.']);

    expect($announcement->fresh())->is_active->toBeFalse()->revision->toBe(3);

    $this->patch('/dashboard/pengumuman/status', ['active' => 'bukan'])->assertSessionHasErrors('active');
});
