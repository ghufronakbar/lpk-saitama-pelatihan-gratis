<?php

namespace App\Presenters;

use App\Enums\DocumentType;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Popup pengumuman untuk peserta (K-52), dibagikan ke semua halaman lewat
 * HandleInertiaRequests.
 *
 * Kapan tampil: setiap sesi login baru (login, daftar, atau masuk lagi lewat
 * "Ingat saya"), dan sekali lagi setiap revisi baru. Peserta yang menutup
 * popup mencatat revisinya di session; logout menghapus session itu.
 */
final class AnnouncementPresenter
{
    /** Revisi yang sudah ditutup peserta di session ini. */
    public const SEEN_KEY = 'announcement.seen';

    /** Penanda acak per session, untuk membedakan sesi login di browser yang sama. */
    public const TOKEN_KEY = 'announcement.token';

    /**
     * @return array<string, mixed>|null
     */
    public static function forParticipant(Request $request): ?array
    {
        $user = $request->user();

        if (! $user instanceof User || $user->isAdmin()) {
            return null;
        }

        $announcement = Announcement::current();

        if ($announcement === null || ! $announcement->is_active) {
            return null;
        }

        $session = $request->session();

        if ($session->get(self::SEEN_KEY) === $announcement->revision) {
            return null;
        }

        if (! is_string($session->get(self::TOKEN_KEY))) {
            $session->put(self::TOKEN_KEY, Str::random(12));
        }

        return [
            ...$announcement->content(),
            // Browser menandai popup yang sudah ditutup dengan kunci ini, supaya
            // tombol Back (props lama dari riwayat) tidak membukanya lagi.
            'key' => $announcement->revision.'-'.$session->get(self::TOKEN_KEY),
            'progress' => self::progress($user),
        ];
    }

    /**
     * Posisi peserta di formulir, untuk checklist "yang belum dilengkapi".
     * Null jika formulirnya sudah dikirim.
     *
     * @return array{current_step: int, documents_uploaded: int, documents_total: int}|null
     */
    public static function progress(User $user): ?array
    {
        $application = $user->application;
        $total = count(DocumentType::cases());

        // Baru daftar dan belum membuka formulir: belum ada baris pendaftaran.
        if ($application === null) {
            return ['current_step' => 1, 'documents_uploaded' => 0, 'documents_total' => $total];
        }

        if (! $application->isEditable()) {
            return null;
        }

        return [
            'current_step' => $application->current_step,
            'documents_uploaded' => $application->documents()->count(),
            'documents_total' => $total,
        ];
    }

    /** Peserta menutup popup: revisi ini tidak ditampilkan lagi di session ini. */
    public static function dismiss(Request $request, int $revision): void
    {
        $request->session()->put(self::SEEN_KEY, $revision);
    }
}
