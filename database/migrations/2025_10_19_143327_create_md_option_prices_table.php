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
        Schema::create('md_option_prices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('symbol_id');
            $table->date('expiration')->nullable();
            $table->decimal('strike', 10, 4)->nullable();
            $table->enum('option_type', ['call', 'put'])->nullable();
            $table->decimal('last_price', 10, 4)->nullable();
            $table->integer('open_interest')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->foreign('symbol_id')->references('id')->on('md_symbols');
            $table->index('symbol_id');
            $table->index('expiration');
            $table->index(['symbol_id', 'expiration', 'option_type']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_option_prices');
    }
};
