<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGradingScaleRequest;
use App\Http\Requests\UpdateGradingScaleRequest;
use App\Models\GradingScale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GradingScaleController extends Controller
{
    /**
     * Ensure that only administrators can manage grading scales.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage grading scales.'
        );
    }

    /**
     * Display all grading scales.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $gradingScales = GradingScale::query()
            ->orderBy('name')
            ->paginate(15);

        return response()->json($gradingScales);
    }

    /**
     * Store a newly created grading scale.
     */
    public function store(StoreGradingScaleRequest $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $gradingScale = GradingScale::create($request->validated());

        return response()->json([
            'message' => 'Grading scale created successfully.',
            'grading_scale' => $gradingScale,
        ], 201);
    }

    /**
     * Display the specified grading scale.
     */
    public function show(
        Request $request,
        GradingScale $grading_scale
    ): JsonResponse {
        $this->authorizeAdmin($request);

        return response()->json([
            'grading_scale' => $grading_scale,
        ], 200);
    }

    /**
     * Update the specified grading scale.
     */
    public function update(
        UpdateGradingScaleRequest $request,
        GradingScale $grading_scale
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $grading_scale->update($request->validated());

        return response()->json([
            'message' => 'Grading scale updated successfully.',
            'grading_scale' => $grading_scale->refresh(),
        ], 200);
    }

    /**
     * Remove the specified grading scale.
     */
    public function destroy(
        Request $request,
        GradingScale $grading_scale
    ): JsonResponse {
        $this->authorizeAdmin($request);

        if ($grading_scale->assessments()->exists()) {
            return response()->json([
                'message' => 'This grading scale cannot be deleted because it is associated with existing assessments.',
            ], 409);
        }

        $grading_scale->delete();

        return response()->json([
            'message' => 'Grading scale deleted successfully.',
        ], 200);
    }
}
