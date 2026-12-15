<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Support\Region;
use Illuminate\Http\JsonResponse;

class RegionController extends Controller
{
    /**
     * Pilihan dropdown alamat (K-29): tanpa kode = provinsi; kode provinsi →
     * kab/kota; kode kab/kota → kecamatan; kode kecamatan → desa/kelurahan.
     */
    public function __invoke(?string $code = null): JsonResponse
    {
        $regions = Region::children($code);

        abort_if($regions === null, 404);

        // Data wilayah jarang berubah: browser boleh menyimpannya sehari.
        return response()->json($regions)
            ->header('Cache-Control', 'private, max-age='.Region::CACHE_SECONDS);
    }
}
