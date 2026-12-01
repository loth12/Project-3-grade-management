<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('grade_validations', function (Blueprint $table) {
            // Primary key
            $table->id();

            // The assessment whose grades are being submitted for validation
            $table->foreignId('assessment_id')->constrained('assessments') ->restrictOnDelete();

            // The user who submitted the grades
            $table->foreignId('submitted_by')->constrained('users') ->restrictOnDelete();

            // The user responsible for approving or rejecting the grades
            // Nullable because no reviewer has acted while the submission is pending
            $table->foreignId('validated_by')->nullable()->constrained('users') ->restrictOnDelete();

            // Current validation status
            // The application must explicitly provide the initial status
            $table->string('status');

            // Optional feedback from the reviewer
            $table->text('comments')->nullable();

            // Date and time the reviewer made a decision
            $table->timestamp('validated_at')->nullable();

            // Standard creation and modification timestamps
            $table->timestamps();


        });
        // Restrict validation status to permitted values
        DB::statement("
            ALTER TABLE grade_validations
            ADD CONSTRAINT grade_validations_status_check
            CHECK (status IN ('PENDING', 'APPROVED', 'REJECTED'))
        ");

        // Ensure reviewer and validation date match the current status
        DB::statement("
            ALTER TABLE grade_validations
            ADD CONSTRAINT grade_validations_status_consistency_check
            CHECK (
                (
                    status = 'PENDING'
                    AND validated_by IS NULL
                    AND validated_at IS NULL
                )
                OR
                (
                    status IN ('APPROVED', 'REJECTED')
                    AND validated_by IS NOT NULL
                    AND validated_at IS NOT NULL
                )
            )
        ");

        // Prevent users from validating their own submissions
        DB::statement("
            ALTER TABLE grade_validations
            ADD CONSTRAINT grade_validations_different_users_check
            CHECK (
                validated_by IS NULL
                OR submitted_by <> validated_by
            )
        ");


        // Allow only one pending validation submission per assessment
        // Multiple approved or rejected submissions remain possible
        DB::statement("
            CREATE UNIQUE INDEX grade_validations_one_pending_per_assessment
            ON grade_validations (assessment_id)
            WHERE status = 'PENDING'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the partial unique index before dropping the table
        DB::statement(
            'DROP INDEX IF EXISTS grade_validations_one_pending_per_assessment'
        );

        Schema::dropIfExists('grade_validations');
    }
};
