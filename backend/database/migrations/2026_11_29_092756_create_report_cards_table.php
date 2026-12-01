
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
        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();

            // Student enrollment associated with this report card
            $table->foreignId('enrollment_id')
                ->constrained('enrollments')
                ->restrictOnDelete();

            // Academic term or semester
            $table->foreignId('academic_period_id')
                ->constrained('academic_periods')
                ->restrictOnDelete();

            // User responsible for publishing the report card
            $table->foreignId('published_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // Publication state
            $table->string('status')->default('DRAFT');

            // Set only when the report card is published
            $table->timestamp('published_at')->nullable();

            $table->decimal('overall_average', 5, 2)->nullable();
            $table->unsignedInteger('class_rank')->nullable();

            // A report card per enrollment and academic period
            $table->unique(['enrollment_id', 'academic_period_id']);

            $table->timestamps();
        });

        // Ensure the overall average is non-negative
        DB::statement("
            ALTER TABLE report_cards
            ADD CONSTRAINT report_cards_overall_average_check
            CHECK (overall_average IS NULL OR overall_average >= 0)
        ");

        // Ensure the class rank is positive when provided
        DB::statement("
            ALTER TABLE report_cards
            ADD CONSTRAINT report_cards_class_rank_check
            CHECK (class_rank IS NULL OR class_rank > 0)
        ");

        // Ensure publication status and publication details are consistent
        DB::statement("
            ALTER TABLE report_cards
            ADD CONSTRAINT report_cards_publication_consistency_check
            CHECK (
                (
                    status = 'DRAFT'
                    AND published_at IS NULL
                    AND published_by IS NULL
                )
                OR
                (
                    status = 'PUBLISHED'
                    AND published_at IS NOT NULL
                    AND published_by IS NOT NULL
                )
            )
        ");

        // Restrict report card statuses
        DB::statement("
            ALTER TABLE report_cards
            ADD CONSTRAINT report_cards_status_check
            CHECK (status IN ('DRAFT', 'PUBLISHED'))
        ");

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_cards');
    }
};
