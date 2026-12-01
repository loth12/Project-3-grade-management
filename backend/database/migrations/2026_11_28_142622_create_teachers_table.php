<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            // Primary key
            $table->id();

            // Optional link to the teacher's authentication account.
            // Unique ensures that one user account belongs to at most one teacher.
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            // Teacher's personal information
            $table->string('first_name');
            $table->string('last_name');

            // Phone numbers are strings because they may contain country codes
            // and leading zeros. They are not necessarily unique.
            $table->string('phone_number', 20);

            // Optional contact and professional information
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('specialization')->nullable();

            // Employment information
            $table->date('hire_date')->nullable();
            $table->boolean('is_active')->default(true);

            // Automatically creates created_at and updated_at.
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teachers');
    }
};
