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
        Schema::create('md_earning_revenues', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('symbol_id');
            $table->date('reported_date')->nullable();
            $table->decimal('reported_eps', 10, 4)->nullable();
            $table->decimal('estimated_eps', 10, 4)->nullable();
            $table->string('revenue_estimate', 20)->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->foreign('symbol_id')->references('id')->on('md_symbols');
            $table->index('symbol_id');
            $table->index('reported_date');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_earning_revenues');
    }
};
