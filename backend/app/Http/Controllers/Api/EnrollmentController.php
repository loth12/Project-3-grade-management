<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnrollmentRequest;
use App\Http\Requests\UpdateEnrollmentRequest;
use App\Models\Enrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    /**
     * Ensure that only administrators can manage enrollments.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage enrollments.'
        );
    }

    /**
     * Display a listing of enrollments.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $enrollments = Enrollment::with([
            'student',
            'schoolClass',
            'academicYear',
        ])
            ->latest()
            ->paginate(15);

        return response()->json($enrollments);
    }

    /**
     * Store a newly created enrollment.
     */
    public function store(StoreEnrollmentRequest $request): JsonResponse
    {
        $this->authorizeAdmin($request);

       $enrollment = Enrollment::create($request->validated())->refresh();

        return response()->json([
            'message' => 'Enrollment created successfully.',
            'enrollment' => $enrollment->load([
                'student',
                'schoolClass',
                'academicYear',
            ]),
        ], 201);
    }

    /**
     * Display the specified enrollment.
     */
    public function show(
        Request $request,
        Enrollment $enrollment
    ): JsonResponse {
        $this->authorizeAdmin($request);

        return response()->json([
            'enrollment' => $enrollment->load([
                'student',
                'schoolClass',
                'academicYear',
            ]),
        ]);
    }

    /**
     * Update the specified enrollment.
     */
    public function update(
        UpdateEnrollmentRequest $request,
        Enrollment $enrollment
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $enrollment->update($request->validated());

        return response()->json([
            'message' => 'Enrollment updated successfully.',
            'enrollment' => $enrollment->fresh([
                'student',
                'schoolClass',
                'academicYear',
            ]),
        ]);
    }

    /**
     * Remove the specified enrollment.
     */
    public function destroy(
        Request $request,
        Enrollment $enrollment
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $hasGrades = $enrollment->grades()->exists();
        $hasDeliberationResults = $enrollment->deliberationResults()->exists();
        $hasReportCards = $enrollment->reportCards()->exists();

        if ($hasGrades || $hasDeliberationResults || $hasReportCards) {
            return response()->json([
                'message' => 'This enrollment cannot be deleted because it has associated academic records.',
            ], 409);
        }

        $enrollment->delete();

        return response()->json([
            'message' => 'Enrollment deleted successfully.',
        ]);
    }
}