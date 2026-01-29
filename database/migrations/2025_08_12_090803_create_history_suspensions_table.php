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
        Schema::create('history_suspensions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('membership_suspension_id')->constrained('membership_suspensions')->onDelete('cascade');
            $table->foreignUuid('member_id')->constrained('members')->onDelete('cascade');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->enum('status', ['Rejected', 'Approved', 'Permanent', 'Pending'])->default('Pending');
            $table->text('reason')->nullable();
            $table->enum('action',['Created', 'Updated']);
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
        Schema::dropIfExists('history_suspensions');
    }
};
