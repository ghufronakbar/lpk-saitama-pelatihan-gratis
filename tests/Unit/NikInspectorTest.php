<?php

use App\Enums\Gender;
use App\Support\NikInspector;
use Carbon\CarbonImmutable;

$date = fn (string $value) => CarbonImmutable::parse($value);

it('tidak memberi peringatan untuk NIK yang cocok', function () use ($date) {
    // Laki-laki lahir 12-05-2003
    expect(NikInspector::warnings('3308011205030001', $date('2003-05-12'), Gender::Male))->toBe([]);
    // Perempuan lahir 12-05-2003 → DD + 40 = 52
    expect(NikInspector::warnings('3308015205030001', $date('2003-05-12'), Gender::Female))->toBe([]);
});

it('memperingatkan jika tanggal lahir tidak cocok', function () use ($date) {
    expect(NikInspector::warnings('3308011205030001', $date('2003-05-13'), Gender::Male))
        ->toBe([NikInspector::BIRTH_DATE_MISMATCH]);
});

it('memperingatkan jika jenis kelamin tidak cocok', function () use ($date) {
    expect(NikInspector::warnings('3308011205030001', $date('2003-05-12'), Gender::Female))
        ->toBe([NikInspector::GENDER_MISMATCH]);
});

it('memperingatkan kode provinsi dan tanggal yang mustahil', function () {
    expect(NikInspector::warnings('0908011205030001'))->toBe([NikInspector::PROVINCE]);
    expect(NikInspector::warnings('3308013505030001'))->toBe([NikInspector::INVALID_DATE]);
    expect(NikInspector::warnings('3308011213030001'))->toBe([NikInspector::INVALID_DATE]);
});

it('diam untuk NIK yang belum lengkap atau kosong', function () {
    expect(NikInspector::warnings(null))->toBe([])
        ->and(NikInspector::warnings('3308'))->toBe([]);
});
