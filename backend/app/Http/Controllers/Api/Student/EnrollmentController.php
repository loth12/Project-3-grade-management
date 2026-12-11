<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Support\StudentPortalAccess;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    use StudentPortalAccess;

    private const WITH = [
        'schoolClass.educationLevel', 'schoolClass.educationProgram',
        'schoolClass.specialization', 'academicYear',
    ];

    public function index(Request $request)
    {
        $student = $this->authorizeStudent($request);
        $filters = $request->validate([
            'academic_year_id' => ['sometimes', 'integer', 'exists:academic_years,id'],
        ]);

        $query = $student->enrollments()->with(self::WITH);
        if (isset($filters['academic_year_id'])) {
            $query->where('academic_year_id', $filters['academic_year_id']);
        }

        return response()->json($query->latest()->paginate(15));
    }

    public function show(Request $request, int $enrollment)
    {
        $student = $this->authorizeStudent($request);
        $record = $student->enrollments()->with(self::WITH)->find($enrollment);
        abort_unless($record, 403, 'You are not authorized to view this enrollment.');

        return response()->json(['data' => $record]);
    }
}
