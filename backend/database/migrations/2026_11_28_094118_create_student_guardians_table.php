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
        Schema::create('student_guardians', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();

            $table->foreignId('guardian_id')
                ->constrained('guardians')
                ->cascadeOnDelete();

            $table->string('relationship');

            $table->boolean('is_primary_contact')->default(false);

            $table->unique(['student_id', 'guardian_id']);


            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE student_guardians
            ADD CONSTRAINT student_guardians_relationship_check
            CHECK (
                relationship IN (
                    'FATHER',
                    'MOTHER',
                    'AUNT',
                    'UNCLE',
                    'BROTHER',
                    'SISTER',
                    'GRANDFATHER',
                    'GRANDMOTHER',
                    'GREAT_GRANDFATHER',
                    'GREAT_GRANDMOTHER',
                    'LEGAL_GUARDIAN',
                    'OTHER'
                )
            )
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_guardians');
    }
};
