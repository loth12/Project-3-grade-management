<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    /**
     * Ensure that only administrators can manage student records.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage student records.'
        );
    }

    /**
     * Display a paginated list of students.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

       $students = Student::with('user')
            ->latest()
            ->paginate(15);

        return response()->json([
            'students' => $students,
        ]);
    }

    /**
     * Store a newly created student.
     */
    public function store(StoreStudentRequest $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $student = Student::create($request->validated());

        return response()->json([
            'message' => 'Student created successfully.',
            'student' => $student,
        ], 201);
    }

    /**
     * Display a specific student.
     */
    public function show(
        Request $request,
        Student $student
    ): JsonResponse {
        $this->authorizeAdmin($request);

        return response()->json([
            'student' => $student->load('user'),
        ]);
    }

    /**
     * Update an existing student's information.
     */
    public function update(
        UpdateStudentRequest $request,
        Student $student
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $student->update($request->validated());

        return response()->json([
            'message' => 'Student information updated successfully.',
            'student' => $student->fresh()->load('user'),
        ]);
    }

    /**
     * Delete an existing student.
     */
    public function destroy(
        Request $request,
        Student $student
    ): JsonResponse {
        $this->authorizeAdmin($request);

        // A student with enrollments cannot be deleted.
        if ($student->enrollments()->exists()) {
            return response()->json([
                'message' => 'Student cannot be deleted because they have existing enrollments.',
            ], 409);
        }

        // A student with guardian relationships cannot be deleted.
        $hasGuardians = DB::table('student_guardians')
            ->where('student_id', $student->id)
            ->exists();

        if ($hasGuardians) {
            return response()->json([
                'message' => 'Student cannot be deleted because they have associated guardians.',
            ], 409);
        }

        if ($student->user_id !== null) {
            return response()->json([
                'message' => 'Student cannot be deleted while linked to a user account. Unlink the account first.',
            ], 409);
        }

        $student->delete();

        return response()->json([
            'message' => 'Student deleted successfully.',
        ]);
    }
}
