<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Support\GuardianPortalAccess;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    use GuardianPortalAccess;

    private const WITH = [
        'enrollments.schoolClass.educationLevel', 'enrollments.schoolClass.educationProgram',
        'enrollments.schoolClass.specialization', 'enrollments.academicYear',
    ];

    public function index(Request $request)
    {
        $guardian = $this->authorizeGuardian($request);
        $students = $guardian->students()->with(self::WITH)->paginate(15);

        return response()->json($students);
    }

    public function show(Request $request, Student $student)
    {
        $guardian = $this->authorizeGuardian($request);
        $this->authorizeLinkedStudent($guardian, $student);
        $student = $guardian->students()
            ->whereKey($student->id)
            ->with(self::WITH)
            ->firstOrFail();

        return response()->json(['data' => $student]);
    }
}
