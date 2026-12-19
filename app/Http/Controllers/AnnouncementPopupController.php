<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Presenters\AnnouncementPresenter;
use App\Services\AnnouncementImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sisi peserta popup pengumuman (K-52). Isinya dikirim lewat props bersama
 * (AnnouncementPresenter); controller ini hanya untuk gambar dan tombol tutup.
 */
class AnnouncementPopupController extends Controller
{
    /**
     * Gambar/poster. Peserta hanya bisa membukanya selama popup aktif;
     * admin selalu bisa (untuk pratinjau).
     */
    public function image(Request $request, AnnouncementImageStorage $images): StreamedResponse
    {
        $announcement = Announcement::current();

        abort_if($announcement?->image_path === null, 404);
        abort_unless($announcement->is_active || $request->user()?->isAdmin(), 404);

        return $images->response($announcement->image_path);
    }

    /** Peserta menutup popup. */
    public function dismiss(Request $request): Response
    {
        /** @var array{revision: int} $data */
        $data = $request->validate(['revision' => ['required', 'integer', 'min:0']]);

        AnnouncementPresenter::dismiss($request, (int) $data['revision']);

        return response()->noContent();
    }
}
