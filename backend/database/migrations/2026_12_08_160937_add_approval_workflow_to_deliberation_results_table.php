<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add the teacher proposal and administrator approval workflow.
     */
    public function up(): void
    {
        Schema::table('deliberation_results', function (Blueprint $table) {
            // Teacher who submitted the proposed result.
            $table->foreignId('submitted_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // Existing results remain approved; new proposals default to pending.
            $table->string('status', 20)->default('APPROVED');

            // Administrator who reviewed the proposal.
            $table->foreignId('validated_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // Date and time of the administrator's decision.
            $table->timestamp('validated_at')->nullable();
        });

        // Preserve existing results as approved official results.
        DB::statement("
            UPDATE deliberation_results
            SET validated_by = deliberations.conducted_by,
                validated_at = deliberation_results.created_at
            FROM deliberations
            WHERE deliberation_results.deliberation_id = deliberations.id
        ");

        // Remove the previous restriction of one result per student.
        Schema::table('deliberation_results', function (Blueprint $table) {
            $table->dropUnique(
                'deliberation_results_deliberation_id_enrollment_id_unique'
            );
        });

        // New teacher submissions must default to pending.
        DB::statement("
            ALTER TABLE deliberation_results
            ALTER COLUMN status SET DEFAULT 'PENDING'
        ");

        // Restrict approval statuses.
        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_status_check
            CHECK (status IN ('PENDING', 'APPROVED', 'REJECTED'))
        ");

        // Pending proposals require a submitting teacher.
        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_pending_submitter_check
            CHECK (
                status <> 'PENDING'
                OR submitted_by IS NOT NULL
            )
        ");

        // Reviewed results require a reviewer and review date.
        // A submitter cannot validate their own proposal.
        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_review_check
            CHECK (
                (status = 'PENDING'
                    AND validated_by IS NULL
                    AND validated_at IS NULL)
                OR
                (status IN ('APPROVED', 'REJECTED')
                    AND validated_by IS NOT NULL
                    AND validated_at IS NOT NULL
                    AND (
                        submitted_by IS NULL
                        OR validated_by <> submitted_by
                    )
                )
            )
        ");

        // A teacher can submit only one proposal per student per deliberation.
        DB::statement("
            CREATE UNIQUE INDEX deliberation_results_teacher_proposal_unique
            ON deliberation_results (
                deliberation_id,
                enrollment_id,
                submitted_by
            )
            WHERE submitted_by IS NOT NULL
        ");

        // Only one approved official result per student per deliberation.
        DB::statement("
            CREATE UNIQUE INDEX deliberation_results_one_approved_unique
            ON deliberation_results (deliberation_id, enrollment_id)
            WHERE status = 'APPROVED'
        ");
    }

    /**
     * Reverse the approval workflow changes.
     */
    public function down(): void
    {
        // Remove the approval indexes.
        DB::statement("
            DROP INDEX IF EXISTS deliberation_results_one_approved_unique
        ");

        DB::statement("
            DROP INDEX IF EXISTS deliberation_results_teacher_proposal_unique
        ");

        // Remove the approval constraints.
        DB::statement("
            ALTER TABLE deliberation_results
            DROP CONSTRAINT IF EXISTS deliberation_results_review_check
        ");

        DB::statement("
            ALTER TABLE deliberation_results
            DROP CONSTRAINT IF EXISTS deliberation_results_pending_submitter_check
        ");

        DB::statement("
            ALTER TABLE deliberation_results
            DROP CONSTRAINT IF EXISTS deliberation_results_status_check
        ");

        // Remove the new columns and their foreign keys.
        Schema::table('deliberation_results', function (Blueprint $table) {
            $table->dropForeign(['submitted_by']);
            $table->dropForeign(['validated_by']);

            $table->dropColumn([
                'submitted_by',
                'status',
                'validated_by',
                'validated_at',
            ]);

            // Restore the original uniqueness restriction.
            $table->unique(
                ['deliberation_id', 'enrollment_id']
            );
        });
    }
};
