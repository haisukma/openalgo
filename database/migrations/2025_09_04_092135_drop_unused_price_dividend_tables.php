<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Matikan dulu cek foreign key biar aman
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('md_prices_daily');
        Schema::dropIfExists('md_latest_prices'); // pastikan nama tabel sesuai migrasi kamu
        Schema::dropIfExists('md_dividends');

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
};
