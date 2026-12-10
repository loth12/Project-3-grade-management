<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportCardRequest;
use App\Models\ReportCard;
use App\Services\ReportCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportCardController extends Controller
{
    public function __construct(
        protected ReportCardService $reportCardService
    ) {
    }

    /**
     * Display all report cards.
     */
    public function index(Request $request): JsonResponse
    {
        if ($request->user()?->role !== 'ADMIN') {
            return response()->json([
                'message' => 'Only administrators can view report cards.',
            ], 403);
        }

        $reportCards = ReportCard::query()
            ->with([
                'enrollment.student',
                'enrollment.schoolClass',
                'academicPeriod',
                'publisher',
                'reportCardItems.subject',
            ])
            ->latest()
            ->paginate(15);

        return response()->json($reportCards);
    }

    /**
     * Generate a report card for one student.
     */
    public function store(StoreReportCardRequest $request): JsonResponse
    {
        $reportCard = $this->reportCardService->generate(
            (int) $request->validated('enrollment_id'),
            (int) $request->validated('academic_period_id')
        );

        return response()->json([
            'message' => 'Report card generated successfully.',
            'data' => $reportCard,
        ], 201);
    }

    /**
     * Display one report card.
     */
    public function show(
        Request $request,
        ReportCard $reportCard
    ): JsonResponse {
        if ($request->user()?->role !== 'ADMIN') {
            return response()->json([
                'message' => 'Only administrators can view report cards.',
            ], 403);
        }

        $reportCard->load([
            'enrollment.student',
            'enrollment.schoolClass',
            'academicPeriod',
            'publisher',
            'reportCardItems.subject',
        ]);

        return response()->json([
            'data' => $reportCard,
        ]);
    }

    /**
     * Ordinary updates are disabled.
     */
    public function update(): JsonResponse
    {
        return response()->json([
            'message' => 'Report cards cannot be modified through this endpoint.',
        ], 405);
    }

    /**
     * Publish a generated report card.
     */
    public function publish(
        Request $request,
        ReportCard $reportCard
    ): JsonResponse {
        if ($request->user()?->role !== 'ADMIN') {
            return response()->json([
                'message' => 'Only administrators can publish report cards.',
            ], 403);
        }

        $reportCard = $this->reportCardService->publish(
            $reportCard,
            (int) $request->user()->id
        );

        return response()->json([
            'message' => 'Report card published successfully.',
            'data' => $reportCard,
        ]);
    }

    /**
     * Delete a draft report card.
     */
    public function destroy(
        Request $request,
        ReportCard $reportCard
    ): JsonResponse {
        if ($request->user()?->role !== 'ADMIN') {
            return response()->json([
                'message' => 'Only administrators can delete report cards.',
            ], 403);
        }

        if ($reportCard->status !== 'DRAFT') {
            return response()->json([
                'message' => 'Published report cards cannot be deleted.',
            ], 422);
        }

        DB::transaction(function () use ($reportCard) {
            $reportCard->reportCardItems()->delete();
            $reportCard->delete();
        });

        return response()->json([
            'message' => 'Draft report card deleted successfully.',
        ]);
    }
}
