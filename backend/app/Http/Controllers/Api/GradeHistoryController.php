<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GradeHistory;
use Illuminate\Http\Request;

class GradeHistoryController extends Controller
{
    /**
     * Ensure that only administrators can access grade history.
     */
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $request->user()?->role === 'ADMIN',
            403,
            'Only administrators can access grade history.'
        );
    }

    /**
     * Display a paginated list of grade history records.
     */
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        $histories = GradeHistory::with([
            'grade.enrollment',
            'grade.assessment',
            'grade.schoolClass',
            'changedBy',
        ])
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json($histories);
    }

    /**
     * Display a specific grade history record.
     */
    public function show(Request $request, GradeHistory $grade_history)
    {
        $this->authorizeAdmin($request);

        $grade_history->load([
            'grade.enrollment',
            'grade.assessment',
            'grade.schoolClass',
            'changedBy',
        ]);

        return response()->json([
            'data' => $grade_history,
        ]);
    }
}
