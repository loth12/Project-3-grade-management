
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
        Schema::create('report_card_items', function (Blueprint $table) {
            $table->id();

            // Parent report card
            $table->foreignId('report_card_id')
                ->constrained('report_cards')
                ->restrictOnDelete();

            // Subject represented in the report card
            $table->foreignId('subject_id')
                ->constrained('subjects')
                ->restrictOnDelete();

            // Historical snapshots
            $table->string('subject_name');
            $table->unsignedInteger('coefficient');

            // Final subject average for this academic period
            $table->decimal('average', 5, 2);

            // Optional teacher comment
            $table->text('teacher_comment')->nullable();

            // One entry per subject per report card
            $table->unique(['report_card_id', 'subject_id']);


            $table->timestamps();
        });

        // Ensure the subject coefficient is positive
        DB::statement("
            ALTER TABLE report_card_items
            ADD CONSTRAINT report_card_items_coefficient_check
            CHECK (coefficient > 0)
        ");

        // Ensure the subject average is non-negative
        DB::statement("
            ALTER TABLE report_card_items
            ADD CONSTRAINT report_card_items_average_check
            CHECK (average >= 0)
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_card_items');
    }
};
