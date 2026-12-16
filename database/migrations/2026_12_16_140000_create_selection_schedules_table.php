<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Seleksi (K-44, K-45): jadwal + tempat seleksi, dan jadwal yang dipilih admin
     * untuk tiap pendaftar. Hanya menambah tabel dan kolom nullable, jadi baris
     * lama tidak berubah dan tidak perlu backfill.
     */
    public function up(): void
    {
        Schema::create('selection_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('place', 100);
            $table->date('date');
            $table->time('time')->nullable();
            $table->string('description', 500)->nullable();
            $table->timestamps();

            $table->index('date');
        });

        Schema::table('applications', function (Blueprint $table) {
            // restrict: jadwal yang sudah dipakai pendaftar tidak bisa dihapus.
            $table->foreignId('selection_schedule_id')->nullable()->after('status')
                ->constrained('selection_schedules')->restrictOnDelete();
        });

        Schema::table('application_status_logs', function (Blueprint $table) {
            // Salinan teks saat itu, supaya riwayat tidak berubah jika jadwalnya diubah.
            $table->string('selection_label', 160)->nullable()->after('to_status');
        });
    }

    public function down(): void
    {
        Schema::table('application_status_logs', function (Blueprint $table) {
            $table->dropColumn('selection_label');
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('selection_schedule_id');
        });

        Schema::dropIfExists('selection_schedules');
    }
};
