<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;

class TeacherController extends Controller
{
    /**
     * Display a paginated list of teachers.
     *
     * Load the linked user account to avoid an additional query
     * when returning the teachers.
     */
    public function index(): JsonResponse
    {
        $teachers = Teacher::with('user')->latest()->paginate(15);

        return response()->json([
            'teachers' => $teachers,
        ], 200);
    }

    /**
     * Store a newly created teacher.
     *
     * The StoreTeacherRequest validates the submitted data
     * before the teacher is created.
     */
    public function store(StoreTeacherRequest $request): JsonResponse
    {
        // Retrieve only the validated request data.
        $validatedTeacher = $request->validated();

        // Create the teacher.
        $teacher = Teacher::create($validatedTeacher);

        // Load the related records before returning the response.
        $teacher->load('user');

        return response()->json([
            'message' => 'Teacher created successfully.',
            'teacher' => $teacher,
        ], 201);
    }

    /**
     * Display the specified teacher.
     *
     * Laravel automatically retrieves the teacher through route model binding.
     */
    public function show(Teacher $teacher): JsonResponse
    {
        // Load the linked account and the subjects taught by this teacher.
        $teacher->load(['user', 'teacherAssignments']);

        return response()->json([
            'teacher' => $teacher,
        ], 200);
    }

    /**
     * Update the specified teacher.
     *
     * The UpdateTeacherRequest validates the submitted data
     * before the existing teacher is updated.
     */
    public function update(
        UpdateTeacherRequest $request,
        Teacher $teacher
    ): JsonResponse {
        // Retrieve only the validated request data.
        $validatedTeacher = $request->validated();

        // Update the existing teacher.
        $teacher->update($validatedTeacher);

        // Refresh the model to retrieve its latest database values,
        // then load its related records for the response.
        $teacher->refresh()->load(['user', 'teacherAssignments']);

        return response()->json([
            'message' => 'Teacher updated successfully.',
            'teacher' => $teacher,
        ], 200);
    }

    /**
     * Delete the specified teacher.
     *
     * A teacher cannot be deleted while subject assignments still
     * reference them, because the database restricts those deletions.
     */
    public function destroy(Teacher $teacher): JsonResponse
    {
        // Check whether the teacher is referenced by any assignment.
        if ($teacher->teacherAssignments()->exists()) {
            return response()->json([
                'message' => 'This teacher cannot be deleted because it has associated records.',
            ], 409);
        }

        // Delete the teacher if no dependent records exist.
        $teacher->delete();

        return response()->json([
            'message' => 'Teacher deleted successfully.',
        ], 200);
    }
}
