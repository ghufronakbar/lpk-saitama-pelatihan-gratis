<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Revisi 1 (K-29 s.d. K-32, docs/00-keputusan.md):
     *
     * - Alamat KTP & domisili berjenjang: kode wilayah Laravolt (provinsi → desa),
     *   RT, RW. Kolom `ktp_address`/`domicile_address` kini berisi detail alamat
     *   (jalan, dusun, nomor rumah).
     * - Asal sekolah/kampus dan nomor kartu BPJS Kesehatan.
     * - SD & SMP tidak lagi menjadi pilihan pendidikan terakhir.
     */
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('school_name', 150)->nullable()->after('education');

            foreach (['ktp' => 'birth_date', 'domicile' => 'domicile_same_as_ktp'] as $prefix => $after) {
                // Panjang kolom mengikuti tabel Laravolt (indonesia_*.code).
                $table->string("{$prefix}_province_code", 2)->nullable()->after($after);
                $table->string("{$prefix}_city_code", 4)->nullable()->after("{$prefix}_province_code");
                $table->string("{$prefix}_district_code", 7)->nullable()->after("{$prefix}_city_code");
                $table->string("{$prefix}_village_code", 10)->nullable()->after("{$prefix}_district_code");
                $table->string("{$prefix}_rt", 3)->nullable()->after("{$prefix}_village_code");
                $table->string("{$prefix}_rw", 3)->nullable()->after("{$prefix}_rt");
            }

            $table->string('bpjs_number', 13)->nullable()->after('asthma_tb_note');
        });

        // Belum ada data production saat revisi ini; di lokal, peserta memilih ulang.
        DB::table('applications')->whereIn('education', ['sd', 'smp'])->update(['education' => null]);
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $columns = ['school_name', 'bpjs_number'];

            foreach (['ktp', 'domicile'] as $prefix) {
                foreach (['province_code', 'city_code', 'district_code', 'village_code', 'rt', 'rw'] as $suffix) {
                    $columns[] = "{$prefix}_{$suffix}";
                }
            }

            $table->dropColumn($columns);
        });
    }
};
