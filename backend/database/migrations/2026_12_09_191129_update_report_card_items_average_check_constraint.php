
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
            ALTER TABLE report_card_items
            DROP CONSTRAINT report_card_items_average_check
        ");

        DB::statement("
            ALTER TABLE report_card_items
            ADD CONSTRAINT report_card_items_average_check
            CHECK (average BETWEEN 0 AND 20)
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("
            ALTER TABLE report_card_items
            DROP CONSTRAINT report_card_items_average_check
        ");

        DB::statement("
            ALTER TABLE report_card_items
            ADD CONSTRAINT report_card_items_average_check
            CHECK (average >= 0)
        ");
    }
};
