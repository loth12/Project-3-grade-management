
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;


return new class extends Migration
{
    /**
     * Add subject information and refine the deliberation approval workflow.
     */
    public function up(): void
    {
        // Identify the subject associated with each teacher proposal.
        // Official overall results will have a NULL class_subject_id.
        Schema::table('deliberation_results', function (Blueprint $table) {
            $table->foreignId('class_subject_id')
                ->nullable()
                ->constrained('class_subjects')
                ->restrictOnDelete();
        });

        // Replace the teacher proposal index.
        // A teacher can now submit one proposal per student, subject and deliberation.
        DB::statement("
            DROP INDEX IF EXISTS deliberation_results_teacher_proposal_unique
        ");

        DB::statement("
            CREATE UNIQUE INDEX deliberation_results_teacher_proposal_unique
            ON deliberation_results (
                deliberation_id,
                enrollment_id,
                class_subject_id,
                submitted_by
            )
            WHERE submitted_by IS NOT NULL
        ");

        // Only one official result can exist per student in a deliberation.
        DB::statement("
            DROP INDEX IF EXISTS deliberation_results_one_approved_unique
        ");

        DB::statement("
            CREATE UNIQUE INDEX deliberation_results_one_approved_unique
            ON deliberation_results (deliberation_id, enrollment_id)
            WHERE status = 'APPROVED'
              AND submitted_by IS NULL
        ");

        // Enforce the distinction between teacher proposals and official results.
        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_proposal_subject_check
            CHECK (
                (
                    status = 'APPROVED'
                    AND submitted_by IS NULL
                    AND class_subject_id IS NULL
                )
                OR
                (
                    status IN ('PENDING', 'ACCEPTED', 'REJECTED')
                    AND submitted_by IS NOT NULL
                    AND class_subject_id IS NOT NULL
                )
            )
        ");

        // Add ACCEPTED as a valid status for reviewed teacher proposals.
        DB::statement("
            ALTER TABLE deliberation_results
            DROP CONSTRAINT deliberation_results_status_check
        ");

        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_status_check
            CHECK (
                status IN ('PENDING', 'ACCEPTED', 'APPROVED', 'REJECTED')
            )
        ");

        // Pending proposals must not have review information.
        // Accepted, rejected and official results must have review information.
        // A teacher cannot review their own proposal.
        DB::statement("
            ALTER TABLE deliberation_results
            DROP CONSTRAINT deliberation_results_review_check
        ");

        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_review_check
            CHECK (
                (
                    status = 'PENDING'
                    AND validated_by IS NULL
                    AND validated_at IS NULL
                )
                OR
                (
                    status IN ('ACCEPTED', 'APPROVED', 'REJECTED')
                    AND validated_by IS NOT NULL
                    AND validated_at IS NOT NULL
                    AND (
                        submitted_by IS NULL
                        OR validated_by <> submitted_by
                    )
                )
            )
        ");
    }

    /**
     * Reverse the subject proposal and approval workflow changes.
     */
    public function down(): void
    {
        // Prevent rollback if accepted proposals already exist.
        // ACCEPTED is not a valid status in the previous schema.
        if (DB::table('deliberation_results')
            ->where('status', 'ACCEPTED')
            ->exists()) {
            throw new RuntimeException(
                'Cannot reverse this migration while accepted teacher proposals exist.'
            );
        }

        // The previous index did not distinguish subjects.
        // Check whether existing proposals would violate that index.
        $duplicateProposals = DB::table('deliberation_results')
            ->select('deliberation_id', 'enrollment_id', 'submitted_by')
            ->whereNotNull('submitted_by')
            ->groupBy('deliberation_id', 'enrollment_id', 'submitted_by')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateProposals) {
            throw new RuntimeException(
                'Cannot reverse this migration because multiple subject proposals would violate the previous unique index.'
            );
        }

        // Remove the updated indexes.
        DB::statement("
            DROP INDEX IF EXISTS deliberation_results_one_approved_unique
        ");

        DB::statement("
            DROP INDEX IF EXISTS deliberation_results_teacher_proposal_unique
        ");

        // Remove the updated constraints.
        DB::statement("
            ALTER TABLE deliberation_results
            DROP CONSTRAINT IF EXISTS deliberation_results_review_check
        ");

        DB::statement("
            ALTER TABLE deliberation_results
            DROP CONSTRAINT IF EXISTS deliberation_results_status_check
        ");

        DB::statement("
            ALTER TABLE deliberation_results
            DROP CONSTRAINT IF EXISTS deliberation_results_proposal_subject_check
        ");

        // Restore the previous allowed statuses.
        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_status_check
            CHECK (status IN ('PENDING', 'APPROVED', 'REJECTED'))
        ");

        // Restore the previous review constraint.
        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_review_check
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
                    AND (
                        submitted_by IS NULL
                        OR validated_by <> submitted_by
                    )
                )
            )
        ");

        // Remove the subject foreign key and column.
        Schema::table('deliberation_results', function (Blueprint $table) {
            $table->dropForeign(['class_subject_id']);
            $table->dropColumn('class_subject_id');
        });

        // Restore the original teacher proposal index.
        DB::statement("
            CREATE UNIQUE INDEX deliberation_results_teacher_proposal_unique
            ON deliberation_results (
                deliberation_id,
                enrollment_id,
                submitted_by
            )
            WHERE submitted_by IS NOT NULL
        ");

        // Restore the original official result index.
        DB::statement("
            CREATE UNIQUE INDEX deliberation_results_one_approved_unique
            ON deliberation_results (deliberation_id, enrollment_id)
            WHERE status = 'APPROVED'
        ");
    }
};
