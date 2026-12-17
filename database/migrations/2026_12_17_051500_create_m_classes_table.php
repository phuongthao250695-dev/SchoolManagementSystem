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
        Schema::create('m_classes', function (Blueprint $table) {
            $table->id();
            $table->string('class_code', 50)->unique();
            $table->string('class_name', 100);
            $table->unsignedTinyInteger('grade_level');
            $table->foreignId('homeroom_teacher_id')
                ->nullable()
                ->unique()
                ->constrained('teachers')
                ->nullOnDelete();
            $table->string('school_year', 20);
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('m_classes');
    }
};
