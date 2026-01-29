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
        Schema::create('md_insider_activity', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('ticker', 20);
            $table->string('trending_since', 50)->nullable();
            $table->decimal('price', 10, 4)->nullable();
            $table->string('price_change', 50)->nullable();
            $table->string('signal_insider', 50)->nullable();
            $table->string('strategies', 255)->nullable();
            $table->string('market_cap', 50)->nullable();
            $table->text('signal_reasoning')->nullable();
            $table->json('activities')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('ticker');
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
        Schema::dropIfExists('md_insider_activity');
    }
};
