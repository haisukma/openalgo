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
        Schema::create('md_symbol_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('symbol_id')->constrained('md_symbols')->cascadeOnDelete();
            $table->enum('event_type', ['ADD', 'DELIST', 'RENAME', 'EXCHANGE_CHANGE'])->index();
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->date('event_date')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('md_symbol_events');
    }
};
