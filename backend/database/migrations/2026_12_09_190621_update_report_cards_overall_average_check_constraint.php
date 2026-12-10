
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("
            ALTER TABLE report_cards
            DROP CONSTRAINT report_cards_overall_average_check
        ");

        DB::statement("
            ALTER TABLE report_cards
            ADD CONSTRAINT report_cards_overall_average_check
            CHECK (
                overall_average IS NULL
                OR overall_average BETWEEN 0 AND 20
            )
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("
            ALTER TABLE report_cards
            DROP CONSTRAINT report_cards_overall_average_check
        ");

        DB::statement("
            ALTER TABLE report_cards
            ADD CONSTRAINT report_cards_overall_average_check
            CHECK (
                overall_average IS NULL
                OR overall_average >= 0
            )
        ");
    }
};
