<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\GradeHistory;
use App\Support\TeacherPortalAccess;
use Illuminate\Http\Request;

class GradeHistoryController extends Controller
{
    use TeacherPortalAccess;

    private const WITH = ['grade.enrollment.student', 'grade.assessment.classSubject.subject', 'grade.schoolClass', 'changedBy'];

    public function index(Request $request)
    {
        $teacher = $this->authorizeTeacher($request);
        $query = GradeHistory::query()->whereHas('grade.assessment', fn ($q) => $q->whereIn('class_subject_id', $this->assignedClassSubjectIds($teacher)))
            ->with(self::WITH);

        return response()->json($query->orderByDesc('created_at')->paginate(15));
    }

    public function show(Request $request, GradeHistory $grade_history)
    {
        $teacher = $this->authorizeTeacher($request);
        abort_unless($this->isAssigned($teacher, $grade_history->grade()->firstOrFail()->assessment()->value('class_subject_id')), 403, 'You are not assigned to this assessment.');
        $grade_history->load(self::WITH);

        return response()->json(['data' => $grade_history]);
    }
}
