<?php

use App\Support\Region;

it('merapikan nama wilayah yang ditulis kapital semua', function (string $raw, string $expected) {
    expect(Region::format($raw))->toBe($expected);
})->with([
    ['KABUPATEN MAGELANG', 'Kabupaten Magelang'],
    ['DAERAH KHUSUS IBUKOTA JAKARTA', 'Daerah Khusus Ibukota Jakarta'],
    // Angka Romawi tetap kapital.
    ['SUKAMAJU II', 'Sukamaju II'],
    ['MATANG GLUMPANG DUA MNS. TIMU (X)', 'Matang Glumpang Dua Mns. Timu (X)'],
    ['I/II', 'I/II'],
    // Tanda hubung, titik, dan apostrof.
    ['ORO-ORO OMBO', 'Oro-Oro Ombo'],
    ['P.O. MANDUAMAS', 'P.O. Manduamas'],
    ["SA'DAN", "Sa'dan"],
]);

it('nama kosong tetap kosong', function () {
    expect(Region::format(null))->toBe('')
        ->and(Region::format(''))->toBe('');
});
