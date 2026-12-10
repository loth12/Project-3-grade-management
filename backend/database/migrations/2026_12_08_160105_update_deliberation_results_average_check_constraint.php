
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Update the average constraint to enforce a maximum of 20.
     */
    public function up(): void
    {
        DB::statement("
            ALTER TABLE deliberation_results
            DROP CONSTRAINT deliberation_results_average_check
        ");

        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_average_check
            CHECK (average >= 0 AND average <= 20)
        ");
    }

    /**
     * Restore the previous average constraint.
     */
    public function down(): void
    {
        DB::statement("
            ALTER TABLE deliberation_results
            DROP CONSTRAINT deliberation_results_average_check
        ");

        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_average_check
            CHECK (average >= 0)
        ");
    }
};
