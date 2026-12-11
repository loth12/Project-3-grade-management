<?php

namespace App\Support;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;

trait GuardianPortalAccess
{
    protected function authorizeGuardian(Request $request): Guardian
    {
        $user = $request->user();
        abort_unless($user && $user->role === User::ROLE_GUARDIAN, 403, 'Only guardians can access this portal.');

        $guardian = $user->guardian;
        abort_unless($guardian, 403, 'Your account is not linked to a guardian profile.');

        return $guardian;
    }

    protected function authorizeLinkedStudent(Guardian $guardian, Student $student): Student
    {
        abort_unless(
            $guardian->students()->whereKey($student->id)->exists(),
            403,
            "You are not authorized to access this student's records."
        );

        return $student;
    }
}
