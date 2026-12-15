<?php

namespace App\Support;

use App\Enums\Education;
use App\Enums\Gender;
use App\Models\Application;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Aturan validasi formulir pendaftaran (docs/teknis/modul/03-formulir.md).
 *
 * - draft(): validasi longgar untuk autosave, per field, hanya tipe & panjang.
 * - personal()/physical(): validasi ketat saat "Lanjut" dan saat "Kirim".
 */
final class ApplicationRules
{
    /** Tempat lahir: huruf, spasi, dan tanda baca umum (mis. "Kab. Magelang"). */
    public const PLACE_PATTERN = "/^[\pL\pM\s'.,()-]+$/u";

    private const YES_NO_FIELDS = [
        'has_scar_tattoo_piercing', 'has_keloid', 'has_scoliosis_xo_legs', 'has_fracture_history',
        'has_eye_condition', 'has_serious_disease', 'has_asthma_tb',
    ];

    private const NOTE_FIELDS = [
        'scar_tattoo_piercing_note', 'keloid_note', 'scoliosis_xo_legs_note',
        'fracture_history_note', 'serious_disease_note', 'asthma_tb_note',
    ];

    private const EYE_FIELDS = ['eye_minus', 'eye_cylinder', 'eye_plus'];

    /**
     * @return array<string, list<mixed>>
     */
    public static function draft(Application $application): array
    {
        $rules = [
            'nik' => ['nullable', 'string', 'regex:/^\d{1,16}$/', self::uniqueNik($application)],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date_format:Y-m-d'],
            'ktp_address' => ['nullable', 'string', 'max:500'],
            'domicile_same_as_ktp' => ['boolean'],
            'domicile_address' => ['nullable', 'string', 'max:500'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'education' => ['nullable', Rule::enum(Education::class)],
            'height_cm' => ['nullable', 'integer', 'between:0,300'],
            'weight_kg' => ['nullable', 'numeric', 'between:0,500'],
        ];

        foreach (self::YES_NO_FIELDS as $field) {
            $rules[$field] = ['nullable', 'boolean'];
        }

        foreach (self::NOTE_FIELDS as $field) {
            $rules[$field] = ['nullable', 'string', 'max:255'];
        }

        foreach (self::EYE_FIELDS as $field) {
            $rules[$field] = ['nullable', 'numeric', 'between:0,20'];
        }

        return $rules;
    }

    /**
     * Langkah 1: data pribadi.
     *
     * @return array<string, list<mixed>>
     */
    public static function personal(Application $application): array
    {
        return [
            'nik' => ['required', 'digits:16', self::uniqueNik($application)],
            'birth_place' => ['required', 'string', 'max:100', 'regex:'.self::PLACE_PATTERN],
            'birth_date' => ['required', 'date_format:Y-m-d', 'after:1940-01-01', 'before:today'],
            'ktp_address' => ['required', 'string', 'min:10', 'max:500'],
            'domicile_same_as_ktp' => ['required', 'boolean'],
            'domicile_address' => ['exclude_if:domicile_same_as_ktp,true', 'required', 'string', 'min:10', 'max:500'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'education' => ['required', Rule::enum(Education::class)],
        ];
    }

    /**
     * Langkah 2: fisik. Keterangan wajib untuk luka/tato/tindik dan
     * skoliosis/kaki X-O jika jawabannya "Ya" (sesuai Overview).
     *
     * @param  array<string, mixed>  $input
     * @return array<string, list<mixed>>
     */
    public static function physical(array $input): array
    {
        $rules = [
            'height_cm' => ['required', 'integer', 'between:100,220'],
            'weight_kg' => ['required', 'numeric', 'between:30,150', 'decimal:0,1'],
        ];

        foreach (self::YES_NO_FIELDS as $field) {
            $rules[$field] = ['required', 'boolean'];
        }

        foreach (self::NOTE_FIELDS as $field) {
            $rules[$field] = ['nullable', 'string', 'max:255'];
        }

        $rules['scar_tattoo_piercing_note'][] = 'required_if_accepted:has_scar_tattoo_piercing';
        $rules['scoliosis_xo_legs_note'][] = 'required_if_accepted:has_scoliosis_xo_legs';

        foreach (self::EYE_FIELDS as $field) {
            $rules[$field] = ['exclude_unless:has_eye_condition,true', 'nullable', 'numeric', 'between:0,20', 'multiple_of:0.25'];
        }

        // Jika "Ya" untuk kondisi mata, minimal satu nilai harus lebih dari 0.
        $rules['has_eye_condition'][] = function (string $attribute, mixed $value, Closure $fail) use ($input): void {
            if (! filter_var($value, FILTER_VALIDATE_BOOL)) {
                return;
            }

            $hasValue = collect(self::EYE_FIELDS)->contains(fn (string $field) => (float) ($input[$field] ?? 0) > 0);

            if (! $hasValue) {
                $fail('Isi minimal salah satu: minus, silinder, atau plus.');
            }
        };

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus 16 digit angka.',
            'nik.regex' => 'NIK hanya boleh berisi angka, maksimal 16 digit.',
            'nik.unique' => 'NIK ini sudah terdaftar. Hubungi admin jika ini NIK milikmu.',
            'birth_place.regex' => 'Tempat lahir hanya boleh berisi huruf.',
            'birth_date.date_format' => 'Tanggal lahir tidak valid.',
            'birth_date.after' => 'Tanggal lahir tidak valid.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'ktp_address.min' => 'Alamat terlalu singkat. Tulis lengkap sesuai KTP.',
            'domicile_address.required' => 'Isi alamat domisili, atau centang "Sama dengan alamat KTP".',
            'domicile_address.min' => 'Alamat domisili terlalu singkat.',
            'gender.required' => 'Pilih jenis kelamin.',
            'education.required' => 'Pilih pendidikan terakhir.',
            'height_cm.integer' => 'Tinggi badan ditulis dalam angka bulat (cm).',
            'height_cm.between' => 'Tinggi badan harus antara 100 dan 220 cm.',
            'weight_kg.between' => 'Berat badan harus antara 30 dan 150 kg.',
            'weight_kg.decimal' => 'Berat badan maksimal 1 angka di belakang koma.',
            'has_*.required' => 'Pilih Ya atau Tidak.',
            '*_note.required_if_accepted' => 'Karena kamu memilih "Ya", mohon tulis keterangannya.',
            'eye_*.between' => 'Nilai harus antara 0 dan 20.',
            'eye_*.multiple_of' => 'Nilai harus kelipatan 0,25 (misalnya 1,25 atau 2,5).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'nik' => 'NIK',
            'birth_place' => 'tempat lahir',
            'birth_date' => 'tanggal lahir',
            'ktp_address' => 'alamat sesuai KTP',
            'domicile_address' => 'alamat domisili',
            'gender' => 'jenis kelamin',
            'education' => 'pendidikan terakhir',
            'height_cm' => 'tinggi badan',
            'weight_kg' => 'berat badan',
            'eye_minus' => 'minus',
            'eye_cylinder' => 'silinder',
            'eye_plus' => 'plus',
        ];
    }

    /**
     * NIK unik di antara pendaftaran yang sudah dikirim (kolom `submitted_nik`).
     */
    private static function uniqueNik(Application $application): Unique
    {
        return Rule::unique('applications', 'submitted_nik')->ignore($application->id);
    }
}
