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
        Schema::create('teacher_assignments', function (Blueprint $table) {
            // Primary key
            $table->id();

            // Teacher assigned to the class-subject combination
            $table->foreignId('teacher_id')
                ->constrained('teachers')
                ->restrictOnDelete();

            // References the subject and class being taught
            $table->foreignId('class_subject_id')
                ->constrained('class_subjects')
                ->restrictOnDelete();

            // Prevents assigning the same teacher to the same class-subject twice
            $table->unique(['teacher_id', 'class_subject_id']);

            // Creation and update timestamps
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teacher_assignments');
    }
};
