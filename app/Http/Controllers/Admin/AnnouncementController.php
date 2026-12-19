<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AnnouncementRequest;
use App\Models\Announcement;
use App\Services\AnnouncementImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Kelola popup pengumuman untuk peserta (K-52, docs/teknis/modul/08-pengumuman.md).
 * Hanya satu pengumuman: isinya diubah di sini, lalu diaktifkan/dinonaktifkan.
 */
class AnnouncementController extends Controller
{
    public function __construct(private readonly AnnouncementImageStorage $images) {}

    public function edit(): Response
    {
        $announcement = Announcement::current()?->load('updater:id,name');

        return Inertia::render('admin/announcement/edit', [
            'announcement' => $announcement === null ? null : [
                ...$announcement->content(),
                'is_active' => $announcement->is_active,
                'updated_at' => $announcement->updated_at?->toIso8601String(),
                'updated_by' => $announcement->updater?->name,
            ],
            'limits' => [
                'title' => AnnouncementRequest::TITLE_MAX,
                'body' => AnnouncementRequest::BODY_MAX,
                'cta_label' => AnnouncementRequest::CTA_LABEL_MAX,
                'image_kilobytes' => AnnouncementImageStorage::MAX_KILOBYTES,
            ],
        ]);
    }

    /**
     * Simpan isi. Jika ada yang berubah, revisi naik: peserta yang sedang
     * login melihat popup ini lagi (jika aktif).
     */
    public function update(AnnouncementRequest $request): RedirectResponse
    {
        $announcement = Announcement::current() ?? new Announcement;
        $oldImage = $announcement->image_path;
        $newImage = $request->newImage() === null ? null : $this->images->store($request->newImage());

        $announcement->fill($request->content());

        if ($newImage !== null) {
            $announcement->forceFill([
                'image_path' => $newImage['path'],
                'image_width' => $newImage['width'],
                'image_height' => $newImage['height'],
            ]);
        } elseif ($request->removesImage()) {
            $announcement->forceFill(['image_path' => null, 'image_width' => null, 'image_height' => null]);
        }

        if (! $announcement->contentIsDirty()) {
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Tidak ada perubahan.']);

            return to_route('dashboard.announcement.edit');
        }

        $announcement->forceFill([
            'revision' => $announcement->revision + 1,
            'updated_by' => $request->user()?->id,
        ]);

        try {
            $announcement->save();
        } catch (Throwable $exception) {
            $this->images->delete($newImage['path'] ?? null);

            throw $exception;
        }

        if ($oldImage !== null && $oldImage !== $announcement->image_path) {
            $this->images->delete($oldImage);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $announcement->is_active
                ? 'Pengumuman disimpan. Peserta yang sedang login akan melihatnya lagi.'
                : 'Pengumuman disimpan. Popup masih nonaktif.',
        ]);

        return to_route('dashboard.announcement.edit');
    }

    /**
     * Aktifkan / nonaktifkan. Mengaktifkan menaikkan revisi, jadi semua peserta
     * melihatnya, termasuk yang sudah menutup versi sebelumnya.
     */
    public function status(Request $request): RedirectResponse
    {
        $active = $request->validate(['active' => ['required', 'boolean']])['active'];
        $active = filter_var($active, FILTER_VALIDATE_BOOL);
        $announcement = Announcement::current();

        if ($announcement === null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Isi dan simpan pengumumannya dulu, baru aktifkan.']);

            return to_route('dashboard.announcement.edit');
        }

        if ($announcement->is_active !== $active) {
            $announcement->forceFill([
                'is_active' => $active,
                'revision' => $active ? $announcement->revision + 1 : $announcement->revision,
                'updated_by' => $request->user()?->id,
            ])->save();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $active
                ? 'Popup aktif. Peserta melihatnya setelah login, atau saat membuka halaman berikutnya.'
                : 'Popup dinonaktifkan. Peserta tidak melihatnya lagi.',
        ]);

        return to_route('dashboard.announcement.edit');
    }
}
