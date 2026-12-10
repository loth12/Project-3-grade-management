
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add role and approval information to user accounts.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // The role is assigned by an administrator after verification.
            $table->string('role', 20)->nullable();

            // New accounts must be approved before accessing the system.
            $table->string('account_status', 20)->default('PENDING');
        });

        // Restrict roles to the four supported account types.
        // NULL is allowed while an account is awaiting approval.
        DB::statement("
            ALTER TABLE users
            ADD CONSTRAINT users_role_check
            CHECK (
                role IS NULL
                OR role IN ('ADMIN', 'TEACHER', 'STUDENT', 'GUARDIAN')
            )
        ");

        // Restrict account statuses to the supported values.
        DB::statement("
            ALTER TABLE users
            ADD CONSTRAINT users_account_status_check
            CHECK (
                account_status IN ('PENDING', 'APPROVED', 'REJECTED')
            )
        ");

        // An approved account must have an assigned role.
        DB::statement("
            ALTER TABLE users
            ADD CONSTRAINT users_approved_role_check
            CHECK (
                account_status <> 'APPROVED'
                OR role IS NOT NULL
            )
        ");

        // Pending and rejected accounts must not have an assigned role.
        DB::statement("
            ALTER TABLE users
            ADD CONSTRAINT users_unapproved_role_check
            CHECK (
                account_status = 'APPROVED'
                OR role IS NULL
            )
        ");
    }

    /**
     * Remove the account role and approval information.
     */
    public function down(): void
    {
        DB::statement("
            ALTER TABLE users
            DROP CONSTRAINT IF EXISTS users_unapproved_role_check
        ");

        DB::statement("
            ALTER TABLE users
            DROP CONSTRAINT IF EXISTS users_approved_role_check
        ");

        DB::statement("
            ALTER TABLE users
            DROP CONSTRAINT IF EXISTS users_account_status_check
        ");

        DB::statement("
            ALTER TABLE users
            DROP CONSTRAINT IF EXISTS users_role_check
        ");

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'account_status']);
        });
    }
};
