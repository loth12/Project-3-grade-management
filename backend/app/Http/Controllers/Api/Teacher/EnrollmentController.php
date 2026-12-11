<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Support\TeacherPortalAccess;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    use TeacherPortalAccess;

    private const WITH = [
        'student',
        'schoolClass.educationLevel',
        'schoolClass.educationProgram',
        'schoolClass.specialization',
        'schoolClass.academicYear',
        'academicYear',
    ];

    public function index(Request $request)
    {
        $teacher = $this->authorizeTeacher($request);
        $filters = $request->validate([
            'class_id' => ['sometimes', 'integer', 'exists:classes,id'],
            'academic_year_id' => ['sometimes', 'integer', 'exists:academic_years,id'],
            'status' => ['sometimes', 'in:ACTIVE,TRANSFERRED,COMPLETED,WITHDRAWN'],
        ]);
        $classIds = ClassSubject::whereIn('id', $this->assignedClassSubjectIds($teacher))
            ->pluck('class_id')->unique()->all();

        if (isset($filters['class_id']) && !in_array((int) $filters['class_id'], $classIds, true)) {
            abort(403, 'You are not assigned to this class.');
        }

        $query = Enrollment::query()->whereIn('class_id', $classIds)
            ->with(self::WITH);
        foreach (['class_id', 'academic_year_id', 'status'] as $field) {
            if (isset($filters[$field])) $query->where($field, $filters[$field]);
        }

        return response()->json($query->paginate(15));
    }

    public function show(Request $request, Enrollment $enrollment)
    {
        $teacher = $this->authorizeTeacher($request);
        $classIds = ClassSubject::whereIn('id', $this->assignedClassSubjectIds($teacher))
            ->pluck('class_id')->unique();
        abort_unless($classIds->contains($enrollment->class_id), 403, 'You are not assigned to this class.');
        $enrollment->load(self::WITH);

        return response()->json(['data' => $enrollment]);
    }
}
