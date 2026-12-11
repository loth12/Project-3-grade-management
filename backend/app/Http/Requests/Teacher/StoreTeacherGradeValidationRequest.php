<?php

namespace App\Http\Requests\Teacher;

use App\Http\Requests\StoreGradeValidationRequest;
use App\Models\Assessment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StoreTeacherGradeValidationRequest extends StoreGradeValidationRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $teacher = $user?->role === User::ROLE_TEACHER ? $user->teacher : null;

        if (!$teacher || !$teacher->is_active) {
            return false;
        }

        $assessmentId = $this->input('assessment_id');
        $assessment = is_numeric($assessmentId) ? Assessment::find($assessmentId) : null;

        return !$assessment || DB::table('teacher_assignments')
            ->where('teacher_id', $teacher->id)
            ->where('class_subject_id', $assessment->class_subject_id)
            ->exists();
    }
}
