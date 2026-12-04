<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Http\Requests\StoreAcademicYearRequest;
use App\Http\Requests\UpdateAcademicYearRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AcademicYearController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $academic_years = AcademicYear::latest()->paginate(15);

        return response()->json([
            'academic_years' => $academic_years,
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAcademicYearRequest $request): JsonResponse
    {
        $validated_year = $request->validated();

        $shouldBeActive = $validated_year['is_active'] ?? true;
        $validated_year['is_active'] = $shouldBeActive;

        $academic_year = DB::transaction(function () use ($validated_year, $shouldBeActive) {

            if ($shouldBeActive) {
                AcademicYear::where('is_active', true)
                    ->update(['is_active' => false]);
            }

            return AcademicYear::create($validated_year);
        });

        return response()->json([
            'message' => 'Academic year created successfully.',
            'academic_year' => $academic_year,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(AcademicYear $academicYear): JsonResponse
    {
        return response()->json([
            'academic_year' => $academicYear,
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        UpdateAcademicYearRequest $request,
        AcademicYear $academicYear
    ): JsonResponse {
        $validated_year = $request->validated();

        $shouldBeActive = $validated_year['is_active'] ?? $academicYear->is_active;
        $validated_year['is_active'] = $shouldBeActive;

        $updated_year = DB::transaction(function () use (
            $validated_year,
            $shouldBeActive,
            $academicYear
        ) {
            if ($shouldBeActive) {
                AcademicYear::where('is_active', true)
                    ->where('id', '!=', $academicYear->id)
                    ->update(['is_active' => false]);
            }

            $academicYear->update($validated_year);

            return $academicYear->fresh();
        });

        return response()->json([
            'message' => 'Academic year updated successfully.',
            'academic_year' => $updated_year,
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AcademicYear $academicYear): JsonResponse
    {
        if ($academicYear->is_active) {
            return response()->json([
                'message' => 'Cannot delete an active academic year.',
            ], 409);
        }

        if (
            $academicYear->academicPeriods()->exists() ||
            $academicYear->classes()->exists() ||
            $academicYear->enrollments()->exists()
        ) {
            return response()->json([
                'message' => 'Academic year cannot be deleted because it has associated records.',
            ], 409);
        }

        $academicYear->delete();

        return response()->json([
            'message' => 'Academic year deleted successfully.',
        ], 200);
    }
}

