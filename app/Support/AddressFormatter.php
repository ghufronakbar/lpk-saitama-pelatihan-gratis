<?php

namespace App\Support;

/**
 * Baris alamat untuk export: "Jl. Melati No. 12, RT 001/RW 002".
 * Wilayah (desa s.d. provinsi) ditulis di kolom terpisah.
 */
final class AddressFormatter
{
    public static function street(mixed $detail, mixed $rt, mixed $rw): ?string
    {
        $rtRw = implode('/', array_filter([
            self::filled($rt) ? "RT {$rt}" : null,
            self::filled($rw) ? "RW {$rw}" : null,
        ]));

        $line = implode(', ', array_filter([self::filled($detail) ? $detail : null, $rtRw !== '' ? $rtRw : null]));

        return $line === '' ? null : $line;
    }

    /** @phpstan-assert-if-true string $value */
    private static function filled(mixed $value): bool
    {
        return is_string($value) && $value !== '';
    }
}
