<?php

namespace App\Support;

/**
 * Normalisasi & validasi nomor HP/WhatsApp Indonesia.
 *
 * Format simpan: 08… (10–13 digit). Aturan rinci & contoh:
 * docs/riset/04-normalisasi-validasi-data.md.
 */
final class PhoneNumber
{
    /** Pola nomor seluler Indonesia setelah dinormalisasi. */
    public const PATTERN = '/^08[1-9][0-9]{7,10}$/';

    /**
     * Ubah berbagai format input ke bentuk 08…
     *
     * Hasilnya belum tentu valid; cek dengan isValid().
     * Contoh: "+62 812-3456-7890" → "081234567890".
     */
    public static function normalize(?string $input): string
    {
        $input = trim((string) $input);
        $hasPlus = str_starts_with($input, '+');
        $digits = preg_replace('/\D+/', '', $input) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        if ($hasPlus) {
            // Kode negara selain +62 dibiarkan apa adanya agar gagal validasi.
            return '+'.$digits;
        }

        if (str_starts_with($digits, '8')) {
            return '0'.$digits;
        }

        return $digits;
    }

    public static function isValid(?string $normalized): bool
    {
        return is_string($normalized) && preg_match(self::PATTERN, $normalized) === 1;
    }

    /**
     * 081234567890 → 6281234567890 (untuk tautan wa.me).
     */
    public static function toInternational(string $normalized): string
    {
        return str_starts_with($normalized, '0') ? '62'.substr($normalized, 1) : $normalized;
    }

    /**
     * 085181883503 → 0851-8188-3503 (untuk ditampilkan).
     */
    public static function format(string $normalized): string
    {
        return preg_replace('/^(\d{4})(\d{4})(\d+)$/', '$1-$2-$3', $normalized) ?? $normalized;
    }

    public static function whatsAppUrl(string $normalized): string
    {
        return 'https://wa.me/'.self::toInternational($normalized);
    }
}
