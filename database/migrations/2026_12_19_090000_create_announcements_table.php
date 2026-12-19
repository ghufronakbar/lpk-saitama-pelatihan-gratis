<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Popup pengumuman untuk peserta (K-52). Hanya menambah tabel baru, jadi
     * data lama tidak tersentuh dan tidak perlu backfill. Isinya satu baris.
     */
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_active')->default(false);
            $table->string('title', 120);
            $table->text('body')->nullable();
            // Path di disk `local`, disajikan lewat AnnouncementImageController.
            $table->string('image_path')->nullable();
            $table->unsignedSmallInteger('image_width')->nullable();
            $table->unsignedSmallInteger('image_height')->nullable();
            $table->string('cta_label', 40)->nullable();
            $table->string('cta_url', 500)->nullable();
            // Naik setiap isi berubah atau popup diaktifkan, supaya peserta yang
            // sedang login melihatnya lagi.
            $table->unsignedInteger('revision')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
