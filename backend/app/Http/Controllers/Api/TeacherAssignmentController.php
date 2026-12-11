<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeacherAssignmentRequest;
use App\Http\Requests\UpdateTeacherAssignmentRequest;
use App\Models\TeacherAssignment;
use Illuminate\Http\Request;

class TeacherAssignmentController extends Controller
{
    /**
     * Ensure that only administrators can manage teacher assignments.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage teacher assignments.'
        );
    }

    /**
     * Display a listing of teacher assignments.
     */
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $assignments = TeacherAssignment::with([
            'teacher',
            'classSubject.schoolClass',
            'classSubject.subject',
        ])
            ->orderBy('teacher_id')
            ->orderBy('class_subject_id')
            ->paginate(15);

        return response()->json($assignments);
    }

    /**
     * Store a newly created teacher assignment.
     */
    public function store(StoreTeacherAssignmentRequest $request)
    {
        $this->authorizeAdmin($request);

        $assignment = TeacherAssignment::create(
            $request->validated()
        );

        $assignment->load([
            'teacher',
            'classSubject.schoolClass',
            'classSubject.subject',
        ]);

        return response()->json([
            'message' => 'Teacher assignment created successfully.',
            'data' => $assignment,
        ], 201);
    }

    /**
     * Display the specified teacher assignment.
     */
    public function show(
        Request $request,
        TeacherAssignment $teacher_assignment
    ) {
        $this->authorizeAdmin($request);

        $teacher_assignment->load([
            'teacher',
            'classSubject.schoolClass',
            'classSubject.subject',
        ]);

        return response()->json([
            'data' => $teacher_assignment,
        ]);
    }

    /**
     * Update the specified teacher assignment.
     */
    public function update(
        UpdateTeacherAssignmentRequest $request,
        TeacherAssignment $teacher_assignment
    ) {
        $this->authorizeAdmin($request);

        $teacher_assignment->update(
            $request->validated()
        );

        $teacher_assignment->refresh()->load([
            'teacher',
            'classSubject.schoolClass',
            'classSubject.subject',
        ]);

        return response()->json([
            'message' => 'Teacher assignment updated successfully.',
            'data' => $teacher_assignment,
        ]);
    }

    /**
     * Remove the specified teacher assignment.
     */
    public function destroy(
        Request $request,
        TeacherAssignment $teacher_assignment
    ) {
        $this->authorizeAdmin($request);

        $teacher_assignment->delete();

        return response()->json([
            'message' => 'Teacher assignment deleted successfully.',
        ]);
    }
}