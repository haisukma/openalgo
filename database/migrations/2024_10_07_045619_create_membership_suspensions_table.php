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
        Schema::create('membership_suspensions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('suspension_id');
            $table->foreignUuid('member_id')->constrained('members')->onDelete('cascade');
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['Rejected', 'Approved', 'Permanent', 'Pending'])->default('Rejected');
            $table->text('reason');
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
        Schema::dropIfExists('membership_suspensions');
    }
};
