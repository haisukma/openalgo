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
        Schema::create('md_unusual_options', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('symbol_id');
            $table->string('contract_name', 100);
            $table->enum('sentiment', ['Bearish', 'Bullish', 'Neutral'])->nullable();
            $table->date('expiration_date');
            $table->decimal('strike_price', 12, 2);
            $table->enum('option_type', ['call', 'put']);
            $table->integer('volume');
            $table->integer('open_interest');
            $table->integer('vol_oi');
            $table->timestamp('created_at');

            $table->foreign('symbol_id')->references('id')->on('md_symbols');
            $table->index('symbol_id');
            $table->index('expiration_date');
            $table->index('sentiment');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_unusual_options');
    }
};
