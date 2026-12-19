<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Sanitasi input teks sebelum validasi.
 * Lihat docs/riset/04-normalisasi-validasi-data.md.
 */
final class Sanitizer
{
    /** Pola nama: huruf (termasuk beraksen), spasi, ' . , - */
    public const NAME_PATTERN = "/^[\pL\pM\s'.,-]+$/u";

    /**
     * Trim + spasi beruntun jadi satu. Kapitalisasi tidak diubah.
     */
    public static function name(?string $value): string
    {
        return Str::squish((string) $value);
    }

    public static function email(?string $value): string
    {
        return Str::lower(trim((string) $value));
    }

    /**
     * Teks bebas beberapa baris: spasi dirapikan per baris, baris baru
     * dipertahankan, paling banyak satu baris kosong berturut-turut.
     * Kosong = null. Selain string dikembalikan apa adanya untuk validasi.
     */
    public static function multiline(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $lines = array_map(Str::squish(...), preg_split('/\R/u', $value) ?: []);
        $text = trim((string) preg_replace('/\n{3,}/', "\n\n", implode("\n", $lines)));

        return $text === '' ? null : $text;
    }
}
