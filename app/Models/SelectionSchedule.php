<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\SelectionScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tempat + jadwal seleksi, satu data (K-44). Dipilih admin saat status
 * pendaftar diubah menjadi "Seleksi" (docs/teknis/modul/07-seleksi.md).
 *
 * @property int $id
 * @property string $place
 * @property CarbonImmutable $date
 * @property string|null $time Format "H:i", atau null jika belum ditentukan.
 * @property string|null $description Keterangan, terlihat oleh peserta.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read int|null $applications_count
 */
#[Fillable(['place', 'date', 'time', 'description'])]
class SelectionSchedule extends Model
{
    /** @use HasFactory<SelectionScheduleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /**
     * MySQL mengembalikan "09:00:00"; detiknya tidak dipakai.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function time(): Attribute
    {
        return Attribute::get(fn (?string $value) => $value === null ? null : substr($value, 0, 5));
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * Belum lewat. Hari ini masih termasuk.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereDate('date', '>=', CarbonImmutable::today());
    }

    public function isPast(): bool
    {
        return $this->date->lessThan(CarbonImmutable::today());
    }

    /** "09:00" → "09.00" */
    public function timeLabel(): ?string
    {
        return $this->time === null ? null : str_replace(':', '.', $this->time);
    }

    /** Label dropdown: "Magelang, 25 Desember 2026" atau "Magelang, 25 Desember 2026, pukul 09.00". */
    public function label(): string
    {
        $label = "{$this->place}, {$this->date->translatedFormat('j F Y')}";

        return $this->time === null ? $label : "{$label}, pukul {$this->timeLabel()}";
    }

    /**
     * Data yang dikirim ke frontend (dashboard & ruang tunggu peserta).
     *
     * @return array{id: int, label: string, place: string, date: string, time: string|null, description: string|null, is_past: bool}
     */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label(),
            'place' => $this->place,
            'date' => $this->date->toDateString(),
            'time' => $this->time,
            'description' => $this->description,
            'is_past' => $this->isPast(),
        ];
    }

    /**
     * Semua jadwal, urut: yang akan datang (terdekat dulu), lalu yang sudah lewat (terbaru dulu).
     *
     * @param  Builder<self>  $query
     * @return list<self>
     */
    public static function ordered(Builder $query): array
    {
        [$past, $upcoming] = $query->orderBy('date')->orderBy('time')->orderBy('place')->orderBy('id')->get()
            ->partition(fn (self $schedule) => $schedule->isPast());

        return [...$upcoming->all(), ...$past->reverse()->all()];
    }
}
