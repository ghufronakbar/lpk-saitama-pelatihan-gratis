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
}
