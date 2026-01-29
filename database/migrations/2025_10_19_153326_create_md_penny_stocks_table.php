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
        Schema::create('md_penny_stock', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('symbol_id');
            $table->uuid('article_id')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('analyst_consensus', 50)->nullable();
            $table->string('analyst_price_target', 100)->nullable();
            $table->string('price_change', 50)->nullable();
            $table->string('market_cap', 50)->nullable();
            $table->string('dollar_volume', 50)->nullable();
            $table->string('pct_month', 25)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('symbol_id')->references('id')->on('md_symbols');
            $table->foreign('article_id')->references('id')->on('md_news_sentiment');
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
        Schema::dropIfExists('md_penny_stock');
    }
};
