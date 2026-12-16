<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Referral wajib untuk akun peserta (K-41). Kolom users.referral_id tetap nullable
 * karena akun admin ada di tabel yang sama dan tidak punya referral. Kewajibannya
 * dijaga CHECK: baris selain admin harus punya referral_id.
 *
 * Akun peserta lama tanpa referral TIDAK diisi di sini. Migrasi berhenti supaya
 * nilainya diputuskan dulu (docs/teknis/05-deploy.md → Migrasi database).
 */
return new class extends Migration
{
    private const NAME = 'users_participant_referral_check';

    public function up(): void
    {
        $missing = DB::table('users')->where('role', '!=', 'admin')->whereNull('referral_id')->count();

        if ($missing > 0) {
            throw new RuntimeException("{$missing} akun peserta belum punya referral. Isi referral_id-nya dulu, lalu jalankan migrasi lagi.");
        }

        if (DB::getDriverName() === 'sqlite') {
            // SQLite (dipakai tes) tidak bisa menambah CHECK ke tabel yang sudah ada.
            foreach (['insert', 'update'] as $event) {
                DB::statement('create trigger '.self::NAME."_{$event} before {$event} on users
                    when new.role != 'admin' and new.referral_id is null
                    begin select raise(abort, 'CHECK constraint failed: ".self::NAME."'); end");
            }

            return;
        }

        DB::statement('alter table users add constraint '.self::NAME." check (role = 'admin' or referral_id is not null)");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            foreach (['insert', 'update'] as $event) {
                DB::statement('drop trigger if exists '.self::NAME."_{$event}");
            }

            return;
        }

        DB::statement('alter table users drop constraint '.self::NAME);
    }
};
