<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGradingScaleRequest;
use App\Http\Requests\UpdateGradingScaleRequest;
use App\Models\GradingScale;
use Illuminate\Http\JsonResponse;

class GradingScaleController extends Controller
{
    /**
     * Display a paginated list of grading scales.
     *
     * Only the number of assessments is included: loading the
     * assessments themselves would be too expensive for a list.
     */
    public function index(): JsonResponse
    {
        $gradingScales = GradingScale::withCount('assessments')
            ->latest()
            ->paginate(15);

        return response()->json([
            'grading_scales' => $gradingScales,
        ], 200);
    }

    /**
     * Store a newly created grading scale.
     *
     * The StoreGradingScaleRequest validates the submitted data
     * before the grading scale is created.
     */
    public function store(StoreGradingScaleRequest $request): JsonResponse
    {
        // Retrieve only the validated request data.
        $validatedGradingScale = $request->validated();

        // Create the grading scale.
        $gradingScale = GradingScale::create($validatedGradingScale);

        // Report how many assessments already rely on this scale.
        $gradingScale->loadCount('assessments');

        return response()->json([
            'message' => 'Grading scale created successfully.',
            'grading_scale' => $gradingScale,
        ], 201);
    }

    /**
     * Display the specified grading scale.
     *
     * Laravel automatically retrieves the scale through route model binding.
     */
    public function show(GradingScale $gradingScale): JsonResponse
    {
        $gradingScale->loadCount('assessments');

        return response()->json([
            'grading_scale' => $gradingScale,
        ], 200);
    }

    /**
     * Update the specified grading scale.
     *
     * The UpdateGradingScaleRequest validates the submitted data
     * before the existing grading scale is updated.
     */
    public function update(
        UpdateGradingScaleRequest $request,
        GradingScale $gradingScale
    ): JsonResponse {
        // Retrieve only the validated request data.
        $validatedGradingScale = $request->validated();

        // Update the existing grading scale.
        $gradingScale->update($validatedGradingScale);

        // Refresh the model to retrieve its latest database values.
        $gradingScale->refresh()->loadCount('assessments');

        return response()->json([
            'message' => 'Grading scale updated successfully.',
            'grading_scale' => $gradingScale,
        ], 200);
    }

    /**
     * Delete the specified grading scale.
     *
     * A scale cannot be deleted while assessments still use it,
     * because the database restricts those deletions.
     */
    public function destroy(GradingScale $gradingScale): JsonResponse
    {
        // Check whether the scale is referenced by any assessment.
        if ($gradingScale->assessments()->exists()) {
            return response()->json([
                'message' => 'This grading scale cannot be deleted because it has associated records.',
            ], 409);
        }

        // Delete the grading scale if no assessments depend on it.
        $gradingScale->delete();

        return response()->json([
            'message' => 'Grading scale deleted successfully.',
        ], 200);
    }
}
