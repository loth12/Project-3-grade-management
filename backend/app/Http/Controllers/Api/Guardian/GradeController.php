<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\Student;
use App\Support\GuardianPortalAccess;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    use GuardianPortalAccess;

    private const WITH = [
        'enrollment', 'assessment.classSubject.subject', 'assessment.assessmentType',
        'assessment.academicPeriod', 'assessment.gradingScale',
    ];

    public function index(Request $request, Student $student)
    {
        $guardian = $this->authorizeGuardian($request);
        $this->authorizeLinkedStudent($guardian, $student);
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
}
