<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssessmentRequest;
use App\Http\Requests\UpdateAssessmentRequest;
use App\Models\Assessment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssessmentController extends Controller
{
    /**
     * Ensure that only administrators can manage assessments.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage assessments.'
        );
    }

    /**
     * Display a paginated list of assessments.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $assessments = Assessment::with([
            'schoolClass',
            'classSubject.subject',
            'academicYear',
            'academicPeriod',
            'gradingScale',
            'assessmentType',
        ])
            ->orderByDesc('assessment_date')
            ->paginate(15);

        return response()->json([
            'assessments' => $assessments,
        ]);
    }

    /**
     * Store a newly created assessment.
     */
    public function store(StoreAssessmentRequest $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $assessment = Assessment::create($request->validated());

        $assessment->load([
            'schoolClass',
            'classSubject.subject',
            'academicYear',
            'academicPeriod',
            'gradingScale',
            'assessmentType',
        ]);

        return response()->json([
            'message' => 'Assessment created successfully.',
            'assessment' => $assessment,
        ], 201);
    }

    /**
     * Display a specific assessment.
     */
    public function show(
        Request $request,
        Assessment $assessment
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $assessment->load([
            'schoolClass',
            'classSubject.subject',
            'academicYear',
            'academicPeriod',
            'gradingScale',
            'assessmentType',
            'grades',
            'gradeValidations',
        ]);

        return response()->json([
            'assessment' => $assessment,
        ]);
    }

    /**
     * Update an existing assessment.
     */
    public function update(
        UpdateAssessmentRequest $request,
        Assessment $assessment
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $assessment->update($request->validated());

        $assessment->refresh()->load([
            'schoolClass',
            'classSubject.subject',
            'academicYear',
            'academicPeriod',
            'gradingScale',
            'assessmentType',
        ]);

        return response()->json([
            'message' => 'Assessment updated successfully.',
            'assessment' => $assessment,
        ]);
    }

    /**
     * Delete an assessment without dependent records.
     */
    public function destroy(
        Request $request,
        Assessment $assessment
    ): JsonResponse {
        $this->authorizeAdmin($request);

        if ($assessment->grades()->exists()) {
            return response()->json([
                'message' => 'This assessment cannot be deleted because it has recorded grades.',
            ], 409);
        }

        if ($assessment->gradeValidations()->exists()) {
            return response()->json([
                'message' => 'This assessment cannot be deleted because it has associated grade validations.',
            ], 409);
        }

        $assessment->delete();

        return response()->json([
            'message' => 'Assessment deleted successfully.',
        ]);
    }
}
