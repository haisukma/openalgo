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
        Schema::create('md_technical_analysis_screener', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('symbol_id');
            $table->uuid('smart_score_id')->nullable();
            $table->string('price', 25)->nullable();
            $table->string('moving_average_score', 50)->nullable();
            $table->string('technical_analysis_score', 50)->nullable();
            $table->string('oscillators_score', 50)->nullable();
            $table->string('analyst_price_target', 100)->nullable();
            $table->string('analyst_consensus', 100)->nullable();
            $table->string('market_cap', 100)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->foreign('symbol_id')->references('id')->on('md_symbols');
            $table->foreign('smart_score_id')->references('id')->on('md_smart_score');
            $table->index('symbol_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_technical_analysis_screener');
    }
};
