<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateReportCardItemRequest;
use App\Models\ReportCardItem;
use Illuminate\Http\JsonResponse;

class ReportCardItemController extends Controller
{
    /**
     * Update the teacher comment on a report card item.
     */
    public function update(
        UpdateReportCardItemRequest $request,
        ReportCardItem $reportCardItem
    ): JsonResponse {
        $reportCardItem->update($request->validated());

        $reportCardItem->load('subject');

        return response()->json([
            'message' => 'Report card item comment updated successfully.',
            'data' => $reportCardItem,
        ]);
    }
}
