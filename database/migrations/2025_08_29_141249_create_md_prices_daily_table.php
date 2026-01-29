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
        Schema::create('md_prices_daily', function (Blueprint $t) {
            $t->id();
            $t->foreignId('symbol_id')->constrained('md_symbols')->cascadeOnDelete();
            $t->date('date');
            $t->decimal('open', 16, 6)->nullable();
            $t->decimal('high', 16, 6)->nullable();
            $t->decimal('low', 16, 6)->nullable();
            $t->decimal('close', 16, 6)->nullable();
            $t->decimal('adjusted_close', 16, 6)->nullable();
            $t->unsignedBigInteger('volume')->nullable();
            $t->timestamps();
            $t->unique(['symbol_id', 'date']);
            $t->index('date');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_prices_daily');
    }
};
