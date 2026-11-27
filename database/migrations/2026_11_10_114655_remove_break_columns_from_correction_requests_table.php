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
        Schema::table('correction_requests', function (Blueprint $table) {
            $table->dropForeign(['break_id']);

            $table->dropColumn([
            'break_id',
            'proposed_break_in',
            'proposed_break_out',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('correction_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('break_id')->nullable();

            $table->foreign('break_id')
            ->references('id')
            ->on('breaks');

            $table->time('proposed_break_in')->nullable();
            $table->time('proposed_break_out')->nullable();
        });
    }
};
