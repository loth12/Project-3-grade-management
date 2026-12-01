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
            Schema::create('grading_scales', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('minimum_score', 5, 2);
            $table->decimal('maximum_score', 5, 2);
            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE grading_scales
            ADD CONSTRAINT grading_scales_maximum_check
            CHECK (maximum_score > minimum_score)
        ");

        DB::statement("
            ALTER TABLE grading_scales
            ADD CONSTRAINT grading_scales_minimum_check
            CHECK (minimum_score >= 0)
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grading_scales');
    }
};
