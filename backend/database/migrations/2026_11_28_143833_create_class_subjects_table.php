<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::create('class_subjects', function (Blueprint $table) {
            // Primary key
            $table->id();

            // References the class and subject being associated
            $table->foreignId('class_id')
                ->constrained('classes')
                ->restrictOnDelete();

            $table->foreignId('subject_id')
                ->constrained('subjects')
                ->restrictOnDelete();

            // Subject weighting factor; must be a positive whole number
            $table->unsignedInteger('coefficient');

            // A subject can only be associated once with a given class
            $table->unique(['class_id', 'subject_id']);

            $table->unique(['id', 'class_id']);

            // Creation and update timestamps
            $table->timestamps();
        });

        // Prevents zero or negative coefficients
        DB::statement("
            ALTER TABLE class_subjects
            ADD CONSTRAINT class_subjects_coefficient_check
            CHECK (coefficient > 0)
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('class_subjects');
    }
};
