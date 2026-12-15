<?php

namespace App\Support;

use App\Enums\Gender;
use Carbon\CarbonInterface;

/**
 * Pemeriksaan lunak NIK (K-18): hasilnya hanya peringatan, tidak memblokir.
 *
 * Struktur NIK: PP KK CC DDMMYY SSSS. Untuk perempuan, DD ditambah 40.
 * Lihat docs/riset/04-normalisasi-validasi-data.md#4-nik-nomor-induk-kependudukan.
 */
final class NikInspector
{
    public const PROVINCE = 'Kode provinsi pada NIK tidak dikenal. Mohon cek kembali NIK-mu.';

    public const INVALID_DATE = 'Bagian tanggal lahir pada NIK tidak valid. Mohon cek kembali NIK-mu.';

    public const BIRTH_DATE_MISMATCH = 'Sepertinya NIK tidak sesuai dengan tanggal lahir. Mohon cek kembali.';

    public const GENDER_MISMATCH = 'Sepertinya NIK tidak sesuai dengan jenis kelamin. Mohon cek kembali.';

    /**
     * @return list<string>
     */
    public static function warnings(?string $nik, ?CarbonInterface $birthDate = null, ?Gender $gender = null): array
    {
        if ($nik === null || preg_match('/^\d{16}$/', $nik) !== 1) {
            return [];
        }

        $warnings = [];
        $province = (int) substr($nik, 0, 2);
        $day = (int) substr($nik, 6, 2);
        $month = (int) substr($nik, 8, 2);
        $year = substr($nik, 10, 2);

        if ($province < 11) {
            $warnings[] = self::PROVINCE;
        }

        $dayIsValid = ($day >= 1 && $day <= 31) || ($day >= 41 && $day <= 71);

        if (! $dayIsValid || $month < 1 || $month > 12) {
            return [...$warnings, self::INVALID_DATE];
        }

        $isFemale = $day > 40;
        $birthDay = $isFemale ? $day - 40 : $day;

        if ($birthDate !== null
            && ($birthDate->day !== $birthDay || $birthDate->month !== $month || $birthDate->format('y') !== $year)) {
            $warnings[] = self::BIRTH_DATE_MISMATCH;
        }

        if ($gender !== null && ($gender === Gender::Female) !== $isFemale) {
            $warnings[] = self::GENDER_MISMATCH;
        }

        return $warnings;
    }
}
