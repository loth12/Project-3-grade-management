<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Student;
use Illuminate\Http\JsonResponse;

class StudentController extends Controller
{
    /**
     * Display a paginated list of students.
     */
    public function index(): JsonResponse
    {
        $students = Student::latest()->paginate(15);

        return response()->json([
            'students' => $students,
        ], 200);
    }

    /**
     * Store a newly created student.
     */
    public function store(StoreStudentRequest $request): JsonResponse
    {
        // Create a student using validated data only.
        $student = Student::create($request->validated());

        return response()->json([
            'message' => 'Student created successfully.',
            'student' => $student,
        ], 201);
    }

    /**
     * Display a specific student.
     */
    public function show(Student $student): JsonResponse
    {
        return response()->json([
            'student' => $student,
        ], 200);
    }

    /**
     * Update an existing student's information.
     */
    public function update(UpdateStudentRequest $request, Student $student): JsonResponse
    {
        // Retrieve validated data and update the existing student.
        $validatedData = $request->validated();
        $student->update($validatedData);

        return response()->json([
            'message' => 'Student information updated successfully.',
            'student' => $student->fresh(),
        ], 200);
    }

    /**
     * Delete an existing student.
     */
    public function destroy(Student $student): JsonResponse
    {
        // Check whether the student has existing enrollments.
        if ($student->enrollments()->exists()) {
            return response()->json([
                'message' => 'Student cannot be deleted because they have existing enrollments.',
            ], 409);
        }

        // Delete the student record if no enrollments exist.
        $student->delete();

        return response()->json([
            'message' => 'Student deleted successfully.',
        ], 200);
    }
}