<?php

use App\Support\PhoneNumber;

// Kasus dari docs/riset/04-normalisasi-validasi-data.md
dataset('nomor', [
    'format lokal' => ['081234567890', '081234567890', true],
    '+62 dengan spasi & strip' => ['+62 812-3456-7890', '081234567890', true],
    '62 tanpa plus' => ['6281234567890', '081234567890', true],
    'tanpa 0 di depan' => ['81234567890', '081234567890', true],
    'kurung & spasi' => ['(0812) 3456 7890', '081234567890', true],
    'titik' => ['0812.3456.7890', '081234567890', true],
    'paling pendek (10 digit)' => ['0812345678', '0812345678', true],
    'paling panjang (13 digit)' => ['0812345678901', '0812345678901', true],
    'format ganda +620' => ['+6208123456789', '008123456789', false],
    'telepon rumah' => ['0274123456', '0274123456', false],
    'terlalu pendek' => ['0812345', '0812345', false],
    'terlalu panjang' => ['08123456789012', '08123456789012', false],
    'kode negara lain' => ['+1 555 123 4567', '+15551234567', false],
    'kosong' => ['', '', false],
    'huruf saja' => ['abc', '', false],
]);

it('menormalisasi dan memvalidasi nomor HP', function (string $input, string $expected, bool $valid) {
    $normalized = PhoneNumber::normalize($input);

    expect($normalized)->toBe($expected)
        ->and(PhoneNumber::isValid($normalized))->toBe($valid);
})->with('nomor');

it('membuat tautan wa.me format internasional', function () {
    expect(PhoneNumber::toInternational('081234567890'))->toBe('6281234567890')
        ->and(PhoneNumber::whatsAppUrl('081234567890'))->toBe('https://wa.me/6281234567890');
});
