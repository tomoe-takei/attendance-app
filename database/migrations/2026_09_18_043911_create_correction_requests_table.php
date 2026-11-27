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
        Schema::create('correction_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('attendance_record_id');
            $table->foreign('attendance_record_id')
            ->references('id')
            ->on('attendance_records');
            $table->unsignedBigInteger('break_id')->nullable();
            $table->foreign('break_id')
            ->references('id')
            ->on('breaks');
            $table->time('proposed_clock_in')->nullable();
            $table->time('proposed_clock_out')->nullable();
            $table->time('proposed_break_in')->nullable();
            $table->time('proposed_break_out')->nullable();
            $table->string('proposed_comment',255);
            $table->string('status');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('correction_requests');
    }
};
