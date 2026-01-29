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
        Schema::create('md_news_sentiment', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('symbol_id');
            $table->text('title')->nullable();
            $table->text('summary')->nullable();
            $table->decimal('score', 10, 4)->nullable();
            $table->string('link', 700)->nullable();
            $table->enum('sentiment', ['Bullish', 'Bearish', 'Neutral'])->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->foreign('symbol_id')->references('id')->on('md_symbols');
            $table->index('symbol_id');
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
        Schema::dropIfExists('md_news_sentiment');
    }
};
