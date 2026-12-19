<?php

namespace App\Http\Middleware;

use App\Presenters\AnnouncementPresenter;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                // Hanya kolom yang dibutuhkan UI (jangan kirim seluruh model ke browser).
                'user' => $request->user()?->only(['id', 'name', 'email', 'phone', 'role']),
            ],
            'lpk' => [
                'name' => config('lpk.name'),
                'whatsapp' => config('lpk.whatsapp'),
            ],
            // Popup pengumuman untuk peserta (K-52). Closure: dihitung hanya saat
            // halaman dirender, dan dilewati pada partial reload yang tidak memintanya.
            // Namanya beda dari props halaman admin `announcement` supaya tidak tertimpa.
            'announcementPopup' => fn () => AnnouncementPresenter::forParticipant($request),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
