<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\ReportCard;
use App\Support\TeacherPortalAccess;
use Illuminate\Http\Request;

class ReportCardController extends Controller
{
    use TeacherPortalAccess;

    private function queryForTeacher(array $classSubjectIds)
    {
        return ReportCard::query()
            ->whereHas('enrollment', fn ($q) => $q->whereIn('class_id', ClassSubject::whereIn('id', $classSubjectIds)->select('class_id')))
            ->with([
                'enrollment.student',
                'enrollment.schoolClass.educationLevel',
                'enrollment.schoolClass.educationProgram',
                'enrollment.schoolClass.specialization',
                'enrollment.schoolClass.academicYear',
                'enrollment.academicYear',
                'academicPeriod.academicYear',
                'reportCardItems.subject',
            ]);
    }

    private function filterItems(ReportCard $reportCard, array $classSubjectIds): ReportCard
    {
        $subjectIds = ClassSubject::whereIn('id', $classSubjectIds)
            ->where('class_id', $reportCard->enrollment->class_id)
            ->pluck('subject_id')->map(fn ($id) => (int) $id)->all();
        $reportCard->setRelation('reportCardItems', $reportCard->reportCardItems
            ->whereIn('subject_id', $subjectIds)->values());

        return $reportCard;
    }

    public function index(Request $request)
    {
        $teacher = $this->authorizeTeacher($request);
        $cards = $this->queryForTeacher($this->assignedClassSubjectIds($teacher))->latest()->paginate(15);
        $cards->through(fn (ReportCard $card) => $this->filterItems($card, $this->assignedClassSubjectIds($teacher)));

        return response()->json($cards);
    }

    public function show(Request $request, ReportCard $report_card)
    {
        $teacher = $this->authorizeTeacher($request);
        $classSubjectIds = $this->assignedClassSubjectIds($teacher);
        $assignedClass = ClassSubject::whereIn('id', $classSubjectIds)
            ->where('class_id', $report_card->enrollment()->value('class_id'))
            ->exists();
        abort_unless($assignedClass, 403, 'You are not assigned to this class.');

        $reportCard = $this->filterItems(
            $this->queryForTeacher($classSubjectIds)->findOrFail($report_card->id),
            $classSubjectIds
        );

        return response()->json(['data' => $reportCard]);
    }
}
