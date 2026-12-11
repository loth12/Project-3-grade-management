<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreTeacherGradeRequest;
use App\Http\Requests\Teacher\UpdateTeacherGradeRequest;
use App\Models\Assessment;
use App\Models\Grade;
use App\Support\TeacherPortalAccess;
use App\Services\GradeService;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    use TeacherPortalAccess;

    public function __construct(private GradeService $gradeService) {}

    private function eagerLoad(Grade $grade): Grade
    {
        return $grade->load(['enrollment.student', 'assessment.classSubject.subject', 'schoolClass']);
    }

    public function index(Request $request)
    {
        $teacher = $this->authorizeTeacher($request);
        $filters = $request->validate([
            'assessment_id' => ['sometimes', 'integer', 'exists:assessments,id'],
            'class_id' => ['sometimes', 'integer', 'exists:classes,id'],
            'enrollment_id' => ['sometimes', 'integer', 'exists:enrollments,id'],
        ]);
        if (isset($filters['assessment_id'])) {
            $assessment = Assessment::findOrFail($filters['assessment_id']);
            abort_unless($this->isAssigned($teacher, $assessment->class_subject_id), 403, 'You are not assigned to this assessment.');
        }
        $query = Grade::query()->whereHas('assessment', fn ($q) => $q->whereIn('class_subject_id', $this->assignedClassSubjectIds($teacher)))
            ->with(['enrollment.student', 'assessment.classSubject.subject', 'schoolClass']);
        foreach (['assessment_id', 'class_id', 'enrollment_id'] as $field) {
            if (isset($filters[$field])) $query->where($field, $filters[$field]);
        }

        return response()->json($query->orderByDesc('created_at')->paginate(15));
    }

    public function show(Request $request, Grade $grade)
    {
        $teacher = $this->authorizeTeacher($request);
        abort_unless($this->isAssigned($teacher, $grade->assessment()->value('class_subject_id')), 403, 'You are not assigned to this assessment.');
        $grade->load(['enrollment.student', 'assessment.classSubject.subject', 'schoolClass', 'gradeHistories.changedBy']);

        return response()->json(['data' => $grade]);
    }

    public function store(StoreTeacherGradeRequest $request)
    {
        $grade = $this->gradeService->createGrade($request->validated());
        $this->eagerLoad($grade);

        return response()->json(['message' => 'Grade created successfully.', 'data' => $grade], 201);
    }

    public function update(UpdateTeacherGradeRequest $request, Grade $grade)
    {
        $grade = $this->gradeService->updateGrade($grade, $request->validated(), (int) $request->user()->id);
        $this->eagerLoad($grade);

        return response()->json(['message' => 'Grade updated successfully.', 'data' => $grade]);
    }

    public function destroy(Request $request, Grade $grade)
    {
        $teacher = $this->authorizeTeacher($request);
        abort_unless($this->isAssigned($teacher, $grade->assessment()->value('class_subject_id')), 403, 'You are not assigned to this assessment.');
        if (!$this->gradeService->deleteGrade($grade)) {
            return response()->json(['message' => 'This grade cannot be deleted because it has history records.'], 409);
        }

        return response()->json(['message' => 'Grade deleted successfully.']);
    }
}
