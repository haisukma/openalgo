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
        Schema::create('strip_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('membership_payment_id');
            $table->string('stripe_session_id')->unique();
            $table->string('status')->default('unpaid');
            $table->integer('amount_total');
            $table->string('currency', 10)->default('usd');
            $table->text('checkout_url');

            $table->timestamp('stripe_created_at')->nullable();
            $table->timestamp('stripe_expires_at')->nullable();
            $table->timestamps();

            $table->foreign('membership_payment_id')->references('id')->on('membership_payments')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('strip_payments');
    }
};
