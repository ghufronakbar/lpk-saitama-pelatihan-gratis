<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Laravolt\Indonesia\Models\City;
use Laravolt\Indonesia\Models\District;
use Laravolt\Indonesia\Models\Province;
use Laravolt\Indonesia\Models\Village;

/**
 * Data wilayah Laravolt untuk dropdown alamat (K-29, docs/riset/06-data-wilayah.md).
 *
 * Kode wilayah berjenjang: provinsi 2 digit → kab/kota 4 → kecamatan 6 → desa 10.
 * Jadi tingkat anak cukup ditentukan dari panjang kode induk.
 */
final class Region
{
    /** Data wilayah hanya berubah saat seeder Laravolt dijalankan ulang. */
    public const CACHE_SECONDS = 86400;

    /** Naikkan jika format nama/isi cache berubah, supaya cache lama tidak terpakai. */
    private const CACHE_VERSION = 1;

    /**
     * Daftar wilayah di bawah $parent (null = semua provinsi), urut nama.
     * Null jika panjang kode induk tidak dikenal.
     *
     * @return list<array{code: string, name: string}>|null
     */
    public static function children(?string $parent): ?array
    {
        $query = self::childQuery($parent);

        if ($query === null) {
            return null;
        }

        $key = sprintf('wilayah:v%d:%s', self::CACHE_VERSION, $parent ?? 'root');

        return Cache::remember($key, self::CACHE_SECONDS, fn () => array_values($query
            ->get(['code', 'name'])
            ->map(fn (Model $region) => [
                'code' => (string) $region->getAttribute('code'),
                'name' => self::format((string) $region->getAttribute('name')),
            ])
            ->sortBy('name', SORT_NATURAL)
            ->all()));
    }

    /**
     * Nama di data Laravolt ditulis kapital semua ("KABUPATEN MAGELANG").
     * Ditampilkan "Kabupaten Magelang"; angka Romawi tetap kapital ("Sukamaju II").
     */
    public static function format(?string $name): string
    {
        if ($name === null || $name === '') {
            return '';
        }

        $title = ucwords(mb_strtolower(trim($name)), " \t-/(.");

        return (string) preg_replace_callback(
            '/\b[ivx]+\b/i',
            fn (array $match) => preg_match('/^(x{0,3})(ix|iv|v?i{0,3})$/i', $match[0]) === 1
                ? strtoupper($match[0])
                : $match[0],
            $title,
        );
    }

    /**
     * @return Builder<Province>|Builder<City>|Builder<District>|Builder<Village>|null
     */
    private static function childQuery(?string $parent): ?Builder
    {
        return match (strlen($parent ?? '')) {
            0 => Province::query(),
            2 => City::query()->where('province_code', $parent),
            4 => District::query()->where('city_code', $parent),
            6, 7 => Village::query()->where('district_code', $parent),
            default => null,
        };
    }
}
