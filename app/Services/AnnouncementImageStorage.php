<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Exceptions\ImageException;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Gambar/poster popup pengumuman (K-52). Sama seperti berkas peserta: gambar
 * di-decode lalu di-encode ulang ke JPEG tanpa metadata, disimpan di disk
 * `local` (di luar document root), dan disajikan lewat controller.
 * `storage:link` tidak bisa dipakai di cPanel (docs/teknis/03-infra-cpanel.md).
 */
final class AnnouncementImageStorage
{
    public const MAX_KILOBYTES = 5120;

    /** Sisi terpanjang yang disimpan. Cukup tajam untuk poster di layar HP dan laptop. */
    public const MAX_SIDE = 1600;

    /** Lebih tinggi dari berkas peserta karena poster biasanya berisi teks kecil. */
    public const JPEG_QUALITY = 85;

    private const MAX_INPUT_SIDE = 10_000;

    private const MAX_INPUT_PIXELS = 40_000_000;

    /**
     * @return list<string>
     */
    public static function rules(): array
    {
        return ['nullable', 'file', 'max:'.self::MAX_KILOBYTES, 'mimes:jpg,jpeg,png'];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'image.file' => 'Upload gagal. Coba pilih gambar lagi.',
            'image.uploaded' => 'Upload gagal. Ukuran gambar maksimal 5 MB.',
            'image.max' => 'Ukuran gambar maksimal 5 MB.',
            'image.mimes' => 'Format gambar harus JPG atau PNG.',
        ];
    }

    public function disk(): Filesystem
    {
        return Storage::disk('local');
    }

    /**
     * Encode ulang lalu simpan. Mengembalikan path dan ukuran hasilnya.
     *
     * @return array{path: string, width: int, height: int}
     *
     * @throws ValidationException gambar rusak, terlalu besar, atau gagal disimpan
     */
    public function store(UploadedFile $file): array
    {
        $source = (string) $file->getRealPath();
        $size = @getimagesize($source);

        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            throw ValidationException::withMessages(['image' => 'Gambar rusak atau tidak bisa dibaca.']);
        }

        if ($size[0] > self::MAX_INPUT_SIDE || $size[1] > self::MAX_INPUT_SIDE || $size[0] * $size[1] > self::MAX_INPUT_PIXELS) {
            throw ValidationException::withMessages(['image' => 'Resolusi gambar terlalu besar. Perkecil dulu, misalnya ke 2000 px.']);
        }

        try {
            $image = ImageManager::usingDriver(GdDriver::class, autoOrientation: true, decodeAnimation: false, strip: true)
                ->decodePath($source)
                ->scaleDown(self::MAX_SIDE, self::MAX_SIDE);

            $contents = $image->encodeUsingFormat(Format::JPEG, quality: self::JPEG_QUALITY, strip: true)->toString();
        } catch (ImageException) {
            throw ValidationException::withMessages(['image' => 'Gambar rusak atau tidak bisa dibaca.']);
        }

        $path = 'pengumuman/'.Str::lower((string) Str::ulid()).'.jpg';

        if (! $this->disk()->put($path, $contents)) {
            throw ValidationException::withMessages(['image' => 'Gambar gagal disimpan. Coba lagi beberapa saat lagi.']);
        }

        return ['path' => $path, 'width' => $image->width(), 'height' => $image->height()];
    }

    public function delete(?string $path): void
    {
        if ($path !== null) {
            $this->disk()->delete($path);
        }
    }

    /**
     * URL gambar memuat ?v=<revisi>, jadi aman disimpan lama oleh browser.
     * `private`: hanya untuk pengguna yang login, bukan cache bersama.
     */
    public function response(string $path): StreamedResponse
    {
        abort_unless($this->disk()->exists($path), 404);

        return $this->disk()->response($path, 'pengumuman.jpg', [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }
}
