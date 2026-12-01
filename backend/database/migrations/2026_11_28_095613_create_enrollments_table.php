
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
        Schema::create('enrollments', function (Blueprint $table) {
            // Primary key
            $table->id();

            // Student being enrolled
            $table->foreignId('student_id')
                  ->constrained('students')
                  ->restrictOnDelete();

            // Class assigned to the student during this enrollment episode
            $table->foreignId('class_id');

            // Academic year associated with this enrollment
            $table->foreignId('academic_year_id')
                  ->constrained('academic_years')
                  ->restrictOnDelete();

            // Student's registration number for this academic year
            $table->string('student_matricule', 50);

            // Date on which the student was enrolled
            $table->date('enrollment_date');

            // Date on which this enrollment episode ended
            // Nullable because an active enrollment has no end date yet
            $table->date('ended_at')->nullable();

            // Indicates whether the student is newly admitted or returning
            $table->string('enrollment_type')->default('NEW');


            // Current status of this enrollment episode
            $table->string('status')->default('ACTIVE');

            // Ensures that a student matricule is not assigned
            // to multiple students within the same academic year
            $table->unique(['academic_year_id', 'student_matricule']);

            $table->unique(['id', 'class_id']);


            // Automatically manages created_at and updated_at
            $table->timestamps();
        });

         // Restrict enrollment types
        DB::statement("
            ALTER TABLE enrollments
            ADD CONSTRAINT enrollments_type_check
            CHECK (enrollment_type IN ('NEW', 'RE_ENROLLMENT'))
        ");

        // Restrict enrollment statuses
        DB::statement("
            ALTER TABLE enrollments
            ADD CONSTRAINT enrollments_status_check
            CHECK (status IN ('ACTIVE', 'TRANSFERRED', 'COMPLETED', 'WITHDRAWN'))
        ");

        // Ensure the end date does not precede the enrollment date
        DB::statement("
            ALTER TABLE enrollments
            ADD CONSTRAINT enrollments_dates_check
            CHECK (ended_at IS NULL OR ended_at >= enrollment_date)
        ");

        // Ensure status and end date are consistent
        DB::statement("
            ALTER TABLE enrollments
            ADD CONSTRAINT enrollments_status_end_date_check
            CHECK (
                (status = 'ACTIVE' AND ended_at IS NULL)
                OR
                (status IN ('TRANSFERRED', 'COMPLETED', 'WITHDRAWN')
                AND ended_at IS NOT NULL)
            )
        ");

        // Ensures the enrollment's academic year matches its class's academic year
        DB::statement("
            ALTER TABLE enrollments
            ADD CONSTRAINT enrollments_class_academic_year_fk
            FOREIGN KEY (class_id, academic_year_id)
            REFERENCES classes (id, academic_year_id)
            ON DELETE RESTRICT
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove the enrollments table when rolling back this migration
        Schema::dropIfExists('enrollments');
    }
};
