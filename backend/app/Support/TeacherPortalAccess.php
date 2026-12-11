<?php

namespace App\Support;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;

trait TeacherPortalAccess
{
    protected function teacherFor(Request $request): ?Teacher
    {
        $user = $request->user();

        if (!$user || $user->role !== User::ROLE_TEACHER) {
            return null;
        }

        $teacher = $user->teacher;

        return $teacher && $teacher->is_active ? $teacher : null;
    }

    protected function authorizeTeacher(Request $request): Teacher
    {
        $user = $request->user();
        abort_unless($user && $user->role === User::ROLE_TEACHER, 403, 'Only teachers can access this portal.');

        $teacher = $user->teacher;
        abort_unless($teacher, 403, 'Your account is not linked to a teacher profile.');
        abort_unless($teacher->is_active === true, 403, 'Your teacher profile has been deactivated.');

        return $teacher;
    }

    protected function isAssigned(Teacher $teacher, int|string|null $classSubjectId): bool
    {
        return $classSubjectId !== null && $teacher->assignments()
            ->where('class_subject_id', $classSubjectId)
            ->exists();
    }

    protected function assignedClassSubjectIds(Teacher $teacher): array
    {
        return $teacher->assignments()->pluck('class_subject_id')->map(fn ($id) => (int) $id)->all();
    }
}
