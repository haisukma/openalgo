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
        Schema::create('md_option_chain_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('symbol_id');
            $table->string('contract_id', 50)->nullable();
            $table->date('expiration')->nullable();
            $table->decimal('strike', 12, 2)->nullable();
            $table->enum('type', ['call', 'put'])->nullable();
            $table->decimal('last', 12, 4)->nullable();
            $table->decimal('mark', 12, 4)->nullable();
            $table->decimal('bid', 12, 4)->nullable();
            $table->integer('bid_size')->nullable();
            $table->decimal('ask', 12, 4)->nullable();
            $table->integer('ask_size')->nullable();
            $table->integer('volume')->nullable();
            $table->integer('open_interest')->nullable();
            $table->date('trade_date')->nullable();
            $table->decimal('implied_volatility', 10, 5)->nullable();
            $table->decimal('delta', 10, 5)->nullable();
            $table->decimal('gamma', 10, 5)->nullable();
            $table->decimal('theta', 10, 5)->nullable();
            $table->decimal('vega', 10, 5)->nullable();
            $table->decimal('rho', 10, 5)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('symbol_id')->references('id')->on('md_symbols');
            $table->index('symbol_id');
            $table->index('expiration');
            $table->index('trade_date');
            $table->index(['symbol_id', 'expiration', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_option_chain_history');
    }
};
