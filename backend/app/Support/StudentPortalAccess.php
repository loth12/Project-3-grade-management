<?php

namespace App\Support;

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;

trait StudentPortalAccess
{
    protected function authorizeStudent(Request $request): Student
    {
        $user = $request->user();
        abort_unless($user && $user->role === User::ROLE_STUDENT, 403, 'Only students can access this portal.');

        $student = $user->student;
        abort_unless($student, 403, 'Your account is not linked to a student profile.');

        return $student;
    }
}
