<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 休憩関連カラムは前のマイグレーションで削除済み
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 変更処理がないため、元に戻す処理も不要
    }
};