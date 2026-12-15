<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Referral (K-34): dikelola admin, dipilih peserta lewat kode saat register.
 * Lihat docs/teknis/modul/06-referral.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            // Disimpan huruf besar tanpa spasi (App\Support\ReferralCode).
            $table->string('code', 20)->unique();
            // Nonaktif = kode tidak diterima lagi saat register, akun lama tetap tercatat.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            // restrict: referral yang masih dipakai tidak bisa dihapus (nonaktifkan saja).
            $table->foreignId('referral_id')->nullable()->after('role')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referral_id');
        });

        Schema::dropIfExists('referrals');
    }
};
