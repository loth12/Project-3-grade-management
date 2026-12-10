<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAcademicPeriodRequest;
use App\Http\Requests\UpdateAcademicPeriodRequest;
use App\Models\AcademicPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicPeriodController extends Controller
{
    /**
     * Ensure that only administrators can manage academic periods.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage academic periods.'
        );
    }

    /**
     * Display a paginated list of academic periods.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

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
        $this->authorizeAdmin($request);

        $validatedPeriod = $request->validated();

        $academicPeriod = AcademicPeriod::create($validatedPeriod);

        return response()->json([
            'message' => 'Academic period created successfully.',
            'academic_period' => $academicPeriod,
        ], 201);
    }

    /**
     * Display the specified academic period.
     */
    public function show(
        Request $request,
        AcademicPeriod $academicPeriod
    ): JsonResponse {
        $this->authorizeAdmin($request);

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
        $this->authorizeAdmin($request);

        $validatedPeriod = $request->validated();

        $academicPeriod->update($validatedPeriod);

        return response()->json([
            'message' => 'Academic period updated successfully.',
            'academic_period' => $academicPeriod->fresh(),
        ], 200);
    }

    /**
     * Delete the specified academic period.
     */
    public function destroy(
        Request $request,
        AcademicPeriod $academicPeriod
    ): JsonResponse {
        $this->authorizeAdmin($request);

        // Prevent deletion if dependent records exist.
        if (
            $academicPeriod->assessments()->exists() ||
            $academicPeriod->deliberations()->exists() ||
            $academicPeriod->reportCards()->exists()
        ) {
            return response()->json([
                'message' => 'Academic period cannot be deleted because it has associated records.',
            ], 409);
        }

        $academicPeriod->delete();

        return response()->json([
            'message' => 'Academic period deleted successfully.',
        ], 200);
    }
}
