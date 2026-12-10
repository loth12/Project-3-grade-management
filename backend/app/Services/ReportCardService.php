<?php

namespace App\Services;

use App\Models\ReportCard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportCardService
{
    /**
     * Generate a draft report card for one student.
     */
    public function generate(
        int $enrollmentId,
        int $academicPeriodId
    ): ReportCard {
        return DB::transaction(function () use (
            $enrollmentId,
            $academicPeriodId
        ) {

            $enrollment = DB::table('enrollments')
                ->where('id', $enrollmentId)
                ->lockForUpdate()
                ->first();

            if (!$enrollment) {
                $this->fail('The selected enrollment does not exist.');
            }

            $academicPeriod = DB::table('academic_periods')
                ->where('id', $academicPeriodId)
                ->first();

            if (!$academicPeriod) {
                $this->fail('The selected academic period does not exist.');
            }

            if (
                (int) $enrollment->academic_year_id !==
                (int) $academicPeriod->academic_year_id
            ) {
                $this->fail(
                    'The enrollment and academic period must belong to the same academic year.'
                );
            }

            $existingReportCard = ReportCard::query()
                ->where('enrollment_id', $enrollmentId)
                ->where('academic_period_id', $academicPeriodId)
                ->first();

            if ($existingReportCard) {
                $this->fail('A report card already exists for this student and academic period.');
            }

            $deliberation = DB::table('deliberations')
                ->where('class_id', $enrollment->class_id)
                ->where('academic_period_id', $academicPeriodId)
                ->first();

            if (!$deliberation || $deliberation->status !== 'COMPLETED') {
                $this->fail(
                    'A completed deliberation is required before generating the report card.'
                );
            }

            $officialResult = DB::table('deliberation_results')
                ->where('deliberation_id', $deliberation->id)
                ->where('enrollment_id', $enrollmentId)
                ->where('status', 'APPROVED')
                ->whereNull('submitted_by')
                ->first();

            if (!$officialResult) {
                $this->fail(
                    'The student must have an approved official deliberation result.'
                );
            }

            // Retrieve the accepted subject proposals.
            $proposals = DB::table('deliberation_results')
                ->join(
                    'class_subjects',
                    'deliberation_results.class_subject_id',
                    '=',
                    'class_subjects.id'
                )
                ->join(
                    'subjects',
                    'class_subjects.subject_id',
                    '=',
                    'subjects.id'
                )
                ->where('deliberation_results.deliberation_id', $deliberation->id)
                ->where('deliberation_results.enrollment_id', $enrollmentId)
                ->where('deliberation_results.status', 'ACCEPTED')
                ->whereNotNull('deliberation_results.submitted_by')
                ->where('class_subjects.class_id', $enrollment->class_id)
                ->select([
                    'class_subjects.subject_id',
                    'class_subjects.coefficient',
                    'subjects.name as subject_name',
                    'deliberation_results.average',
                ])
                ->orderBy('subjects.name')
                ->get();

            if ($proposals->isEmpty()) {
                $this->fail('No accepted subject proposals are available for this student.');
            }

            // Every class subject with assessments in the period is required.
            $requiredSubjects = DB::table('class_subjects')
                ->where('class_subjects.class_id', $enrollment->class_id)
                ->whereExists(function ($query) use ($academicPeriodId, $enrollment) {
                    $query->select(DB::raw(1))
                        ->from('assessments')
                        ->whereColumn(
                            'assessments.class_subject_id',
                            'class_subjects.id'
                        )
                        ->where('assessments.class_id', $enrollment->class_id)
                        ->where('assessments.academic_period_id', $academicPeriodId);
                })
                ->pluck('subject_id')
                ->unique();

            if ($requiredSubjects->isEmpty()) {
                $this->fail('No assessed subjects were found for this class and period.');
            }

            $proposalsBySubject = $proposals->keyBy('subject_id');

            if ($proposalsBySubject->count() !== $requiredSubjects->count()) {
                $this->fail(
                    'The student does not have exactly one accepted proposal for every assessed subject.'
                );
            }

            foreach ($requiredSubjects as $subjectId) {
                if (!$proposalsBySubject->has($subjectId)) {
                    $this->fail(
                        'An assessed subject is missing an accepted proposal.'
                    );
                }
            }

            $overallAverage = $this->calculateOverallAverage($proposals);

            // Calculate the student's position using official results.
            $classRank = $this->calculateClassRank(
                (int) $deliberation->id,
                (int) $enrollment->class_id,
                $overallAverage
            );

            // Create the report card.
            $reportCard = ReportCard::create([
                'enrollment_id' => $enrollmentId,
                'academic_period_id' => $academicPeriodId,
                'published_by' => null,
                'status' => 'DRAFT',
                'published_at' => null,
                'overall_average' => $overallAverage,
                'class_rank' => $classRank,
            ]);

            // Generate one item for each accepted subject proposal.
            foreach ($proposals as $proposal) {
                DB::table('report_card_items')->insert([
                    'report_card_id' => $reportCard->id,
                    'subject_id' => $proposal->subject_id,
                    'subject_name' => $proposal->subject_name,
                    'coefficient' => $proposal->coefficient,
                    'average' => $proposal->average,
                    'teacher_comment' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $reportCard->load('reportCardItems');
        });
    }

    /**
     * Calculate the weighted overall average.
     */
    private function calculateOverallAverage($proposals): float
    {
        $weightedTotal = 0;
        $totalCoefficient = 0;

        foreach ($proposals as $proposal) {
            if (
                $proposal->coefficient <= 0 ||
                $proposal->average < 0 ||
                $proposal->average > 20
            ) {
                $this->fail('A subject has an invalid coefficient or average.');
            }

            $coefficient = (int) $proposal->coefficient;

            $weightedTotal +=
                (float) $proposal->average * $coefficient;

            $totalCoefficient += $coefficient;
        }

        if ($totalCoefficient <= 0) {
            $this->fail('The overall average cannot be calculated.');
        }

        return round($weightedTotal / $totalCoefficient, 2);
    }

    /**
     * Calculate the student's rank in the class.
     *
     * Students with equal averages receive the same rank.
     */
    private function calculateClassRank(
        int $deliberationId,
        int $classId,
        float $studentAverage
    ): int {
        $higherRankedStudents = DB::table('deliberation_results')
            ->join(
                'enrollments',
                'deliberation_results.enrollment_id',
                '=',
                'enrollments.id'
            )
            ->where('deliberation_results.deliberation_id', $deliberationId)
            ->where('deliberation_results.status', 'APPROVED')
            ->whereNull('deliberation_results.submitted_by')
            ->where('enrollments.class_id', $classId)
            ->where('deliberation_results.average', '>', $studentAverage)
            ->distinct('deliberation_results.enrollment_id')
            ->count('deliberation_results.enrollment_id');

        return $higherRankedStudents + 1;
    }

    /**
     * Publish a generated report card.
     */
    public function publish(
        ReportCard $reportCard,
        int $adminId
    ): ReportCard {
        return DB::transaction(function () use ($reportCard, $adminId) {

            $admin = DB::table('users')
                ->where('id', $adminId)
                ->first();

            if (!$admin || $admin->role !== 'ADMIN') {
                $this->fail('Only administrators can publish report cards.');
            }

            $reportCard = ReportCard::query()
                ->whereKey($reportCard->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($reportCard->status !== 'DRAFT') {
                $this->fail('Only draft report cards can be published.');
            }

            if (
                $reportCard->overall_average === null ||
                $reportCard->class_rank === null
            ) {
                $this->fail('The report card must have a calculated average and rank before publication.');
            }

            if (!$reportCard->reportCardItems()->exists()) {
                $this->fail('A report card must contain at least one subject item.');
            }

            $reportCard->update([
                'status' => 'PUBLISHED',
                'published_by' => $adminId,
                'published_at' => now(),
            ]);

            return $reportCard->refresh()->load('reportCardItems');
        });
    }

    /**
     * Throw a validation exception.
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'report_card' => [$message],
        ]);
    }
}
