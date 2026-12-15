<?php

use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

/**
 * JPEG asli (dibuat GD) dengan segmen EXIF dan komentar berisi kode PHP,
 * meniru foto HP yang membawa metadata atau file polyglot.
 */
function jpegWithPayload(int $width = 800, int $height = 600): UploadedFile
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 30, 90, 160));
    ob_start();
    imagejpeg($image, null, 90);
    $jpeg = (string) ob_get_clean();

    $tiff = "II*\x00\x08\x00\x00\x00\x00\x00\x00\x00\x00\x00";
    $exif = "Exif\x00\x00".$tiff;
    $app1 = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;
    $comment = '<?php echo "polyglot"; ?> GPS-RAHASIA';
    $com = "\xFF\xFE".pack('n', strlen($comment) + 2).$comment;

    $contents = substr($jpeg, 0, 2).$app1.$com.substr($jpeg, 2);

    return realUpload('Foto KTP (1).JPG', $contents);
}

/**
 * File upload "asli" dari isi tertentu. Berbeda dengan UploadedFile::fake(),
 * MIME-nya dideteksi dari isi file (finfo), sama seperti di production.
 */
function realUpload(string $name, string $contents): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'upl');
    file_put_contents($path, $contents);

    return new UploadedFile($path, $name, null, UPLOAD_ERR_OK, true);
}

function pdfFile(string $body = '', string $name = 'akta.pdf'): UploadedFile
{
    return realUpload(
        $name,
        "%PDF-1.4\n1 0 obj\n<< /Type /Catalog {$body} >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n",
    );
}

function upload(User $user, string $type, UploadedFile $file)
{
    return test()->actingAs($user)->postJson("/form/berkas/{$type}", ['file' => $file]);
}

test('foto JPG tersimpan sebagai JPEG baru tanpa EXIF dan tanpa isi sisipan', function () {
    $user = User::factory()->create();

    upload($user, 'ktp', jpegWithPayload())
        ->assertOk()
        ->assertJsonPath('document.type', 'ktp')
        ->assertJsonPath('document.file.name', 'Foto KTP (1).jpg')
        ->assertJsonPath('document.file.mime', 'image/jpeg');

    $document = $user->fresh()->application->documents()->sole();
    $stored = Storage::disk('local')->get($document->path);

    expect($document->type)->toBe(DocumentType::Ktp)
        ->and($document->path)->toStartWith('berkas/'.$user->application->ulid.'/ktp-')
        ->and($document->path)->toEndWith('.jpg')
        ->and($document->size_bytes)->toBe(strlen($stored))
        ->and(substr($stored, 0, 2))->toBe("\xFF\xD8")
        ->and($stored)->not->toContain('Exif')
        ->and($stored)->not->toContain('<?php')
        ->and($stored)->not->toContain('GPS-RAHASIA');
});

test('gambar besar diperkecil ke maksimal 2000 px', function () {
    $user = User::factory()->create();

    upload($user, 'kk', UploadedFile::fake()->image('kk.jpg', 3000, 1500))->assertOk();

    $stored = Storage::disk('local')->get($user->fresh()->application->documents()->sole()->path);
    [$width, $height] = getimagesizefromstring($stored);

    expect([$width, $height])->toBe([2000, 1000]);
});

test('PNG diterima dan disimpan sebagai JPEG', function () {
    $user = User::factory()->create();

    upload($user, 'bpjs', UploadedFile::fake()->image('Screenshot JKN.png', 400, 800))
        ->assertOk()
        ->assertJsonPath('document.file.name', 'Screenshot JKN.jpg')
        ->assertJsonPath('document.file.mime', 'image/jpeg');
});

test('PDF valid disimpan apa adanya', function () {
    $user = User::factory()->create();
    $pdf = pdfFile();

    upload($user, 'akta', $pdf)->assertOk()->assertJsonPath('document.file.mime', 'application/pdf');

    $document = $user->fresh()->application->documents()->sole();
    expect($document->path)->toEndWith('.pdf')
        ->and(Storage::disk('local')->get($document->path))->toBe(file_get_contents($pdf->getRealPath()));
});

test('file PHP yang diganti nama menjadi .jpg ditolak', function () {
    $user = User::factory()->create();

    upload($user, 'ktp', realUpload('ktp.jpg', '<?php system($_GET["c"]); ?>'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['file' => 'Format harus JPG, PNG, atau PDF.']);

    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('PDF berisi JavaScript ditolak, termasuk yang disamarkan', function (string $body) {
    $user = User::factory()->create();

    upload($user, 'akta', pdfFile($body))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('file');

    expect(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'JavaScript' => ['/OpenAction << /S /JavaScript /JS (app.alert(1)) >>'],
    'escape heksadesimal' => ['/OpenAction << /S /J#61vaScript /J#53 (app.alert(1)) >>'],
    'Launch' => ['/OpenAction << /S /Launch /F (cmd.exe) >>'],
    'file sisipan' => ['/Names << /EmbeddedFiles 2 0 R >>'],
    'di dalam stream terkompresi' => [">>\nstream\n".gzcompress('<< /S /JavaScript /JS (app.alert(1)) >>')."\nendstream\n<<"],
]);

test('file lebih dari 5 MB ditolak dengan pesan bahasa Indonesia', function () {
    $user = User::factory()->create();

    upload($user, 'ijazah', UploadedFile::fake()->create('ijazah.pdf', 6 * 1024, 'application/pdf'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['file' => 'Ukuran file maksimal 5 MB.']);
});

test('gambar dengan resolusi raksasa ditolak sebelum di-decode', function () {
    $user = User::factory()->create();

    upload($user, 'ktp', UploadedFile::fake()->image('ktp.png', 10_001, 10))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('file');
});

test('upload ulang mengganti file dan menghapus file lama dari disk', function () {
    $user = User::factory()->create();

    upload($user, 'ktp', UploadedFile::fake()->image('lama.jpg'))->assertOk();
    $oldPath = $user->fresh()->application->documents()->sole()->path;

    upload($user, 'ktp', pdfFile(name: 'baru.pdf'))->assertOk();
    $document = $user->fresh()->application->documents()->sole();

    expect($document->path)->not->toBe($oldPath)
        ->and($document->original_name)->toBe('baru.pdf')
        ->and(Storage::disk('local')->exists($oldPath))->toBeFalse()
        ->and(Storage::disk('local')->allFiles())->toBe([$document->path]);
});

test('jenis berkas yang tidak dikenal menghasilkan 404', function () {
    $user = User::factory()->create();

    upload($user, 'paspor', UploadedFile::fake()->image('x.jpg'))->assertNotFound();
    $this->actingAs($user)->get('/form/berkas/..%2F..%2F.env')->assertNotFound();
});

test('berkas disajikan dengan header aman, inline atau unduhan', function () {
    $user = User::factory()->create();
    upload($user, 'ktp', UploadedFile::fake()->image('ktp.jpg'))->assertOk();

    $response = $this->actingAs($user)->get('/form/berkas/ktp')->assertOk();
    expect($response->headers->get('Content-Type'))->toBe('image/jpeg')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Content-Disposition'))->toStartWith('inline')
        ->and($response->headers->get('Content-Security-Policy'))->toStartWith('sandbox;')
        ->and($response->headers->get('Content-Security-Policy'))->toContain("default-src 'none'");

    $download = $this->actingAs($user)->get('/form/berkas/ktp?download=1')->assertOk();
    expect($download->headers->get('Content-Disposition'))->toContain('attachment')
        ->and($download->headers->get('Content-Disposition'))->toContain('KTP.jpg');
});

test('peserta tidak bisa membuka berkas peserta lain', function () {
    $this->get('/form/berkas/ktp')->assertRedirect('/login');

    $owner = User::factory()->create();
    upload($owner, 'ktp', UploadedFile::fake()->image('ktp.jpg'))->assertOk();
    $other = User::factory()->create();

    // Rute selalu memakai pendaftaran milik user yang login: tidak ada cara menunjuk milik orang lain.
    $this->actingAs($other)->get('/form/berkas/ktp')->assertNotFound();
    // Admin melihat berkas lewat dashboard (Fase 5), bukan lewat rute peserta.
    $this->actingAs(User::factory()->admin()->create())->get('/form/berkas/ktp')->assertRedirect('/dashboard');
});

test('hapus berkas menghapus data dan file', function () {
    $user = User::factory()->create();
    upload($user, 'kk', UploadedFile::fake()->image('kk.jpg'))->assertOk();
    $path = $user->fresh()->application->documents()->sole()->path;

    $this->actingAs($user)->deleteJson('/form/berkas/kk')
        ->assertOk()
        ->assertJsonPath('document.file', null);

    expect(ApplicationDocument::count())->toBe(0)
        ->and(Storage::disk('local')->exists($path))->toBeFalse();

    $this->actingAs($user)->deleteJson('/form/berkas/kk')->assertNotFound();
});

test('upload dan hapus ditolak setelah pendaftaran dikirim', function () {
    $application = Application::factory()->submitted()->create();
    $count = ApplicationDocument::count();

    upload($application->user, 'ktp', UploadedFile::fake()->image('ktp.jpg'))->assertForbidden();
    $this->actingAs($application->user)->deleteJson('/form/berkas/ktp')->assertForbidden();

    expect(ApplicationDocument::count())->toBe($count)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('upload dibatasi 20 per menit', function () {
    $user = User::factory()->create();

    foreach (range(1, 20) as $i) {
        upload($user, 'ktp', pdfFile())->assertOk();
    }

    upload($user, 'ktp', pdfFile())->assertTooManyRequests();
});

test('halaman formulir menampilkan berkas yang sudah diupload', function () {
    $user = User::factory()->create();
    upload($user, 'akta', pdfFile(name: 'Akta Budi.pdf'))->assertOk();

    $this->actingAs($user)->get('/form')->assertInertia(fn ($page) => $page
        ->where('documents.2.type', 'akta')
        ->where('documents.2.file.name', 'Akta Budi.pdf')
        ->where('documents.2.file.url', fn (string $url) => str_starts_with($url, '/form/berkas/akta?v='))
        ->where('documents.0.file', null));
});
