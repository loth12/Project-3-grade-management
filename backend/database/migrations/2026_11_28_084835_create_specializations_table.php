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
        Schema::create('specializations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('education_program_id')
                  ->constrained('education_programs')
                  ->restrictOnDelete();

            $table->string('name');
            $table->string('code');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);

            $table->unique(['education_program_id', 'code']);
            $table->unique(['education_program_id', 'id']);



            $table->timestamps();
        });
        DB::statement("
            ALTER TABLE specializations
            ADD CONSTRAINT specializations_display_order_check
            CHECK (display_order >= 0)
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('specializations');
    }
};
