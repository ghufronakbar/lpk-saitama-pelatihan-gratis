<?php

// Dipublikasikan dari laravolt/indonesia (vendor:publish --tag=migrations), K-29.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProvincesTable extends Migration
{
    protected function connection(): string
    {
        // INDONESIA_DB_CONNECTION (opsional); bawaan: koneksi utama aplikasi.
        $connection = config('laravolt.indonesia.database.connection');

        return is_string($connection) && $connection !== '' ? $connection : config()->string('database.default');
    }

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::connection($this->connection())->create(config('laravolt.indonesia.table_prefix').'provinces', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->char('code', 2)->unique();
            $table->string('name', 255);
            $table->text('meta')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::connection($this->connection())->drop(config('laravolt.indonesia.table_prefix').'provinces');
    }
}
