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
        Schema::create('md_smart_score', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('symbol_id');
            $table->string('insider_action', 100)->nullable();
            $table->string('insider_value', 100)->nullable();
            $table->string('analyst_consensus', 100)->nullable();
            $table->string('average_price_target', 100)->nullable();
            $table->text('news_sentiment')->nullable();
            $table->string('sma', 20)->nullable();
            $table->string('momentum', 20)->nullable();
            $table->string('roe', 20)->nullable();
            $table->string('asset_growth', 20)->nullable();
            $table->integer('score')->nullable();
            $table->enum('classification', ['Outperform', 'Underperform', 'Neutral'])->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->foreign('symbol_id')->references('id')->on('md_symbols');
            $table->index('symbol_id');
            $table->index('score');
            $table->index('classification');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_smart_score');
    }
};
