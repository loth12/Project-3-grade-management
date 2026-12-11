<?php

namespace App\Services;

use App\Models\User;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Guardian;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserService
{
    /**
     * Register a new account awaiting administrator approval.
     */
    public function register(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => null,
            'account_status' => 'PENDING',
            'is_active' => true,
        ]);
    }

    /**
     * Update a user's profile and account information.
     */
    public function update(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor) {
            $isAdmin = $actor->role === 'ADMIN';

            $user->fill(array_intersect_key($data, array_flip([
                'name',
                'email',
                'password',
            ])));

            if (!$isAdmin) {
                $user->save();

                return $user->refresh();
            }

            if (array_key_exists('is_active', $data)) {
                $user->is_active = $data['is_active'];
            }

            $hasRole = array_key_exists('role', $data);
            $hasProfile = array_key_exists('profile_id', $data);
            $hasStatus = array_key_exists('account_status', $data);

            if ($hasStatus) {
                $newStatus = $data['account_status'];
                $currentStatus = $user->account_status;

                if ($newStatus === 'APPROVED') {
                    $this->approveAccount($user, $data);
                } elseif ($newStatus === 'REJECTED') {
                    if ($currentStatus === 'APPROVED') {
                        throw ValidationException::withMessages([
                            'account_status' => 'An approved account cannot be rejected. Deactivate it instead.',
                        ]);
                    }

                    if ($hasRole || $hasProfile) {
                        throw ValidationException::withMessages([
                            'role' => 'A role and profile cannot be assigned to a rejected account.',
                        ]);
                    }

                    $this->unlinkProfiles($user);
                    $user->role = null;
                    $user->account_status = 'REJECTED';
                } elseif ($newStatus === 'PENDING') {
                    if ($currentStatus === 'APPROVED') {
                        throw ValidationException::withMessages([
                            'account_status' => 'An approved account cannot be returned to pending.',
                        ]);
                    }

                    if ($hasRole || $hasProfile) {
                        throw ValidationException::withMessages([
                            'role' => 'A role and profile cannot be assigned to a pending account.',
                        ]);
                    }

                    $this->unlinkProfiles($user);
                    $user->role = null;
                    $user->account_status = 'PENDING';
                } else {
                    throw ValidationException::withMessages([
                        'account_status' => 'Invalid account status.',
                    ]);
                }
            } elseif ($hasRole || $hasProfile) {
                throw ValidationException::withMessages([
                    'role' => 'Role and profile assignment must be performed during account approval.',
                ]);
            }

            $user->save();

            if (
                !$user->is_active
                || $user->account_status !== User::STATUS_APPROVED
                || $user->wasChanged('role')
            ) {
                $user->tokens()->delete();
            }

            return $user->refresh();
        });
    }

    /**
     * Approve an account, assign its role, and link its profile if required.
     */
    private function approveAccount(User $user, array $data): void
    {
        $role = $data['role'] ?? null;

        if (!$role) {
            throw ValidationException::withMessages([
                'role' => 'A role is required to approve an account.',
            ]);
        }

        if ($role === 'ADMIN') {
            $this->unlinkProfiles($user);
        } else {
            $profileId = $data['profile_id'] ?? null;

            if (!$profileId) {
                throw ValidationException::withMessages([
                    'profile_id' => 'A profile is required for this role.',
                ]);
            }

            $this->linkProfile($user, $role, (int) $profileId);
        }

        $user->role = $role;
        $user->account_status = 'APPROVED';
    }

    /**
     * Link a user to an existing teacher, student, or guardian profile.
     */
    private function linkProfile(User $user, string $role, int $profileId): void
    {
        $model = match ($role) {
            'TEACHER' => Teacher::class,
            'STUDENT' => Student::class,
            'GUARDIAN' => Guardian::class,
            default => null,
        };

        if (!$model) {
            throw ValidationException::withMessages([
                'role' => 'Invalid role for profile linking.',
            ]);
        }

        $profile = $model::query()
            ->lockForUpdate()
            ->find($profileId);

        if (!$profile) {
            throw ValidationException::withMessages([
                'profile_id' => 'The selected profile does not exist.',
            ]);
        }

        if ($profile->user_id !== null && $profile->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'profile_id' => 'This profile is already linked to another account.',
            ]);
        }

        $this->unlinkProfiles($user);

        $profile->user_id = $user->id;
        $profile->save();
    }

    /**
     * Remove all teacher, student, and guardian profile links
     * belonging to the specified user.
     */
    private function unlinkProfiles(User $user): void
    {
        foreach ([Teacher::class, Student::class, Guardian::class] as $model) {
            $model::where('user_id', $user->id)->update([
                'user_id' => null,
            ]);
        }
    }
}
