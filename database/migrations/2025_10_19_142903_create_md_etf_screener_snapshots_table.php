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
        Schema::create('md_etf_screener_snapshots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('symbol_id');
            $table->decimal('price', 12, 2)->nullable();
            $table->decimal('change_pct', 6, 2)->nullable();
            $table->bigInteger('volume')->nullable();
            $table->bigInteger('avg_volume')->nullable();
            $table->string('analyst_price_target', 255)->nullable();
            $table->enum('analyst_consensus', ['moderate buy', 'hold', 'moderate sell', 'strong buy', 'strong sell'])->nullable();
            $table->string('expense_ratio', 50)->nullable();
            $table->integer('total_holdings')->nullable();
            $table->bigInteger('aum')->nullable();
            $table->date('snapshot_date');
            $table->timestamp('created_date')->nullable();

            $table->foreign('symbol_id')->references('id')->on('md_symbols');
            $table->index('symbol_id');
            $table->index('snapshot_date');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_etf_screener_snapshots');
    }
};
