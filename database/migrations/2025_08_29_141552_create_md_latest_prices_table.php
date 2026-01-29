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
        Schema::create('md_latest_prices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('symbol_id')->constrained('md_symbols')->cascadeOnDelete();
            $t->date('as_of_date')->nullable();
            $t->decimal('price', 16, 6)->nullable();
            $t->decimal('prev_price', 16, 6)->nullable();
            $t->decimal('price_1y_ago', 16, 6)->nullable();
            $t->timestamps();
            $t->unique(['symbol_id']);
            $t->index('as_of_date');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_latest_prices');
    }
};
