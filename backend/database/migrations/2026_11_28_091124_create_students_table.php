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
        Schema::create('students', function (Blueprint $table) {
            $table->id();

            // Optional login account
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            // Student identity
            $table->string('first_name');
            $table->string('last_name');

            // Personal information
            $table->date('date_of_birth');
            $table->string('gender', 10);
            $table->string('place_of_birth');
            $table->text('address');

            // Contact information
            $table->string('phone_number', 20)->nullable();



            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE students
            ADD CONSTRAINT students_gender_check
            CHECK (gender IN ('Male', 'Female'))
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
