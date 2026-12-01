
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
        Schema::create('deliberations', function (Blueprint $table) {
            // Primary key
            $table->id();

            // The academic period (term or semester) being deliberated
            $table->foreignId('academic_period_id')
                ->constrained('academic_periods')
                ->restrictOnDelete();

            // The class whose students are participating in this deliberation
            $table->foreignId('class_id')
                ->constrained('classes')
                ->restrictOnDelete();

            // The user responsible for conducting the deliberation
            $table->foreignId('conducted_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Date on which the deliberation takes place
            $table->date('deliberation_date');

            // Current status: DRAFT or COMPLETED
            // The application must explicitly provide the initial status
            $table->string('status');

            // Optional general comments about the deliberation session
            $table->text('comments')->nullable();

            // Prevents multiple deliberations for the same class and academic period
            $table->unique(['academic_period_id', 'class_id']);

            $table->unique(['id', 'class_id']);



            // Automatically manages created_at and updated_at
            $table->timestamps();
        });
        // Restricts status to the permitted values
        DB::statement("
            ALTER TABLE deliberations
            ADD CONSTRAINT deliberations_status_check
            CHECK (status IN ('DRAFT', 'COMPLETED'))
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deliberations');
    }
};
