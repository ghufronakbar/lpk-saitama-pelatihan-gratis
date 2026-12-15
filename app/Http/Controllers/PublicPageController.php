<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman publik yang boleh diindeks mesin pencari: landing page dan
 * kebijakan privasi. Halaman lain memakai meta `noindex` (lihat app.blade.php).
 */
class PublicPageController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('landing/index', [
            'contact' => $this->contact(),
            'since' => config('lpk.since'),
        ])->withViewData([
            'meta' => [
                // Samakan dengan <Head title> di React agar judul tab tidak berkedip.
                'title' => 'Pelatihan Bahasa Jepang Gratis - '.config('app.name'),
                'robots' => 'index, follow',
            ],
        ]);
    }

    public function privacy(): Response
    {
        return Inertia::render('landing/privacy', [
            'contact' => $this->contact(),
            'legalName' => config('lpk.legal_name'),
            'updatedAt' => '15 Desember 2026',
        ])->withViewData([
            'meta' => [
                'title' => 'Kebijakan Privasi - '.config('app.name'),
                'og_title' => 'Kebijakan Privasi - '.config('lpk.meta.title'),
                'description' => 'Bagaimana LPK Saitama mengumpulkan, memakai, menyimpan, dan melindungi data pendaftar Program Pelatihan Bahasa Jepang Gratis.',
                'robots' => 'index, follow',
            ],
        ]);
    }

    /**
     * @return array{whatsapp: string, address: string, links: array{company: string, lpk: string}}
     */
    private function contact(): array
    {
        return [
            'whatsapp' => config('lpk.whatsapp'),
            'address' => config('lpk.address'),
            'links' => config('lpk.links'),
        ];
    }
}
