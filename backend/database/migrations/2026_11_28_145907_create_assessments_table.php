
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
        Schema::create('assessments', function (Blueprint $table) {
            // Primary key
            $table->id();

            // Name or title of the assessment
            $table->string('title');

            // Class-subject combination for which the assessment is created
            $table->foreignId('class_subject_id');

            // Class associated with this assessment
            $table->foreignId('class_id');

            // Academic year associated with this assessment
            $table->foreignId('academic_year_id');

            // Academic period during which the assessment takes place
            $table->foreignId('academic_period_id');

            // Grading scale used to evaluate the assessment
            $table->foreignId('grading_scale_id')
                  ->constrained('grading_scales')
                  ->restrictOnDelete();

            // Category of assessment
            $table->foreignId('assessment_type_id')
                  ->constrained('assessment_types')
                  ->restrictOnDelete();

            // Optional additional information
            $table->text('description')->nullable();

            // Scheduled date of the assessment
            $table->date('assessment_date');

            // Highest numerical score a student can obtain
            $table->decimal('max_score', 5, 2);

            // Relative weighting factor
            $table->decimal('weight', 5, 2);


            $table->unique(['id', 'class_id']);

            // Automatically manages created_at and updated_at
            $table->timestamps();
        });

        // Ensures the class-subject combination belongs to the selected class
        DB::statement("
            ALTER TABLE assessments
            ADD CONSTRAINT assessments_class_subject_fk
            FOREIGN KEY (class_subject_id, class_id)
            REFERENCES class_subjects (id, class_id)
            ON DELETE RESTRICT
        ");

        // Ensures the selected class belongs to the specified academic year
        DB::statement("
            ALTER TABLE assessments
            ADD CONSTRAINT assessments_class_academic_year_fk
            FOREIGN KEY (class_id, academic_year_id)
            REFERENCES classes (id, academic_year_id)
            ON DELETE RESTRICT
        ");

        // Ensures the academic period belongs to the same academic year
        DB::statement("
            ALTER TABLE assessments
            ADD CONSTRAINT assessments_period_academic_year_fk
            FOREIGN KEY (academic_period_id, academic_year_id)
            REFERENCES academic_periods (id, academic_year_id)
            ON DELETE RESTRICT
        ");

        // Ensure the maximum possible score is positive
        DB::statement("
            ALTER TABLE assessments
            ADD CONSTRAINT assessments_max_score_check
            CHECK (max_score > 0)
        ");

        // Ensure the assessment weighting factor is positive
        DB::statement("
            ALTER TABLE assessments
            ADD CONSTRAINT assessments_weight_check
            CHECK (weight > 0)
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
