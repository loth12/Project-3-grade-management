<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\TeacherAssignment;
use App\Support\TeacherPortalAccess;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    use TeacherPortalAccess;

    public function index(Request $request)
    {
        $teacher = $this->authorizeTeacher($request);
        $filters = $request->validate([
            'academic_year_id' => ['sometimes', 'integer', 'exists:academic_years,id'],
            'class_id' => ['sometimes', 'integer', 'exists:classes,id'],
        ]);

        $query = TeacherAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->with(['classSubject.subject', 'classSubject.schoolClass.educationLevel',
                'classSubject.schoolClass.educationProgram', 'classSubject.schoolClass.specialization',
                'classSubject.schoolClass.academicYear']);

        if (isset($filters['class_id'])) {
            $query->whereHas('classSubject', fn ($q) => $q->where('class_id', $filters['class_id']));
        }
        if (isset($filters['academic_year_id'])) {
            $query->whereHas('classSubject.schoolClass', fn ($q) => $q->where('academic_year_id', $filters['academic_year_id']));
        }

        return response()->json($query->paginate(15));
    }
}
