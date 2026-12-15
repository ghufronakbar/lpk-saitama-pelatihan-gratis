<?php

use App\Models\ApplicationDocument;
use Illuminate\Support\Facades\Storage;

test('perintah prune menghapus file yatim yang sudah lama saja', function () {
    $disk = Storage::fake('local');
    $document = ApplicationDocument::factory()->create();
    $disk->put($document->path, 'tercatat');
    $disk->put('berkas/01ORPHANLAMA/ktp-lama.jpg', 'yatim');
    $disk->put('berkas/01ORPHANBARU/ktp-baru.jpg', 'baru');
    touch($disk->path($document->path), now()->subDay()->getTimestamp());
    touch($disk->path('berkas/01ORPHANLAMA/ktp-lama.jpg'), now()->subDay()->getTimestamp());

    $this->artisan('app:prune-orphan-documents', ['--dry-run' => true])->assertSuccessful();
    expect($disk->exists('berkas/01ORPHANLAMA/ktp-lama.jpg'))->toBeTrue();

    $this->artisan('app:prune-orphan-documents')
        ->expectsOutputToContain('Dihapus: 1 file.')
        ->assertSuccessful();

    expect($disk->exists($document->path))->toBeTrue()
        ->and($disk->exists('berkas/01ORPHANLAMA/ktp-lama.jpg'))->toBeFalse()
        ->and($disk->directoryExists('berkas/01ORPHANLAMA'))->toBeFalse()
        ->and($disk->exists('berkas/01ORPHANBARU/ktp-baru.jpg'))->toBeTrue();
});
