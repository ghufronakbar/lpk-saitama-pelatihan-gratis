<?php

namespace App\Http\Requests\Admin;

use App\Models\Announcement;
use App\Services\AnnouncementImageStorage;
use App\Support\Sanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * Simpan isi popup pengumuman (K-52). Status aktif diubah lewat tombol
 * tersendiri (AnnouncementController::status), bukan dari form ini.
 */
class AnnouncementRequest extends FormRequest
{
    public const TITLE_MAX = 120;

    public const BODY_MAX = 1000;

    public const CTA_LABEL_MAX = 40;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => self::squish($this->input('title')),
            'body' => Sanitizer::multiline($this->input('body')),
            'cta_label' => self::squish($this->input('cta_label')),
            'cta_url' => self::squish($this->input('cta_url')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:'.self::TITLE_MAX],
            'body' => ['nullable', 'string', 'max:'.self::BODY_MAX],
            'image' => AnnouncementImageStorage::rules(),
            'remove_image' => ['boolean'],
            'cta_label' => ['nullable', 'string', 'max:'.self::CTA_LABEL_MAX, 'required_with:cta_url'],
            // Hanya http/https: tautan javascript: dan sejenisnya ditolak.
            'cta_url' => ['nullable', 'string', 'max:500', 'url:http,https', 'required_with:cta_label'],
        ];
    }

    /**
     * Popup tanpa teks dan tanpa gambar tidak berisi apa-apa.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || $this->filled('body') || $this->keepsOrAddsImage()) {
                    return;
                }

                $validator->errors()->add('body', 'Isi teks pengumuman, atau upload gambar/poster.');
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul wajib diisi.',
            'title.max' => 'Judul maksimal '.self::TITLE_MAX.' karakter.',
            'body.max' => 'Isi maksimal '.self::BODY_MAX.' karakter.',
            'cta_label.max' => 'Teks tombol maksimal '.self::CTA_LABEL_MAX.' karakter.',
            'cta_label.required_with' => 'Teks tombol wajib diisi jika link diisi.',
            'cta_url.required_with' => 'Link wajib diisi jika teks tombol diisi.',
            'cta_url.url' => 'Link harus lengkap, diawali https://. Contoh: https://chat.whatsapp.com/…',
            'cta_url.max' => 'Link maksimal 500 karakter.',
            ...AnnouncementImageStorage::messages(),
        ];
    }

    /**
     * @return array{title: string, body: string|null, cta_label: string|null, cta_url: string|null}
     */
    public function content(): array
    {
        /** @var array{title: string, body?: string|null, cta_label?: string|null, cta_url?: string|null} $values */
        $values = $this->safe()->only(['title', 'body', 'cta_label', 'cta_url']);

        return ['body' => null, 'cta_label' => null, 'cta_url' => null, ...$values];
    }

    public function newImage(): ?UploadedFile
    {
        $file = $this->file('image');

        return $file instanceof UploadedFile ? $file : null;
    }

    public function removesImage(): bool
    {
        return $this->boolean('remove_image');
    }

    private function keepsOrAddsImage(): bool
    {
        if ($this->newImage() !== null) {
            return true;
        }

        return ! $this->removesImage() && Announcement::current()?->image_path !== null;
    }

    private static function squish(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = Str::squish($value);

        return $value === '' ? null : $value;
    }
}
