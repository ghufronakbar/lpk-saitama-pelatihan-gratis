<?php

namespace App\Http\Requests\Admin;

use App\Models\SelectionSchedule;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * Tambah/ubah jadwal seleksi dari dashboard (K-44). Akses admin dijaga middleware role:admin.
 */
class SelectionScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $place = $this->input('place');

        $this->merge([
            'place' => is_string($place) ? Str::squish($place) : $place,
            'description' => self::multiline($this->input('description')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'place' => ['required', 'string', 'min:3', 'max:100'],
            'date' => ['bail', 'required', 'date_format:Y-m-d', $this->notPast(...)],
            'time' => ['nullable', 'date_format:H:i'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Jadwal kembar membuat dua pilihan yang sama persis di dropdown.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $duplicate = SelectionSchedule::query()
                    ->where('place', $this->string('place')->value())
                    ->whereDate('date', $this->string('date')->value())
                    ->when(
                        $this->filled('time'),
                        fn ($query) => $query->where('time', $this->string('time')->value()),
                        fn ($query) => $query->whereNull('time'),
                    )
                    ->when($this->schedule(), fn ($query, SelectionSchedule $schedule) => $query->whereKeyNot($schedule->id))
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add('place', 'Jadwal dengan tempat, tanggal, dan waktu ini sudah ada.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'place.required' => 'Tempat wajib diisi.',
            'place.min' => 'Tempat minimal 3 karakter.',
            'place.max' => 'Tempat maksimal 100 karakter.',
            'date.required' => 'Tanggal wajib diisi.',
            'date.date_format' => 'Tanggal tidak valid.',
            'time.date_format' => 'Waktu tidak valid. Contoh: 09:00.',
            'description.max' => 'Keterangan maksimal 500 karakter.',
        ];
    }

    /**
     * @return array{place: string, date: string, time: string|null, description: string|null}
     */
    public function values(): array
    {
        /** @var array{place: string, date: string, time?: string|null, description?: string|null} $values */
        $values = $this->safe()->only(['place', 'date', 'time', 'description']);

        return ['time' => null, 'description' => null, ...$values];
    }

    /** Tanggal lama boleh tetap dipakai, mis. memperbaiki keterangan jadwal yang sudah lewat. */
    private function notPast(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value < today()->toDateString() && $value !== $this->schedule()?->date->toDateString()) {
            $fail('Tanggal seleksi sudah lewat.');
        }
    }

    private function schedule(): ?SelectionSchedule
    {
        $schedule = $this->route('schedule');

        return $schedule instanceof SelectionSchedule ? $schedule : null;
    }

    /** Rapikan spasi per baris, baris baru dipertahankan. Kosong = null. */
    private static function multiline(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $lines = array_map(Str::squish(...), preg_split('/\R/u', $value) ?: []);
        $text = trim((string) preg_replace('/\n{3,}/', "\n\n", implode("\n", $lines)));

        return $text === '' ? null : $text;
    }
}
