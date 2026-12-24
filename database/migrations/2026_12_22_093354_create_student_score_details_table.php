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
        Schema::create('student_score_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_score_id')
                ->constrained('student_scores')
                ->cascadeOnDelete();

            $table->enum('score_type', [
                'regular',
                'fifteen_minute',
                'midterm',
                'final',
            ]);

            $table->decimal('score', 4, 2);

            $table->string('description')->nullable();

            $table->timestamps();

            $table->index(
                ['student_score_id', 'score_type'],
                'student_score_details_type_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_score_details');
    }
};
