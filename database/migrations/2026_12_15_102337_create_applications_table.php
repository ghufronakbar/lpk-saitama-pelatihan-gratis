<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu pendaftaran per peserta. Semua kolom isian nullable karena draft
     * boleh belum lengkap; kelengkapan dicek saat "Lanjut" dan "Kirim".
     * Detail: docs/teknis/02-database.md.
     */
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->ulid()->unique();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('draft');
            $table->unsignedTinyInteger('current_step')->default(1);

            // Langkah 1: data pribadi
            $table->string('nik', 16)->nullable()->index();
            // NIK unik hanya untuk pendaftaran yang sudah dikirim. Draft boleh
            // menyimpan NIK yang belum lengkap (mis. "3308") tanpa bentrok.
            $table->string('submitted_nik', 16)->nullable()->unique()
                ->storedAs("case when status <> 'draft' then nik end");
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->text('ktp_address')->nullable();
            $table->boolean('domicile_same_as_ktp')->default(false);
            $table->text('domicile_address')->nullable();
            $table->string('gender', 1)->nullable()->index();
            $table->string('education', 10)->nullable()->index();

            // Langkah 2: fisik (boolean null = belum dijawab)
            $table->unsignedSmallInteger('height_cm')->nullable();
            $table->decimal('weight_kg', 5, 1)->nullable();
            $table->boolean('has_scar_tattoo_piercing')->nullable();
            $table->string('scar_tattoo_piercing_note')->nullable();
            $table->boolean('has_keloid')->nullable();
            $table->string('keloid_note')->nullable();
            $table->boolean('has_scoliosis_xo_legs')->nullable();
            $table->string('scoliosis_xo_legs_note')->nullable();
            $table->boolean('has_fracture_history')->nullable();
            $table->string('fracture_history_note')->nullable();
            $table->boolean('has_eye_condition')->nullable();
            $table->decimal('eye_minus', 4, 2)->nullable();
            $table->decimal('eye_cylinder', 4, 2)->nullable();
            $table->decimal('eye_plus', 4, 2)->nullable();
            $table->boolean('has_serious_disease')->nullable();
            $table->string('serious_disease_note')->nullable();
            $table->boolean('has_asthma_tb')->nullable();
            $table->string('asthma_tb_note')->nullable();

            $table->timestamp('consent_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
