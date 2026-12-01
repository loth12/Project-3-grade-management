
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
        Schema::create('deliberation_results', function (Blueprint $table) {
            // Primary key
            $table->id();

            // The deliberation session in which the student's academic outcome is determined
            $table->foreignId('deliberation_id')
                ->constrained('deliberations')
                ->restrictOnDelete();

            // The student's enrollment for the academic year being deliberated
            $table->foreignId('enrollment_id')
                ->constrained('enrollments')
                ->restrictOnDelete();

            // The student's average used during the deliberation
            // Stored as a snapshot to preserve the official deliberation result
            $table->decimal('average', 5, 2);

            // Final academic decision: PASSED, REPEATED or CONDITIONAL
            $table->string('decision');

            // Optional explanation or remarks concerning the student's result
            $table->text('comments')->nullable();

            // Prevents the same enrollment from receiving multiple results
            // within the same deliberation
            $table->unique(['deliberation_id', 'enrollment_id']);

            // Automatically manages created_at and updated_at
            $table->timestamps();
        });
        // Ensure the student's average cannot be negative
        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_average_check
            CHECK (average >= 0)
        ");

        // Restrict decisions to the permitted values
        DB::statement("
            ALTER TABLE deliberation_results
            ADD CONSTRAINT deliberation_results_decision_check
            CHECK (decision IN ('PASSED', 'REPEATED', 'CONDITIONAL'))
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deliberation_results');
    }
};
