<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Merapikan input formulir sebelum divalidasi (autosave maupun "Lanjut").
 * Aturan: docs/riset/04-normalisasi-validasi-data.md.
 */
final class ApplicationInput
{
    private const SINGLE_LINE_FIELDS = [
        'birth_place', 'school_name', 'ktp_address', 'domicile_address',
        'scar_tattoo_piercing_note', 'keloid_note', 'scoliosis_xo_legs_note',
        'fracture_history_note', 'serious_disease_note', 'asthma_tb_note',
    ];

    private const DECIMAL_FIELDS = ['weight_kg', 'eye_minus', 'eye_cylinder', 'eye_plus'];

    /** Nomor yang sering ditempel dengan spasi/titik/strip: "3308 0112 …", "0001-2345-…". */
    private const DIGIT_FIELDS = ['nik', 'bpjs_number'];

    /** RT/RW ditulis 3 digit seperti di KTP: "1" → "001". */
    private const RT_RW_FIELDS = ['ktp_rt', 'ktp_rw', 'domicile_rt', 'domicile_rw'];

    /**
     * Hanya kunci yang ada di $input yang diproses; kunci lain tidak ditambahkan.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalize(array $input): array
    {
        foreach ($input as $field => $value) {
            if (! is_string($value)) {
                continue;
            }

            $input[$field] = match (true) {
                in_array($field, self::DIGIT_FIELDS, true) => preg_replace('/[\s.\-]+/u', '', $value),
                in_array($field, self::RT_RW_FIELDS, true) => self::rtRw($value),
                in_array($field, self::SINGLE_LINE_FIELDS, true) => Str::squish($value),
                // Desimal boleh pakai koma: "1,25" → "1.25"
                in_array($field, self::DECIMAL_FIELDS, true) => str_replace(',', '.', trim($value)),
                default => trim($value),
            };

            if ($input[$field] === '') {
                $input[$field] = null;
            }
        }

        if (array_key_exists('domicile_same_as_ktp', $input) && $input['domicile_same_as_ktp'] === null) {
            $input['domicile_same_as_ktp'] = false;
        }

        return $input;
    }

    /**
     * "1" → "001", "01" → "001". Selain 1–3 digit dibiarkan supaya validasi menolaknya.
     */
    private static function rtRw(string $value): string
    {
        $value = trim($value);

        return preg_match('/^\d{1,3}$/', $value) === 1 ? str_pad($value, 3, '0', STR_PAD_LEFT) : $value;
    }
}
