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
        Schema::create('md_symbols', function (Blueprint $table) {
            $table->id();
            $table->string('symbol', 32);
            $table->string('exchange', 32)->nullable();
            $table->string('name', 255)->nullable();
            $table->string('asset_type', 32)->nullable(); // Stock | ETF | ...
            $table->date('ipo_date')->nullable();
            $table->date('delisting_date')->nullable();
            $table->enum('status', ['Active', 'Delisted'])->default('Active');
            $table->string('currency', 8)->nullable();
            $table->string('sector', 64)->nullable();
            $table->string('industry', 128)->nullable();
            $table->timestamps();

            $table->unique(['exchange', 'symbol']);           // kombinasi unik
            $table->index(['status', 'asset_type']);          // untuk screener cepat
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_symbols');
    }
};
