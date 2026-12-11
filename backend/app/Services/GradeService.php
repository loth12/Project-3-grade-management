<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\GradeHistory;
use Illuminate\Support\Facades\DB;

class GradeService
{
    /**
     * Create a new grade.
     */
    public function createGrade(array $data): Grade
    {
        return DB::transaction(function () use ($data) {
            return Grade::create($data);
        });
    }

    /**
     * Update a grade and record changes to its score or status.
     */
    public function updateGrade(
        Grade $grade,
        array $data,
        int $changedBy
    ): Grade {
        return DB::transaction(function () use ($grade, $data, $changedBy) {

            $reason = $data['reason'] ?? null;

            unset($data['reason']);
            $data = array_intersect_key($data, array_flip([
                'score',
                'status',
                'comments',
            ]));

            $oldScore = $grade->score === null
                ? null
                : (float) $grade->score;

            $oldStatus = $grade->status;

            $newStatus = $data['status'] ?? $oldStatus;

            $newScore = $newStatus === 'GRADED'
                ? ($data['score'] ?? $oldScore)
                : null;

            $newScore = $newScore === null
                ? null
                : (float) $newScore;

            $grade->fill($data);

            // Keep score and status consistent with database constraints.
            $grade->status = $newStatus;
            $grade->score = $newScore;

            $grade->save();

            $gradeValuesChanged =
                $oldScore !== $newScore ||
                $oldStatus !== $newStatus;

            if ($gradeValuesChanged) {
                GradeHistory::create([
                    'grade_id' => $grade->id,
                    'changed_by' => $changedBy,
                    'old_score' => $oldScore,
                    'new_score' => $newScore,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'reason' => $reason,
                ]);
            }

            return $grade;
        });
    }

    /**
     * Delete a grade if it has no history records.
     *
     * Returns false when history records prevent deletion.
     */
    public function deleteGrade(Grade $grade): bool
    {
        return DB::transaction(function () use ($grade) {

            if (
                GradeHistory::where('grade_id', $grade->id)->exists()
            ) {
                return false;
            }

            return (bool) $grade->delete();
        });
    }
}
