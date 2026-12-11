<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Support\TeacherPortalAccess;
use Illuminate\Http\Request;

class AssessmentController extends Controller
{
    use TeacherPortalAccess;

    private const WITH = [
        'schoolClass.educationLevel',
        'schoolClass.educationProgram',
        'schoolClass.specialization',
        'schoolClass.academicYear',
        'classSubject.subject',
        'classSubject.schoolClass.educationLevel',
        'classSubject.schoolClass.educationProgram',
        'classSubject.schoolClass.specialization',
        'classSubject.schoolClass.academicYear',
        'academicYear',
        'academicPeriod.academicYear',
        'gradingScale',
        'assessmentType',
    ];

    public function index(Request $request)
    {
        $teacher = $this->authorizeTeacher($request);
        $filters = $request->validate([
            'class_id' => ['sometimes', 'integer', 'exists:classes,id'],
            'class_subject_id' => ['sometimes', 'integer', 'exists:class_subjects,id'],
            'academic_period_id' => ['sometimes', 'integer', 'exists:academic_periods,id'],
        ]);
        $ids = $this->assignedClassSubjectIds($teacher);
        if (isset($filters['class_subject_id']) && !in_array((int) $filters['class_subject_id'], $ids, true)) {
            abort(403, 'You are not assigned to this subject.');
        }

        $query = Assessment::query()->whereIn('class_subject_id', $ids)->with(self::WITH);
        foreach (['class_id', 'class_subject_id', 'academic_period_id'] as $field) {
            if (isset($filters[$field])) $query->where($field, $filters[$field]);
        }

        return response()->json($query->orderByDesc('assessment_date')->paginate(15));
    }

    public function show(Request $request, Assessment $assessment)
    {
        $teacher = $this->authorizeTeacher($request);
        abort_unless($this->isAssigned($teacher, $assessment->class_subject_id), 403, 'You are not assigned to this subject.');
        $assessment->load([...self::WITH, 'grades.enrollment.student', 'gradeValidations']);

        return response()->json(['data' => $assessment]);
    }
}
