<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSchoolClassRequest;
use App\Http\Requests\UpdateSchoolClassRequest;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolClassController extends Controller
{
    /**
     * Ensure that only administrators can manage school classes.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage school classes.'
        );
    }

    /**
     * Display a paginated list of school classes.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $schoolClasses = SchoolClass::with([
            'educationLevel',
            'educationProgram',
            'specialization',
            'academicYear',
        ])->latest()->paginate(15);

        return response()->json([
            'school_classes' => $schoolClasses,
        ], 200);
    }

    /**
     * Store a newly created school class.
     */
    public function store(StoreSchoolClassRequest $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $validatedClass = $request->validated();

        $schoolClass = SchoolClass::create($validatedClass);

       $schoolClass->refresh()->load([
            'educationLevel',
            'educationProgram',
            'specialization',
            'academicYear',
        ]);

        return response()->json([
            'message' => 'School class created successfully.',
            'school_class' => $schoolClass,
        ], 201);
    }

    /**
     * Display the specified school class.
     */
    public function show(
        Request $request,
        SchoolClass $schoolClass
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $schoolClass->load([
            'educationLevel',
            'educationProgram',
            'specialization',
            'academicYear',
        ]);

        return response()->json([
            'school_class' => $schoolClass,
        ], 200);
    }

    /**
     * Update the specified school class.
     */
    public function update(
        UpdateSchoolClassRequest $request,
        SchoolClass $schoolClass
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $validatedClass = $request->validated();

        $schoolClass->update($validatedClass);

        $schoolClass->refresh()->load([
            'educationLevel',
            'educationProgram',
            'specialization',
            'academicYear',
        ]);

        return response()->json([
            'message' => 'School class updated successfully.',
            'school_class' => $schoolClass,
        ], 200);
    }

    /**
     * Delete the specified school class.
     */
    public function destroy(
        Request $request,
        SchoolClass $schoolClass
    ): JsonResponse {
        $this->authorizeAdmin($request);

        // Prevent deletion if dependent records exist.
        if (
            $schoolClass->enrollments()->exists() ||
            $schoolClass->classSubjects()->exists() ||
            $schoolClass->assessments()->exists() ||
            $schoolClass->deliberations()->exists()
        ) {
            return response()->json([
                'message' => 'This class cannot be deleted because it has associated records.',
            ], 409);
        }

        $schoolClass->delete();

        return response()->json([
            'message' => 'School class deleted successfully.',
        ], 200);
    }
}
