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
        Schema::create('md_insider_trader', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('symbol_id');
            $table->string('executive', 255);
            $table->string('executive_title', 255)->nullable();
            $table->date('transaction_date');
            $table->enum('transaction_type', ['Informative Buy', 'Informative Sell']);
            $table->decimal('shares', 18, 3)->nullable();
            $table->decimal('transaction_value', 20, 3)->nullable();
            $table->decimal('return_30d', 7, 2)->nullable();
            $table->timestamp('created_at')->nullable();
            
            $table->foreign('symbol_id')->references('id')->on('md_symbols')->onDelete('cascade');
            
            $table->index('symbol_id');
            $table->index('transaction_date');
            $table->index('transaction_type');
            $table->index('executive');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('md_insider_trader');
    }
};