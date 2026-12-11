<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Http\Controllers\Controller;
use App\Models\ReportCard;
use App\Models\Student;
use App\Support\GuardianPortalAccess;
use Illuminate\Http\Request;

class ReportCardController extends Controller
{
    use GuardianPortalAccess;

    private const WITH = [
        'enrollment.student', 'enrollment.schoolClass', 'academicPeriod',
        'publisher:id,name', 'reportCardItems.subject',
    ];

    public function index(Request $request, Student $student)
    {
        $guardian = $this->authorizeGuardian($request);
        $this->authorizeLinkedStudent($guardian, $student);
        $cards = ReportCard::query()
            ->where('status', 'PUBLISHED')
            ->whereHas('enrollment', fn ($q) => $q->where('student_id', $student->id))
            ->with(self::WITH)
            ->latest()
            ->paginate(15);

        return response()->json($cards);
    }

    public function show(Request $request, Student $student, ReportCard $report_card)
    {
        $guardian = $this->authorizeGuardian($request);
        $this->authorizeLinkedStudent($guardian, $student);
        $belongsToLinkedStudent = $report_card->status === 'PUBLISHED'
            && (int) $report_card->enrollment()->value('student_id') === (int) $student->id;
        abort_unless($belongsToLinkedStudent, 403, 'You are not authorized to view this report card.');
        $report_card->load(self::WITH);

        return response()->json(['data' => $report_card]);
    }
}
