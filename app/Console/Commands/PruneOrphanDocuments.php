<?php

namespace App\Console\Commands;

use App\Models\ApplicationDocument;
use App\Services\DocumentStorage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:prune-orphan-documents {--dry-run : Hanya tampilkan, jangan hapus} {--min-age=60 : Abaikan file yang lebih muda dari N menit}')]
#[Description('Hapus file di storage/app/private/berkas yang tidak tercatat di database')]
class PruneOrphanDocuments extends Command
{
    /**
     * File yatim muncul jika upload gagal di tengah jalan, atau akun peserta
     * dihapus (baris database ikut terhapus, file tidak). File yang masih
     * sangat baru dilewati supaya upload yang sedang berjalan tidak terhapus.
     */
    public function handle(DocumentStorage $storage): int
    {
        $disk = $storage->disk();
        $known = array_flip(ApplicationDocument::query()->pluck('path')->all());
        $cutoff = now()->subMinutes(max(0, (int) $this->option('min-age')))->getTimestamp();
        $dryRun = (bool) $this->option('dry-run');
        $deleted = 0;

        foreach ($disk->allFiles('berkas') as $path) {
            if (isset($known[$path]) || $disk->lastModified($path) > $cutoff) {
                continue;
            }

            $this->line(($dryRun ? '[dry-run] ' : '').$path);

            if (! $dryRun) {
                $disk->delete($path);
            }

            $deleted++;
        }

        if (! $dryRun) {
            foreach ($disk->directories('berkas') as $directory) {
                if ($disk->allFiles($directory) === []) {
                    $disk->deleteDirectory($directory);
                }
            }
        }

        $this->components->info(($dryRun ? 'Akan dihapus: ' : 'Dihapus: ').$deleted.' file.');

        return self::SUCCESS;
    }
}
