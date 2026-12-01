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
        Schema::create('classes', function (Blueprint $table) {
            // Primary key
            $table->id();

            $table->foreignId('education_level_id')
                ->constrained('education_levels')
                ->restrictOnDelete();

            // Education programme associated with this class (e.g. GENERAL, TECHNICAL)
            // Nullable because some levels do not require a specific programme
            $table->foreignId('education_program_id')
                  ->nullable()
                  ->constrained('education_programs')
                  ->restrictOnDelete();

            $table->foreignId('specialization_id')->nullable();

            // Academic year during which this class group exists
            $table->foreignId('academic_year_id')
                  ->constrained('academic_years')
                  ->restrictOnDelete();

            $table->unique(['id', 'academic_year_id']);

            // Optional section identifier used to distinguish parallel groups (A, B, C)
            $table->string('section')->nullable();

            // Automatically manages created_at and updated_at
            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE classes
            ADD CONSTRAINT classes_specialization_requires_program_check
            CHECK (
                specialization_id IS NULL
                OR education_program_id IS NOT NULL
            )
        ");

        DB::statement("
            ALTER TABLE classes
            ADD CONSTRAINT classes_program_specialization_fk
            FOREIGN KEY (education_program_id, specialization_id)
            REFERENCES specializations (education_program_id, id)
            ON DELETE RESTRICT
        ");

        // Prevent duplicate class configurations, including NULL values
        DB::statement("
            CREATE UNIQUE INDEX classes_unique_configuration
            ON classes (
                education_level_id,
                education_program_id,
                specialization_id,
                academic_year_id,
                section
            )
            NULLS NOT DISTINCT
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};
