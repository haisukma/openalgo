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
        Schema::create('membership_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->integer('plan_id');
            $table->unsignedBigInteger('role_id');
            $table->foreign('role_id')->references('id')->on('roles')->onDelete('cascade');
            $table->string('plan_name');
            $table->integer('plan_order');
            $table->boolean('is_free')->default(0);
            $table->double('percent_discount', 8, 2)->default(0);
            $table->double('price_discount', 8, 2)->default(0);
            $table->text('plan_description')->nullable();
            $table->string('duration');
            $table->integer('qty')->default(0);
            $table->double('price', 8, 2)->default(0);
            $table->string('billing_frequency')->nullable();
            $table->string('benefits')->nullable();
            $table->string('access_level')->nullable();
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
        Schema::dropIfExists('membership_plans');
    }
};
