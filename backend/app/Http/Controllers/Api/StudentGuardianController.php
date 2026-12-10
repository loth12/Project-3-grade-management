<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentGuardianRequest;
use App\Http\Requests\UpdateStudentGuardianRequest;
use App\Models\StudentGuardian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentGuardianController extends Controller
{
    /**
     * Ensure that only administrators can manage student-guardian associations.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage student-guardian associations.'
        );
    }

    /**
     * Display a listing of student-guardian associations.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $studentGuardians = StudentGuardian::with([
            'student',
            'guardian',
        ])
            ->latest()
            ->paginate(15);

        return response()->json($studentGuardians);
    }

    /**
     * Store a newly created student-guardian association.
     */
    public function store(StoreStudentGuardianRequest $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $studentGuardian = DB::transaction(function () use ($request) {
            $data = $request->validated();

            // Ensure that a student has only one primary contact.
            if ($data['is_primary_contact'] ?? false) {
                StudentGuardian::where('student_id', $data['student_id'])
                    ->where('is_primary_contact', true)
                    ->update(['is_primary_contact' => false]);
            }

            return StudentGuardian::create($data);
        });

        return response()->json([
            'message' => 'Student-guardian association created successfully.',
            'student_guardian' => $studentGuardian->load([
                'student',
                'guardian',
            ]),
        ], 201);
    }

    /**
     * Display the specified student-guardian association.
     */
    public function show(
        Request $request,
        StudentGuardian $studentGuardian
    ): JsonResponse {
        $this->authorizeAdmin($request);

        return response()->json([
            'student_guardian' => $studentGuardian->load([
                'student',
                'guardian',
            ]),
        ]);
    }

    /**
     * Update the specified student-guardian association.
     */
    public function update(
        UpdateStudentGuardianRequest $request,
        StudentGuardian $studentGuardian
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $updatedStudentGuardian = DB::transaction(function () use (
            $request,
            $studentGuardian
        ) {
            $data = $request->validated();

            $studentId = $data['student_id'] ?? $studentGuardian->student_id;

            $isPrimaryContact = $data['is_primary_contact']
                ?? $studentGuardian->is_primary_contact;

            // If this association becomes the primary contact,
            // unset the previous primary contact for that student.
            if ($isPrimaryContact) {
                StudentGuardian::where('student_id', $studentId)
                    ->where('id', '!=', $studentGuardian->id)
                    ->where('is_primary_contact', true)
                    ->update(['is_primary_contact' => false]);
            }

            $studentGuardian->update($data);

            return $studentGuardian->fresh([
                'student',
                'guardian',
            ]);
        });

        return response()->json([
            'message' => 'Student-guardian association updated successfully.',
            'student_guardian' => $updatedStudentGuardian,
        ]);
    }

    /**
     * Remove the specified student-guardian association.
     */
    public function destroy(
        Request $request,
        StudentGuardian $studentGuardian
    ): JsonResponse {
        $this->authorizeAdmin($request);

        $studentGuardian->delete();

        return response()->json([
            'message' => 'Student-guardian association deleted successfully.',
        ]);
    }
}
