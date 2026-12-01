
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
        Schema::create('grades', function (Blueprint $table) {
            // Primary key
            $table->id();

            // Student's enrollment
            $table->foreignId('enrollment_id');

            // Assessment for which the student's grade is recorded
            $table->foreignId('assessment_id');

            // Class shared by the enrollment and assessment
            $table->foreignId('class_id');

            // Numerical score obtained by the student
            // Nullable because some assessment outcomes have no numerical score
            $table->decimal('score', 5, 2)->nullable();

            // Grade status: GRADED, ABSENT, EXCUSED or EXEMPTED
            // No default: the application must explicitly provide the status
            $table->string('status');

            // Optional remarks concerning the student's grade
            $table->text('comments')->nullable();


            // Ensures that a student receives only one grade
            // for a particular assessment
            $table->unique(['enrollment_id', 'assessment_id']);


            // Automatically manages created_at and updated_at
            $table->timestamps();
        });

        // Restrict grade statuses to the permitted values
        DB::statement("
            ALTER TABLE grades
            ADD CONSTRAINT grades_status_check
            CHECK (status IN ('GRADED', 'ABSENT', 'EXCUSED', 'EXEMPTED'))
        ");

        // Ensure numerical scores are non-negative
        DB::statement("
            ALTER TABLE grades
            ADD CONSTRAINT grades_score_check
            CHECK (score IS NULL OR score >= 0)
        ");

        // Ensure consistency between grade status and numerical score
        DB::statement("
            ALTER TABLE grades
            ADD CONSTRAINT grades_status_score_check
            CHECK (
                (status = 'GRADED' AND score IS NOT NULL)
                OR
                (status IN ('ABSENT', 'EXCUSED', 'EXEMPTED') AND score IS NULL)
            )
        ");

        // Ensures the enrollment and assessment belong to the same class
        DB::statement("
            ALTER TABLE grades
            ADD CONSTRAINT grades_enrollment_class_fk
            FOREIGN KEY (enrollment_id, class_id)
            REFERENCES enrollments (id, class_id)
            ON DELETE RESTRICT
        ");

        DB::statement("
            ALTER TABLE grades
            ADD CONSTRAINT grades_assessment_class_fk
            FOREIGN KEY (assessment_id, class_id)
            REFERENCES assessments (id, class_id)
            ON DELETE RESTRICT
        ");


    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
