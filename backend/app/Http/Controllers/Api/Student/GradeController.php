<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Support\StudentPortalAccess;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    use StudentPortalAccess;

    private const WITH = [
        'enrollment', 'assessment.classSubject.subject', 'assessment.assessmentType',
        'assessment.academicPeriod', 'assessment.gradingScale', 'schoolClass',
    ];

    public function index(Request $request)
    {
        $student = $this->authorizeStudent($request);
        $filters = $request->validate([
            'academic_period_id' => ['sometimes', 'integer', 'exists:academic_periods,id'],
            'enrollment_id' => ['sometimes', 'integer', 'exists:enrollments,id'],
        ]);

        if (isset($filters['enrollment_id']) && !$student->enrollments()->whereKey($filters['enrollment_id'])->exists()) {
            abort(403, 'You are not authorized to view grades for this enrollment.');
        }

        $query = Grade::query()
            ->whereHas('enrollment', fn ($q) => $q->where('student_id', $student->id))
            ->with(self::WITH);
        if (isset($filters['academic_period_id'])) {
            $query->whereHas('assessment', fn ($q) => $q->where('academic_period_id', $filters['academic_period_id']));
        }
        if (isset($filters['enrollment_id'])) {
            $query->where('enrollment_id', $filters['enrollment_id']);
        }

        return response()->json($query->orderByDesc('created_at')->paginate(15));
    }

    public function show(Request $request, Grade $grade)
    {
        $student = $this->authorizeStudent($request);
        abort_unless((int) $grade->enrollment()->value('student_id') === (int) $student->id, 403, 'You are not authorized to view this grade.');
        $grade->load(self::WITH);

        return response()->json(['data' => $grade]);
    }
}
