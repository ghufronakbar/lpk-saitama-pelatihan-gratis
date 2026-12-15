<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Merapikan input formulir sebelum divalidasi (autosave maupun "Lanjut").
 * Aturan: docs/riset/04-normalisasi-validasi-data.md.
 */
final class ApplicationInput
{
    private const ADDRESS_FIELDS = ['ktp_address', 'domicile_address'];

    private const SINGLE_LINE_FIELDS = [
        'birth_place',
        'scar_tattoo_piercing_note', 'keloid_note', 'scoliosis_xo_legs_note',
        'fracture_history_note', 'serious_disease_note', 'asthma_tb_note',
    ];

    private const DECIMAL_FIELDS = ['weight_kg', 'eye_minus', 'eye_cylinder', 'eye_plus'];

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
                // NIK yang ditempel sering berisi spasi/titik/strip: "3308 0112 …"
                $field === 'nik' => preg_replace('/[\s.\-]+/u', '', $value),
                in_array($field, self::SINGLE_LINE_FIELDS, true) => Str::squish($value),
                in_array($field, self::ADDRESS_FIELDS, true) => self::address($value),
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
     * Alamat boleh multi-baris: tiap baris dirapikan, baris kosong beruntun dipangkas.
     */
    private static function address(string $value): string
    {
        $lines = array_map(Str::squish(...), preg_split('/\R/u', $value) ?: []);

        return trim((string) preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));
    }
}
