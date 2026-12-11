<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Support\GuardianPortalAccess;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    use GuardianPortalAccess;

    private const WITH = [
        'schoolClass.educationLevel', 'schoolClass.educationProgram',
        'schoolClass.specialization', 'academicYear',
    ];

    public function index(Request $request, Student $student)
    {
        $guardian = $this->authorizeGuardian($request);
        $this->authorizeLinkedStudent($guardian, $student);
        $enrollments = $student->enrollments()->with(self::WITH)->latest()->paginate(15);

        return response()->json($enrollments);
    }
}
