<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Popup pengumuman untuk peserta (K-52, docs/teknis/modul/08-pengumuman.md).
 * Hanya ada satu: baris pertama tabel. Admin mengubah isinya dan
 * mengaktifkan/menonaktifkannya dari /dashboard/pengumuman.
 *
 * @property int $id
 * @property bool $is_active
 * @property string $title
 * @property string|null $body
 * @property string|null $image_path
 * @property int|null $image_width
 * @property int|null $image_height
 * @property string|null $cta_label
 * @property string|null $cta_url
 * @property int $revision
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $updater
 */
#[Fillable(['title', 'body', 'cta_label', 'cta_url'])]
class Announcement extends Model
{
    /** Kolom isi: jika salah satunya berubah, revisi naik dan popup tampil lagi. */
    public const CONTENT_FIELDS = ['title', 'body', 'image_path', 'cta_label', 'cta_url'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => false,
        'revision' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'image_width' => 'integer',
            'image_height' => 'integer',
            'revision' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Pengumuman yang dipakai, atau null jika admin belum pernah mengisinya. */
    public static function current(): ?self
    {
        return self::query()->oldest('id')->first();
    }

    /** Ada perubahan isi yang belum disimpan (dibandingkan nilai asli dari database). */
    public function contentIsDirty(): bool
    {
        return $this->isDirty(self::CONTENT_FIELDS);
    }

    /**
     * Isi popup untuk frontend (peserta dan pratinjau admin).
     *
     * @return array{revision: int, title: string, body: string|null, image: array{url: string, width: int|null, height: int|null}|null, cta: array{label: string, url: string}|null}
     */
    public function content(): array
    {
        return [
            'revision' => $this->revision,
            'title' => $this->title,
            'body' => $this->body,
            'image' => $this->image_path === null ? null : [
                // ?v= berubah setiap revisi, jadi browser boleh menyimpan gambarnya lama.
                'url' => route('announcement.image', ['v' => $this->revision], false),
                'width' => $this->image_width,
                'height' => $this->image_height,
            ],
            'cta' => $this->cta_label === null || $this->cta_url === null ? null : [
                'label' => $this->cta_label,
                'url' => $this->cta_url,
            ],
        ];
    }
}
