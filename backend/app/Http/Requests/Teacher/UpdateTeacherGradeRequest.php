<?php

namespace App\Http\Requests\Teacher;

use App\Http\Requests\UpdateGradeRequest;
use App\Models\Assessment;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateTeacherGradeRequest extends UpdateGradeRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $teacher = $user?->role === User::ROLE_TEACHER ? $user->teacher : null;
        $grade = $this->route('grade');

        if (!$teacher || !$teacher->is_active || !$grade instanceof Grade) {
            return false;
        }

        $assigned = fn ($classSubjectId) => DB::table('teacher_assignments')
            ->where('teacher_id', $teacher->id)
            ->where('class_subject_id', $classSubjectId)
            ->exists();

        if (!$assigned($grade->assessment()->value('class_subject_id'))) {
            return false;
        }

        $assessmentId = $this->input('assessment_id');
        if (is_numeric($assessmentId) && ($assessment = Assessment::find($assessmentId))) {
            return $assigned($assessment->class_subject_id);
        }

        return true;
    }
}
