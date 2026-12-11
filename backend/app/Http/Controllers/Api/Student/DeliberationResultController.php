<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\DeliberationResult;
use App\Support\StudentPortalAccess;
use Illuminate\Http\Request;

class DeliberationResultController extends Controller
{
    use StudentPortalAccess;

    public function index(Request $request)
    {
        $student = $this->authorizeStudent($request);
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
