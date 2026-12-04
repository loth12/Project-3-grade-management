<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcademicPeriodRequest;
use App\Http\Requests\UpdateAcademicPeriodRequest;
use App\Models\AcademicPeriod;
use Illuminate\Http\JsonResponse;

class AcademicPeriodController extends Controller
{
    /**
     * Display a paginated list of academic periods.
     */
    public function index(): JsonResponse
    {
        // Retrieve the latest academic periods, 15 per page.
        $academicPeriods = AcademicPeriod::latest()->paginate(15);

        return response()->json([
            'academic_periods' => $academicPeriods,
        ], 200);
    }

    /**
     * Store a newly created academic period.
     */
    public function store(StoreAcademicPeriodRequest $request): JsonResponse
    {
        // Retrieve only the data that passed validation.
        $validatedPeriod = $request->validated();

        // Create the academic period using the validated data.
        $academicPeriod = AcademicPeriod::create($validatedPeriod);

        return response()->json([
            'message' => 'Academic period created successfully.',
            'academic_period' => $academicPeriod,
        ], 201);
    }

    /**
     * Display the specified academic period.
     */
    public function show(AcademicPeriod $academicPeriod): JsonResponse
    {
        // Laravel automatically retrieves the academic period using route model binding.
        return response()->json([
            'academic_period' => $academicPeriod,
        ], 200);
    }

    /**
     * Update the specified academic period.
     */
    public function update(
        UpdateAcademicPeriodRequest $request,
        AcademicPeriod $academicPeriod
    ): JsonResponse {
        // Retrieve only the data that passed validation.
        $validatedPeriod = $request->validated();

        // Apply the validated changes to the academic period.
        $academicPeriod->update($validatedPeriod);

        return response()->json([
            'message' => 'Academic period updated successfully.',
            'academic_period' => $academicPeriod->fresh(),
        ], 200);
    }

    /**
     * Delete the specified academic period.
     */
    public function destroy(AcademicPeriod $academicPeriod): JsonResponse
    {
        // Prevent deletion if assessments, deliberations, or report cards
        // are associated with this academic period.
        if (
            $academicPeriod->assessments()->exists() ||
            $academicPeriod->deliberations()->exists() ||
            $academicPeriod->reportCards()->exists()
        ) {
            return response()->json([
                'message' => 'Academic period cannot be deleted because it has associated records.',
            ], 409);
        }

        // Delete the academic period if no dependent records exist.
        $academicPeriod->delete();

        return response()->json([
            'message' => 'Academic period deleted successfully.',
        ], 200);
    }
}
