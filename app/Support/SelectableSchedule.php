<?php

namespace App\Support;

use App\Models\Application;
use App\Models\SelectionSchedule;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Jadwal yang boleh dipilih untuk seorang pendaftar: yang belum lewat, ditambah
 * jadwalnya sendiri saat ini (walaupun sudah lewat). Dipakai dropdown dan validasi,
 * supaya keduanya selalu sama.
 */
final class SelectableSchedule implements ValidationRule
{
    public function __construct(private readonly Application $application) {}

    /**
     * @return list<SelectionSchedule>
     */
    public static function for(Application $application): array
    {
        return SelectionSchedule::ordered(
            SelectionSchedule::query()->where(fn ($query) => $query
                ->upcoming()
                ->orWhere('id', $application->selection_schedule_id)),
        );
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $schedule = SelectionSchedule::query()->find((int) $value);

        if ($schedule === null) {
            $fail('Jadwal seleksi tidak ditemukan.');
        } elseif ($schedule->isPast() && $schedule->id !== $this->application->selection_schedule_id) {
            $fail('Jadwal seleksi ini sudah lewat.');
        }
    }
}
