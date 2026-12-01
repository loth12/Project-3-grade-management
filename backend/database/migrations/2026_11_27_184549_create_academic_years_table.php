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
       Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE academic_years
            ADD CONSTRAINT academic_years_dates_check
            CHECK (end_date > start_date)
        ");

        // Ensure only one academic year is active at a time.
        DB::statement("
            CREATE UNIQUE INDEX academic_years_one_active
            ON academic_years (is_active)
            WHERE is_active = TRUE
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS academic_years_one_active');
        Schema::dropIfExists('academic_years');
    }
};
