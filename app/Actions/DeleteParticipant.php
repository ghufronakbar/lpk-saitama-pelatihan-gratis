<?php

namespace App\Actions;

use App\Models\Application;
use App\Services\DocumentStorage;
use Illuminate\Support\Facades\DB;

/**
 * Hapus permanen seorang peserta (K-49): akun, pendaftaran, riwayat status, dan berkasnya.
 * Email, nomor WhatsApp, dan NIK-nya bisa dipakai mendaftar lagi.
 */
final class DeleteParticipant
{
    public function __construct(private readonly DocumentStorage $storage) {}

    public function handle(Application $application): void
    {
        $paths = DB::transaction(function () use ($application): array {
            // Dikunci seperti upload & kirim: upload yang sedang berjalan akan gagal
            // dan membersihkan filenya sendiri (DocumentStorage::store).
            $locked = Application::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
            $user = $locked->user;
            $paths = array_values($locked->documents()->pluck('path')->all());

            // Dua tabel ini tidak punya foreign key ke users.
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            // applications, application_documents, dan application_status_logs ikut terhapus (cascade).
            $user->delete();

            return $paths;
        });

        // Setelah commit: jika transaksi gagal, berkas harus tetap ada. File yang gagal
        // dihapus di sini dibersihkan app:prune-orphan-documents.
        $this->storage->deleteAll($application, $paths);
    }
}
