<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\Deliberation;
use App\Support\TeacherPortalAccess;
use Illuminate\Http\Request;

class DeliberationController extends Controller
{
    use TeacherPortalAccess;

    private const WITH = [
        'academicPeriod.academicYear',
        'schoolClass.educationLevel',
        'schoolClass.educationProgram',
        'schoolClass.specialization',
        'schoolClass.academicYear',
        'conductor',
    ];

    public function index(Request $request)
    {
        $teacher = $this->authorizeTeacher($request);
        $classIds = ClassSubject::whereIn('id', $this->assignedClassSubjectIds($teacher))->pluck('class_id')->unique();
        $query = Deliberation::query()->whereIn('class_id', $classIds)
            ->with(self::WITH);

        return response()->json($query->latest()->paginate(15));
    }

    public function show(Request $request, Deliberation $deliberation)
    {
        $teacher = $this->authorizeTeacher($request);
        $classIds = ClassSubject::whereIn('id', $this->assignedClassSubjectIds($teacher))->pluck('class_id');
        abort_unless($classIds->contains($deliberation->class_id), 403, 'You are not assigned to this class.');
        $deliberation->load(self::WITH);
        $deliberation->setRelation('deliberationResults', $deliberation->deliberationResults()
            ->where('submitted_by', $request->user()->id)
            ->with([
                'enrollment.student',
                'enrollment.schoolClass.educationLevel',
                'enrollment.academicYear',
                'classSubject.subject',
                'classSubject.schoolClass.educationLevel',
                'classSubject.schoolClass.academicYear',
                'submitter',
                'validator',
            ])
            ->get());

        return response()->json(['data' => $deliberation]);
    }
}
