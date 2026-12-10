<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Create the initial administrator account.
     */
    public function run(): void
    {
        // Retrieve administrator credentials from the environment.
        $name = env('ADMIN_NAME');
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        // Ensure all required administrator credentials are provided.
        if (!$name || !$email || !$password) {
            throw new RuntimeException(
                'Administrator credentials are missing from the environment.'
            );
        }

        // Create the administrator only if the email does not already exist.
        // Existing accounts will not have their information overwritten.
        User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => User::ROLE_ADMIN,
                'account_status' => User::STATUS_APPROVED,
                'is_active' => true,
                'remember_token' => Str::random(60),
            ]
        );
    }
}
