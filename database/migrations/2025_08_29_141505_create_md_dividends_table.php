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
        Schema::create('md_dividends', function (Blueprint $t) {
            $t->id();
            $t->foreignId('symbol_id')->constrained('md_symbols')->cascadeOnDelete();
            $t->date('ex_date');
            $t->decimal('amount', 16, 6);
            $t->date('payment_date')->nullable();
            $t->date('record_date')->nullable();
            $t->timestamps();
            $t->unique(['symbol_id', 'ex_date']);
            $t->index('ex_date');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_dividends');
    }
};
