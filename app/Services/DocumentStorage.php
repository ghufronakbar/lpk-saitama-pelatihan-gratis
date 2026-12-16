<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\ApplicationDocument;
use finfo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Exceptions\ImageException;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Validasi, sanitasi, penyimpanan, dan penyajian berkas peserta.
 *
 * - Gambar di-decode lalu di-encode ulang ke JPEG: hanya piksel yang tersisa,
 *   EXIF (termasuk lokasi GPS) dan isi sisipan (polyglot) terbuang.
 * - PDF disimpan apa adanya setelah lolos heuristik konten aktif.
 * - File ada di disk `local` (storage/app/private), di luar document root,
 *   dengan nama buatan server. Akses hanya lewat controller + policy.
 *
 * Detail & alasan: docs/teknis/modul/04-berkas.md, docs/riset/03-keamanan-berkas-dan-pdp.md.
 */
final class DocumentStorage
{
    /** Batas ukuran upload (KB), lebih kecil dari upload_max_filesize PHP. */
    public const MAX_KILOBYTES = 5120;

    /** Sisi terpanjang gambar yang disimpan. */
    public const MAX_SIDE = 2000;

    public const JPEG_QUALITY = 82;

    /** Batas gambar masukan sebelum di-decode, supaya GD tidak kehabisan memori. */
    private const MAX_INPUT_SIDE = 10_000;

    private const MAX_INPUT_PIXELS = 40_000_000;

    /** Nama PDF yang menandakan konten aktif (skrip, peluncuran aplikasi, file sisipan). */
    private const PDF_ACTIVE_CONTENT = '/\/(?:JavaScript|JS|Launch|EmbeddedFiles?|RichMedia)(?![A-Za-z0-9])/';

    /** Batas total hasil dekompresi stream PDF yang diperiksa (anti zip bomb). */
    private const PDF_INFLATE_BUDGET = 30 * 1024 * 1024;

    public const IMAGE_MIMES = ['image/jpeg', 'image/png'];

    public const PDF_MIME = 'application/pdf';

    /**
     * Aturan validasi Laravel untuk field `file`. `mimes` memeriksa isi file
     * (finfo), bukan ekstensi atau Content-Type kiriman browser.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:'.self::MAX_KILOBYTES, 'mimes:jpg,jpeg,png,pdf'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'file.required' => 'Pilih file terlebih dahulu.',
            'file.file' => 'Upload gagal. Coba pilih file lagi.',
            'file.uploaded' => 'Upload gagal. Ukuran file maksimal 5 MB.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
            'file.mimes' => 'Format harus JPG, PNG, atau PDF.',
        ];
    }

    public function disk(): Filesystem
    {
        return Storage::disk('local');
    }

    /**
     * Simpan (atau ganti) berkas satu jenis. File lama dihapus setelah
     * data baru tersimpan.
     *
     * @throws ValidationException file tidak lolos pemeriksaan isi
     * @throws AuthorizationException pendaftaran sudah dikirim
     */
    public function store(Application $application, DocumentType $type, UploadedFile $file): ApplicationDocument
    {
        // MIME dari isi file, bukan dari nama atau Content-Type kiriman browser.
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file((string) $file->getRealPath());

        [$contents, $mime, $extension] = in_array($mime, self::IMAGE_MIMES, true)
            ? [$this->reencodeImage((string) $file->getRealPath()), 'image/jpeg', 'jpg']
            : [$this->checkPdf((string) $file->getRealPath(), $mime), self::PDF_MIME, 'pdf'];

        $path = sprintf('berkas/%s/%s-%s.%s', $application->ulid, $type->value, Str::lower((string) Str::ulid()), $extension);

        if (! $this->disk()->put($path, $contents)) {
            throw ValidationException::withMessages(['file' => 'Berkas gagal disimpan. Coba lagi beberapa saat lagi.']);
        }

        try {
            [$document, $oldPath] = DB::transaction(function () use ($application, $type, $path, $mime, $extension, $contents, $file) {
                // Dikunci bersama SubmitController: upload & kirim tidak bisa balapan.
                $locked = Application::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();

                if (! $locked->isEditable()) {
                    throw new AuthorizationException('Pendaftaran sudah dikirim dan tidak bisa diubah lagi.');
                }

                $document = $locked->documents()->where('type', $type)->first() ?? $locked->documents()->make(['type' => $type]);
                $oldPath = $document->exists ? $document->path : null;

                $document->fill([
                    'path' => $path,
                    'original_name' => self::cleanName($file->getClientOriginalName(), $type, $extension),
                    'mime' => $mime,
                    'size_bytes' => strlen($contents),
                ])->save();

                // Ganti file = ada perubahan pada pendaftaran (dipakai sinkron & autosave).
                $locked->touch();

                return [$document, $oldPath];
            });
        } catch (Throwable $exception) {
            $this->disk()->delete($path);

            throw $exception;
        }

        if ($oldPath !== null && $oldPath !== $path) {
            $this->disk()->delete($oldPath);
        }

        return $document;
    }

    /**
     * @throws AuthorizationException pendaftaran sudah dikirim
     */
    public function delete(Application $application, ApplicationDocument $document): void
    {
        DB::transaction(function () use ($application, $document) {
            $locked = Application::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isEditable()) {
                throw new AuthorizationException('Pendaftaran sudah dikirim dan tidak bisa diubah lagi.');
            }

            $document->delete();
            $locked->touch();
        });

        $this->disk()->delete($document->path);
    }

    /**
     * Hapus semua file milik satu pendaftaran. Dipakai saat pesertanya dihapus,
     * jadi tidak memeriksa status dan tidak menyentuh database.
     *
     * @param  list<string>  $paths  path yang tercatat di application_documents
     */
    public function deleteAll(Application $application, array $paths): void
    {
        $this->disk()->delete($paths);
        $this->disk()->deleteDirectory('berkas/'.$application->ulid);
    }

    /**
     * Sajikan berkas dengan header aman. Tipe konten diambil dari database,
     * bukan ditebak browser (nosniff).
     */
    public function response(ApplicationDocument $document, string $downloadName, bool $download = false): StreamedResponse
    {
        abort_unless($this->disk()->exists($document->path), 404);

        return $this->disk()->response(
            $document->path,
            $downloadName,
            [
                'Content-Type' => $document->mime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
                // Dokumen di-sandbox dan tanpa sumber eksternal. Viewer PDF Chromium
                // tetap bisa menampilkannya (diuji di Fase 4); browser lain dicek di Fase 6.
                'Content-Security-Policy' => "sandbox; default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; object-src 'self'",
            ],
            $download ? 'attachment' : 'inline',
        );
    }

    /**
     * Decode lalu encode ulang gambar ke JPEG (maks. 2000 px, tanpa metadata).
     */
    private function reencodeImage(string $path): string
    {
        $size = @getimagesize($path);

        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            throw ValidationException::withMessages(['file' => 'Gambar rusak atau tidak bisa dibaca. Coba foto ulang.']);
        }

        if ($size[0] > self::MAX_INPUT_SIDE || $size[1] > self::MAX_INPUT_SIDE || $size[0] * $size[1] > self::MAX_INPUT_PIXELS) {
            throw ValidationException::withMessages(['file' => 'Resolusi gambar terlalu besar. Coba foto ulang dengan kamera biasa.']);
        }

        try {
            $image = ImageManager::usingDriver(GdDriver::class, autoOrientation: true, decodeAnimation: false, strip: true)
                ->decodePath($path);

            return $image->scaleDown(self::MAX_SIDE, self::MAX_SIDE)
                ->encodeUsingFormat(Format::JPEG, quality: self::JPEG_QUALITY, strip: true)
                ->toString();
        } catch (ImageException) {
            throw ValidationException::withMessages(['file' => 'Gambar rusak atau tidak bisa dibaca. Coba foto ulang.']);
        }
    }

    /**
     * Pastikan file benar-benar PDF dan tidak berisi konten aktif.
     * Ini heuristik: PDF tetap dibuka di viewer browser yang tidak
     * menjalankan aksi berbahaya.
     */
    private function checkPdf(string $path, string $mime): string
    {
        $contents = (string) file_get_contents($path);

        if ($mime !== self::PDF_MIME || ! str_starts_with($contents, '%PDF-')) {
            throw ValidationException::withMessages(['file' => 'Format harus JPG, PNG, atau PDF.']);
        }

        if (self::containsActiveContent($contents)) {
            throw ValidationException::withMessages([
                'file' => 'PDF ini berisi skrip atau file sisipan sehingga tidak bisa diterima. Upload hasil scan biasa atau foto berkasnya.',
            ]);
        }

        return $contents;
    }

    public static function containsActiveContent(string $pdf): bool
    {
        if (preg_match(self::PDF_ACTIVE_CONTENT, self::decodeNames($pdf)) === 1) {
            return true;
        }

        // Kata kunci juga bisa tersembunyi di object stream terkompresi (PDF 1.5+).
        $budget = self::PDF_INFLATE_BUDGET;
        preg_match_all('/stream\r?\n(.*?)\r?\n?endstream/s', $pdf, $matches);

        foreach ($matches[1] as $stream) {
            if ($budget <= 0) {
                break;
            }

            $inflated = @zlib_decode($stream, $budget);

            if ($inflated === false) {
                continue;
            }

            $budget -= strlen($inflated);

            if (preg_match(self::PDF_ACTIVE_CONTENT, self::decodeNames($inflated)) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Nama PDF boleh memakai escape heksadesimal (/J#61vaScript = /JavaScript).
     */
    private static function decodeNames(string $pdf): string
    {
        return (string) preg_replace_callback(
            '/\/[^\s\/\[\]<>(){}%]*#[0-9A-Fa-f]{2}[^\s\/\[\]<>(){}%]*/',
            fn (array $match) => (string) preg_replace_callback(
                '/#([0-9A-Fa-f]{2})/',
                fn (array $hex) => chr((int) hexdec($hex[1])),
                $match[0],
            ),
            $pdf,
        );
    }

    /**
     * Nama asli hanya untuk ditampilkan. Karakter aneh dibuang, ekstensi
     * disesuaikan dengan file yang benar-benar disimpan.
     */
    private static function cleanName(string $name, DocumentType $type, string $extension): string
    {
        $base = pathinfo($name, PATHINFO_FILENAME);
        $base = trim((string) preg_replace('/[^\pL\pN ._()-]+/u', '-', $base), ' .-');
        $base = Str::limit($base, 80, '');

        return ($base === '' ? $type->value : $base).'.'.$extension;
    }
}
