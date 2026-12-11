<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreTeacherGradeValidationRequest;
use App\Models\Assessment;
use App\Models\GradeValidation;
use App\Services\GradeValidationService;
use App\Support\TeacherPortalAccess;
use Illuminate\Http\Request;

class GradeValidationController extends Controller
{
    use TeacherPortalAccess;

    public function __construct(private GradeValidationService $gradeValidationService) {}

    private const WITH = ['assessment.classSubject.subject', 'assessment.schoolClass', 'submittedBy', 'validatedBy'];

    public function index(Request $request)
    {
        $teacher = $this->authorizeTeacher($request);
        $query = GradeValidation::query()->whereHas('assessment', fn ($q) => $q->whereIn('class_subject_id', $this->assignedClassSubjectIds($teacher)))
            ->with(self::WITH);

        return response()->json($query->orderByDesc('created_at')->paginate(15));
    }

    public function store(StoreTeacherGradeValidationRequest $request)
    {
        $validation = $this->gradeValidationService->submitValidation($request->validated(), (int) $request->user()->id);
        $validation->load(self::WITH);

        return response()->json(['message' => 'Grade validation submitted successfully.', 'data' => $validation], 201);
    }

    public function show(Request $request, GradeValidation $grade_validation)
    {
        $teacher = $this->authorizeTeacher($request);
        $assigned = $this->isAssigned($teacher, $grade_validation->assessment()->value('class_subject_id'));
        abort_unless($assigned || (int) $grade_validation->submitted_by === (int) $request->user()->id, 403, 'You are not authorized to view this validation.');
        $grade_validation->load(self::WITH);

        return response()->json(['data' => $grade_validation]);
    }
}
