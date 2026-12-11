<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssessmentTypeRequest;
use App\Http\Requests\UpdateAssessmentTypeRequest;
use App\Models\AssessmentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssessmentTypeController extends Controller
{
    /**
     * Ensure that only administrators can manage assessment types.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage assessment types.'
        );
    }

    /**
     * Display all assessment types.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $assessmentTypes = AssessmentType::query()
            ->orderBy('name')
            ->paginate(15);

        return response()->json($assessmentTypes);
    }

    /**
     * Store a newly created assessment type.
     */
    public function store(StoreAssessmentTypeRequest $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $assessmentType = AssessmentType::create($request->validated());

        return response()->json([
            'message' => 'Assessment type created successfully.',
            'assessment_type' => $assessmentType,
        ], 201);
    }

    /**
     * Display the specified assessment type.
     */
    public function show(
        Request $request,
        AssessmentType $assessment_type
    ): JsonResponse {
        $this->authorizeAdmin($request);

        return response()->json([
            'assessment_type' => $assessment_type,
        ], 200);
    }

    /**
     * Update the specified assessment type.
     */
    public function update(
        UpdateAssessmentTypeRequest $request,
        AssessmentType $assessment_type
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $assessment_type->update($request->validated());

        return response()->json([
            'message' => 'Assessment type updated successfully.',
            'assessment_type' => $assessment_type->refresh(),
        ], 200);
    }

    /**
     * Remove the specified assessment type.
     */
    public function destroy(
        Request $request,
        AssessmentType $assessment_type
    ): JsonResponse {
        $this->authorizeAdmin($request);

        if ($assessment_type->assessments()->exists()) {
            return response()->json([
                'message' => 'This assessment type cannot be deleted because it is associated with existing assessments.',
            ], 409);
        }

        $assessment_type->delete();

        return response()->json([
            'message' => 'Assessment type deleted successfully.',
        ], 200);
    }
}
