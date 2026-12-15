<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Disimpan dalam format 08… (lihat App\Support\PhoneNumber).
            $table->string('phone', 20)->nullable()->unique()->after('email');
            // Nilai: App\Enums\UserRole. String (bukan ENUM MySQL) agar mudah ditambah.
            $table->string('role', 20)->default('participant')->index()->after('phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->dropIndex(['role']);
            $table->dropColumn(['phone', 'role']);
        });
    }
};
