<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSchoolClassRequest;
use App\Http\Requests\UpdateSchoolClassRequest;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;

class SchoolClassController extends Controller
{
    /**
     * Display a paginated list of school classes.
     *
     * Load the related education level, program, specialization,
     * and academic year to avoid additional queries when returning the classes.
     */
    public function index(): JsonResponse
    {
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
     *
     * The StoreSchoolClassRequest validates the submitted data
     * before the class is created.
     */
    public function store(StoreSchoolClassRequest $request): JsonResponse
    {
        // Retrieve only the validated request data.
        $validatedClass = $request->validated();

        // Create the school class.
        $schoolClass = SchoolClass::create($validatedClass);

        // Load the related records before returning the response.
        $schoolClass->load([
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
     *
     * Laravel automatically retrieves the class through route model binding.
     */
    public function show(SchoolClass $schoolClass): JsonResponse
    {
        // Load the related records for the requested class.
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
     *
     * The UpdateSchoolClassRequest validates the submitted data
     * before the existing class is updated.
     */
    public function update(
        UpdateSchoolClassRequest $request,
        SchoolClass $schoolClass
    ): JsonResponse {
        // Retrieve only the validated request data.
        $validatedClass = $request->validated();

        // Update the existing school class.
        $schoolClass->update($validatedClass);

        // Refresh the model to retrieve its latest database values,
        // then load its related records for the response.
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
     *
     * A class cannot be deleted if it has associated enrollments,
     * class subjects, assessments, or deliberations.
     */
    public function destroy(SchoolClass $schoolClass): JsonResponse
    {
        // Check whether the class is referenced by dependent records.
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

        // Delete the class if no dependent records exist.
        $schoolClass->delete();

        return response()->json([
            'message' => 'School class deleted successfully.',
        ], 200);
    }
}
