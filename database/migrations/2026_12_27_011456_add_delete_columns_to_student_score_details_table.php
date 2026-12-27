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
        Schema::table('student_score_details', function (Blueprint $table) {
            $table->boolean('del_flg')->default(0);
            $table->date('del_at')->nullable();
            $table->unsignedBigInteger('del_by')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_score_details', function (Blueprint $table) {
            $table->dropColumn([
                'del_flg',
                'del_at',
                'del_by',
            ]);
        });
    }
};
