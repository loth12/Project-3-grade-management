
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE deliberation_results
            DROP CONSTRAINT deliberation_results_decision_check
        ");

        DB::statement("
            ALTER TABLE deliberation_results
            ALTER COLUMN decision DROP NOT NULL
        ");

        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_decision_workflow_check
            CHECK (
                (
                    status = 'APPROVED'
                    AND submitted_by IS NULL
                    AND class_subject_id IS NULL
                    AND decision IS NOT NULL
                    AND decision IN ('PASSED', 'REPEATED', 'CONDITIONAL')
                )
                OR
                (
                    status IN ('PENDING', 'ACCEPTED', 'REJECTED')
                    AND submitted_by IS NOT NULL
                    AND class_subject_id IS NOT NULL
                    AND decision IS NULL
                )
            )
        ");
    }

    public function down(): void
    {
        $hasNullDecisions = DB::table('deliberation_results')
            ->whereNull('decision')
            ->exists();

        if ($hasNullDecisions) {
            throw new \RuntimeException(
                'Cannot reverse this migration while deliberation results have NULL decisions.'
            );
        }

        DB::statement("
            ALTER TABLE deliberation_results
            DROP CONSTRAINT deliberation_results_decision_workflow_check
        ");

        DB::statement("
            ALTER TABLE deliberation_results
            ALTER COLUMN decision SET NOT NULL
        ");

        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_decision_check
            CHECK (decision IN ('PASSED', 'REPEATED', 'CONDITIONAL'))
        ");
    }
};
