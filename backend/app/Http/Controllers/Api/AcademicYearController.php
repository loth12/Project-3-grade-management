<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Http\Requests\StoreAcademicYearRequest;
use App\Http\Requests\UpdateAcademicYearRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcademicYearController extends Controller
{
    /**
     * Ensure that only administrators can manage academic years.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage academic years.'
        );
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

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
        $this->authorizeAdmin($request);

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
    public function show(Request $request, AcademicYear $academicYear): JsonResponse
    {
        $this->authorizeAdmin($request);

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
        $this->authorizeAdmin($request);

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
    public function destroy(Request $request, AcademicYear $academicYear): JsonResponse
    {
        $this->authorizeAdmin($request);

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
