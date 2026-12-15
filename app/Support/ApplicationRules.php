<?php

namespace App\Support;

use App\Enums\Education;
use App\Enums\Gender;
use App\Models\Application;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Laravolt\Indonesia\Models\City;
use Laravolt\Indonesia\Models\District;
use Laravolt\Indonesia\Models\Province;
use Laravolt\Indonesia\Models\Village;

/**
 * Aturan validasi formulir pendaftaran (docs/teknis/modul/03-formulir.md).
 *
 * - draft(): validasi longgar untuk autosave, per field, hanya tipe & panjang.
 * - personal()/physical()/documents(): validasi ketat saat "Lanjut" dan saat "Kirim".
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

    /** Awalan kolom alamat: KTP dan domisili (K-29). */
    private const ADDRESS_PREFIXES = ['ktp', 'domicile'];

    /** Format kode wilayah Laravolt per tingkat (dipakai saat autosave). */
    private const REGION_CODE_PATTERNS = [
        'province_code' => '/^\d{2}$/',
        'city_code' => '/^\d{4}$/',
        'district_code' => '/^\d{6,7}$/',
        'village_code' => '/^\d{10}$/',
    ];

    /**
     * @return array<string, list<mixed>>
     */
    public static function draft(Application $application): array
    {
        $rules = [
            'nik' => ['nullable', 'string', 'regex:/^\d{1,16}$/', self::uniqueNik($application)],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date_format:Y-m-d'],
            'domicile_same_as_ktp' => ['boolean'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'education' => ['nullable', Rule::enum(Education::class)],
            'school_name' => ['nullable', 'string', 'max:150'],
            'height_cm' => ['nullable', 'integer', 'between:0,300'],
            'weight_kg' => ['nullable', 'numeric', 'between:0,500'],
            'bpjs_number' => ['nullable', 'string', 'regex:/^\d{1,13}$/'],
        ];

        foreach (self::ADDRESS_PREFIXES as $prefix) {
            foreach (self::REGION_CODE_PATTERNS as $suffix => $pattern) {
                $rules["{$prefix}_{$suffix}"] = ['nullable', 'string', "regex:{$pattern}"];
            }

            $rules["{$prefix}_rt"] = ['nullable', 'string', 'regex:/^\d{1,3}$/'];
            $rules["{$prefix}_rw"] = ['nullable', 'string', 'regex:/^\d{1,3}$/'];
            $rules["{$prefix}_address"] = ['nullable', 'string', 'max:200'];
        }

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
     * Langkah 1: data pribadi. Alamat domisili dilewati jika "Sama dengan alamat KTP".
     *
     * @param  array<string, mixed>  $input
     * @return array<string, list<mixed>>
     */
    public static function personal(Application $application, array $input): array
    {
        return [
            'nik' => ['required', 'digits:16', self::uniqueNik($application)],
            'birth_place' => ['required', 'string', 'max:100', 'regex:'.self::PLACE_PATTERN],
            'birth_date' => ['required', 'date_format:Y-m-d', 'after:1940-01-01', 'before:today'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'education' => ['required', Rule::enum(Education::class)],
            'school_name' => ['required', 'string', 'min:3', 'max:150'],
            ...self::address('ktp', $input),
            'domicile_same_as_ktp' => ['required', 'boolean'],
            ...array_map(
                fn (array $rules) => ['exclude_if:domicile_same_as_ktp,true', ...$rules],
                self::address('domicile', $input),
            ),
        ];
    }

    /**
     * Langkah 3: berkas. Kelima file dicek terpisah (Application::hasAllDocuments).
     *
     * @return array<string, list<mixed>>
     */
    public static function documents(): array
    {
        return [
            'bpjs_number' => ['required', 'digits:13'],
        ];
    }

    /**
     * Alamat berjenjang (K-29): tiap kode harus ada di tabel wilayah Laravolt
     * dan berada di bawah wilayah induk yang dipilih.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, list<mixed>>
     */
    private static function address(string $prefix, array $input): array
    {
        $parent = fn (string $field): string => is_string($input["{$prefix}_{$field}"] ?? null) ? $input["{$prefix}_{$field}"] : '';

        return [
            "{$prefix}_province_code" => ['required', 'string', Rule::exists(Province::class, 'code')],
            "{$prefix}_city_code" => ['required', 'string', Rule::exists(City::class, 'code')->where('province_code', $parent('province_code'))],
            "{$prefix}_district_code" => ['required', 'string', Rule::exists(District::class, 'code')->where('city_code', $parent('city_code'))],
            "{$prefix}_village_code" => ['required', 'string', Rule::exists(Village::class, 'code')->where('district_code', $parent('district_code'))],
            "{$prefix}_rt" => ['required', 'string', 'regex:/^\d{3}$/'],
            "{$prefix}_rw" => ['required', 'string', 'regex:/^\d{3}$/'],
            "{$prefix}_address" => ['required', 'string', 'min:5', 'max:200'],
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
            'gender.required' => 'Pilih jenis kelamin.',
            'education.required' => 'Pilih pendidikan terakhir.',
            'school_name.required' => 'Isi nama sekolah atau kampus asalmu.',
            'school_name.min' => 'Nama sekolah terlalu singkat.',
            '*_province_code.required' => 'Pilih provinsi.',
            '*_city_code.required' => 'Pilih kabupaten/kota.',
            '*_district_code.required' => 'Pilih kecamatan.',
            '*_village_code.required' => 'Pilih desa/kelurahan.',
            '*_code.regex' => 'Pilihan wilayah tidak valid. Pilih ulang.',
            '*_code.exists' => 'Pilihan wilayah tidak valid. Pilih ulang.',
            '*_rt.required' => 'Isi RT. Tulis 0 jika tidak ada.',
            '*_rw.required' => 'Isi RW. Tulis 0 jika tidak ada.',
            '*_rt.regex' => 'RT berupa angka, maksimal 3 digit.',
            '*_rw.regex' => 'RW berupa angka, maksimal 3 digit.',
            '*_address.required' => 'Isi nama jalan, dusun, atau nomor rumah.',
            '*_address.min' => 'Detail alamat terlalu singkat.',
            'bpjs_number.required' => 'Isi nomor kartu BPJS Kesehatan.',
            'bpjs_number.digits' => 'Nomor BPJS Kesehatan harus 13 digit angka.',
            'bpjs_number.regex' => 'Nomor BPJS Kesehatan hanya angka, maksimal 13 digit.',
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
            'gender' => 'jenis kelamin',
            'education' => 'pendidikan terakhir',
            'school_name' => 'asal sekolah',
            'ktp_address' => 'detail alamat KTP',
            'domicile_address' => 'detail alamat domisili',
            'bpjs_number' => 'nomor BPJS Kesehatan',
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
