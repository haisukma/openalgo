<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('md_unusual_volume_etf', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('symbol_id');
            $table->string('price_str', 20)->nullable();
            $table->string('change_str', 20)->nullable();
            $table->string('pct_change_str', 10)->nullable();
            $table->string('volume_str', 20)->nullable();
            $table->string('avg_volume_str', 20)->nullable();
            $table->string('aum_str', 20)->nullable();
            $table->timestamp('created_at')->nullable();

            // Foreign key constraint
            $table->foreign('symbol_id')->references('id')->on('md_symbols')->onDelete('cascade');
            
            // Indexes
            $table->index('symbol_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('md_unusual_volume_etf');
    }
};