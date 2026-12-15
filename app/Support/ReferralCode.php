<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Kode referral: huruf besar A–Z dan angka, 3–20 karakter (K-35).
 * Peserta boleh mengetik huruf kecil atau spasi, keduanya dirapikan sebelum dicocokkan.
 */
final class ReferralCode
{
    public const PATTERN = '/^[A-Z0-9]{3,20}$/';

    public const MAX = 20;

    /** Kunci session untuk kode dari tautan ?ref= (lihat CaptureReferralCode). */
    public const SESSION_KEY = 'referral_code';

    public static function normalize(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        return Str::upper(preg_replace('/\s+/u', '', $value) ?? '');
    }

    /** Kode dari tautan, atau null jika bentuknya pasti tidak valid. */
    public static function fromLink(mixed $value): ?string
    {
        $code = self::normalize($value);

        return preg_match(self::PATTERN, $code) === 1 ? $code : null;
    }
}
