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
        Schema::create('grade_histories', function (Blueprint $table) {
            // Primary key
            $table->id();

            // Grade that was modified
            $table->foreignId('grade_id')->constrained('grades')->restrictOnDelete();

            // User account responsible for the modification
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();

            // Score before and after the modification
            // Nullable because a grade can change between a score and a non-numerical status
            $table->decimal('old_score', 5, 2)->nullable();
            $table->decimal('new_score', 5, 2)->nullable();

            // Grade status before and after the modification
            $table->string('old_status');
            $table->string('new_status');

            // Explanation for the modification
            $table->text('reason');


            // Only creation timestamp because history records are append-only
            $table->timestamp('created_at')->useCurrent();
        });
        // Ensure historical scores are NULL or non-negative
        DB::statement("
            ALTER TABLE grade_histories
            ADD CONSTRAINT grade_histories_scores_check
            CHECK (
                (old_score IS NULL OR old_score >= 0)
                AND
                (new_score IS NULL OR new_score >= 0)
            )
        ");

        // Restrict historical statuses to permitted values
        DB::statement("
            ALTER TABLE grade_histories
            ADD CONSTRAINT grade_histories_statuses_check
            CHECK (
                old_status IN ('GRADED', 'ABSENT', 'EXCUSED', 'EXEMPTED')
                AND
                new_status IN ('GRADED', 'ABSENT', 'EXCUSED', 'EXEMPTED')
            )
        ");

        // Ensure old status and old score are consistent
        DB::statement("
            ALTER TABLE grade_histories
            ADD CONSTRAINT grade_histories_old_status_score_check
            CHECK (
                (old_status = 'GRADED' AND old_score IS NOT NULL)
                OR
                (old_status IN ('ABSENT', 'EXCUSED', 'EXEMPTED') AND old_score IS NULL)
            )
        ");

        // Ensure new status and new score are consistent
        DB::statement("
            ALTER TABLE grade_histories
            ADD CONSTRAINT grade_histories_new_status_score_check
            CHECK (
                (new_status = 'GRADED' AND new_score IS NOT NULL)
                OR
                (new_status IN ('ABSENT', 'EXCUSED', 'EXEMPTED') AND new_score IS NULL)
            )
        ");

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grade_histories');
    }
};
