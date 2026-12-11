<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Models\Teacher;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    /**
     * Ensure that only administrators can manage teacher profiles.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can manage teacher profiles.'
        );
    }

    /**
     * Display a paginated list of teachers.
     */
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $teachers = Teacher::with([
            'assignments.classSubject.schoolClass',
            'assignments.classSubject.subject',
        ])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15);

        return response()->json($teachers);
    }

    /**
     * Store a newly created teacher profile.
     */
    public function store(StoreTeacherRequest $request)
    {
        $this->authorizeAdmin($request);

        $teacher = Teacher::create($request->validated());

        return response()->json([
            'message' => 'Teacher created successfully.',
            'data' => $teacher,
        ], 201);
    }

    /**
     * Display the specified teacher and their assignments.
     */
    public function show(Request $request, Teacher $teacher)
    {
        $this->authorizeAdmin($request);

        $teacher->load([
            'assignments.classSubject.schoolClass',
            'assignments.classSubject.subject',
        ]);

        return response()->json([
            'data' => $teacher,
        ]);
    }

    /**
     * Update the specified teacher profile.
     */
    public function update(UpdateTeacherRequest $request, Teacher $teacher)
    {
        $this->authorizeAdmin($request);

        $teacher->update($request->validated());

        $teacher->refresh()->load([
            'assignments.classSubject.schoolClass',
            'assignments.classSubject.subject',
        ]);

        return response()->json([
            'message' => 'Teacher updated successfully.',
            'data' => $teacher,
        ]);
    }

    /**
     * Remove the specified teacher profile.
     */
    public function destroy(Request $request, Teacher $teacher)
    {
        $this->authorizeAdmin($request);

        // Prevent deletion while the teacher has active assignments.
        if ($teacher->assignments()->exists()) {
            return response()->json([
                'message' => 'This teacher cannot be deleted because they still have class-subject assignments.',
            ], 409);
        }

        // The linked account must first be unlinked through UserService.
        if ($teacher->user_id !== null) {
            return response()->json([
                'message' => 'This teacher cannot be deleted while linked to a user account. Unlink the account first.',
            ], 409);
        }

        $teacher->delete();

        return response()->json([
            'message' => 'Teacher deleted successfully.',
        ]);
    }
}
