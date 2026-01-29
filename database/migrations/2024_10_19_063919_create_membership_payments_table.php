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
        Schema::create('membership_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('payment_id')->default(0);
            $table->uuid('membership_id');
            $table->uuid('plan_id');
            $table->foreign('plan_id')->references('id')->on('membership_plans')->onDelete('cascade');
            $table->datetime('payment_date')->nullable();
            $table->float('amount')->default(0);
            $table->string('payment_method')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('notes')->nullable();
            $table->string('status')->nullable();
            $table->string('invoice_id')->nullable();
            $table->timestamps();

            $table->foreign('membership_id')->references('id')->on('memberships')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('membership_payments');
    }
};
