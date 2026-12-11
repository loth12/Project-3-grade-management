<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Http\Controllers\Controller;
use App\Models\DeliberationResult;
use App\Models\Student;
use App\Support\GuardianPortalAccess;
use Illuminate\Http\Request;

class DeliberationResultController extends Controller
{
    use GuardianPortalAccess;

    public function index(Request $request, Student $student)
    {
        $guardian = $this->authorizeGuardian($request);
        $this->authorizeLinkedStudent($guardian, $student);

        $results = DeliberationResult::query()
            ->whereHas('enrollment', fn ($q) => $q->where('student_id', $student->id))
            ->whereHas('deliberation', fn ($q) => $q->where('status', 'COMPLETED'))
            ->where('status', DeliberationResult::STATUS_APPROVED)
            ->whereNull('submitted_by')
            ->whereNull('class_subject_id')
            ->whereNotNull('decision')
            ->whereNotNull('validated_by')
            ->whereNotNull('validated_at')
            ->with(['deliberation.academicPeriod', 'deliberation.schoolClass', 'enrollment'])
            ->latest()
            ->paginate(15);

        return response()->json($results);
    }
}
