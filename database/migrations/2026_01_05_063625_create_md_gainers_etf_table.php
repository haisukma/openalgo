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
        // Hanya buat tabel jika belum ada
        if (!Schema::hasTable('md_gainers_etf')) {
            Schema::create('md_gainers_etf', function (Blueprint $table) {
                $table->char('id', 36)->primary();
                $table->unsignedBigInteger('symbol_id')->index();
                $table->char('smart_score_id', 36)->nullable()->index();
                $table->timestamp('created_at')->useCurrent();
                $table->decimal('price', 12, 2)->nullable();
                $table->decimal('change_pct', 6, 2)->nullable();
                $table->bigInteger('volume')->nullable();
                $table->bigInteger('avg_volume')->nullable();
                $table->bigInteger('aum')->nullable();

                // Jika ada foreign key:
                // $table->foreign('symbol_id')->references('id')->on('md_symbols');
                // $table->foreign('smart_score_id')->references('id')->on('md_smart_scores');
            });
        } else {
            // Jika tabel sudah ada, cek kolom satu per satu dan tambahkan jika belum ada
            Schema::table('md_gainers_etf', function (Blueprint $table) {
                if (!Schema::hasColumn('md_gainers_etf', 'id')) {
                    $table->char('id', 36)->primary();
                }
                if (!Schema::hasColumn('md_gainers_etf', 'symbol_id')) {
                    $table->unsignedBigInteger('symbol_id')->index();
                }
                if (!Schema::hasColumn('md_gainers_etf', 'smart_score_id')) {
                    $table->char('smart_score_id', 36)->nullable()->index();
                }
                if (!Schema::hasColumn('md_gainers_etf', 'created_at')) {
                    $table->timestamp('created_at')->useCurrent();
                }
                if (!Schema::hasColumn('md_gainers_etf', 'price')) {
                    $table->decimal('price', 12, 2)->nullable();
                }
                if (!Schema::hasColumn('md_gainers_etf', 'change_pct')) {
                    $table->decimal('change_pct', 6, 2)->nullable();
                }
                if (!Schema::hasColumn('md_gainers_etf', 'volume')) {
                    $table->bigInteger('volume')->nullable();
                }
                if (!Schema::hasColumn('md_gainers_etf', 'avg_volume')) {
                    $table->bigInteger('avg_volume')->nullable();
                }
                if (!Schema::hasColumn('md_gainers_etf', 'aum')) {
                    $table->bigInteger('aum')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_gainers_etf');
    }
};
