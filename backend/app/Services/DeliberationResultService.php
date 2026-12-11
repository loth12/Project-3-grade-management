<?php

namespace App\Services;

use App\Models\DeliberationResult;
use App\Models\Deliberation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliberationResultService
{
    /**
     * Ensure a draft deliberation has no unresolved proposals and has an
     * official result for every enrollment in its class and academic year.
     * The caller must hold a lock on the deliberation row in a transaction.
     */
    public function assertCanComplete(Deliberation $deliberation): void
    {
        $hasPendingProposals = DeliberationResult::query()
            ->where('deliberation_id', $deliberation->id)
            ->where('status', DeliberationResult::STATUS_PENDING)
            ->exists();

        if ($hasPendingProposals) {
            $this->fail('All teacher proposals must be reviewed before completing the deliberation.');
        }

        $academicYearId = $deliberation->academicPeriod()
            ->value('academic_year_id');

        $requiredEnrollmentIds = DB::table('enrollments')
            ->where('class_id', $deliberation->class_id)
            ->where('academic_year_id', $academicYearId)
            ->pluck('id');

        $officialEnrollmentIds = DeliberationResult::query()
            ->where('deliberation_id', $deliberation->id)
            ->whereIn('enrollment_id', $requiredEnrollmentIds)
            ->where('status', DeliberationResult::STATUS_APPROVED)
            ->whereNull('submitted_by')
            ->whereNull('class_subject_id')
            ->whereNotNull('decision')
            ->whereNotNull('validated_by')
            ->whereNotNull('validated_at')
            ->pluck('enrollment_id');

        if ($requiredEnrollmentIds->diff($officialEnrollmentIds)->isNotEmpty()) {
            $this->fail('An approved official result is required for every enrollment before completing the deliberation.');
        }
    }

    /**
     * Submit a teacher's subject-average proposal.
     *
     * The average is calculated by the service, not supplied by the teacher.
     */
    public function submitProposal(array $data, int $userId): DeliberationResult
    {
        return DB::transaction(function () use ($data, $userId) {

            $user = DB::table('users')
                ->where('id', $userId)
                ->first();

            if (!$user || $user->role !== 'TEACHER') {
                $this->fail('Only teachers can submit proposals.');
            }

            $teacherId = DB::table('teachers')
                ->where('user_id', $userId)
                ->value('id');

            if (!$teacherId) {
                $this->fail('Your account is not linked to a teacher profile.');
            }

            $deliberation = DB::table('deliberations')
                ->where('id', $data['deliberation_id'])
                ->lockForUpdate()
                ->first();

            if (!$deliberation || $deliberation->status !== 'DRAFT') {
                $this->fail('Proposals can only be submitted for draft deliberations.');
            }

            $enrollment = DB::table('enrollments')
                ->where('id', $data['enrollment_id'])
                ->first();

            if (!$enrollment) {
                $this->fail('The selected enrollment does not exist.');
            }

            if ((int) $enrollment->class_id !== (int) $deliberation->class_id) {
                $this->fail('The enrollment does not belong to the deliberation class.');
            }

            $academicYearId = DB::table('academic_periods')
                ->where('id', $deliberation->academic_period_id)
                ->value('academic_year_id');

            if ((int) $academicYearId !== (int) $enrollment->academic_year_id) {
                $this->fail('The enrollment and deliberation must belong to the same academic year.');
            }

            $classSubject = DB::table('class_subjects')
                ->where('id', $data['class_subject_id'])
                ->where('class_id', $deliberation->class_id)
                ->first();

            if (!$classSubject) {
                $this->fail('The selected subject is not assigned to the deliberation class.');
            }

            $isAssigned = DB::table('teacher_assignments')
                ->where('teacher_id', $teacherId)
                ->where('class_subject_id', $classSubject->id)
                ->exists();

            if (!$isAssigned) {
                $this->fail('You are not assigned to teach this subject in this class.');
            }

            $alreadySubmitted = DeliberationResult::query()
                ->where('deliberation_id', $deliberation->id)
                ->where('enrollment_id', $enrollment->id)
                ->where('class_subject_id', $classSubject->id)
                ->where('submitted_by', $userId)
                ->exists();

            if ($alreadySubmitted) {
                $this->fail('You have already submitted a proposal for this student and subject.');
            }

            $average = $this->getSubjectAverage(
                (int) $enrollment->id,
                (int) $classSubject->id,
                (int) $deliberation->academic_period_id
            );

            return DeliberationResult::create([
                'deliberation_id' => $deliberation->id,
                'enrollment_id' => $enrollment->id,
                'class_subject_id' => $classSubject->id,
                'average' => $average,
                'decision' => null,
                'comments' => $data['comments'] ?? null,
                'submitted_by' => $userId,
                'status' => DeliberationResult::STATUS_PENDING,
                'validated_by' => null,
                'validated_at' => null,
            ]);
        });
    }

    /**
     * Accept or reject a teacher's proposal.
     *
     * When accepting a proposal, the administrator may enter
     * the agreed subject average. Other proposals for the same
     * student and subject are rejected automatically.
     */
    public function reviewProposal(
        DeliberationResult $result,
        array $data,
        int $adminId
    ): DeliberationResult {
        return DB::transaction(function () use ($result, $data, $adminId) {

            $admin = DB::table('users')
                ->where('id', $adminId)
                ->first();

            if (!$admin || $admin->role !== 'ADMIN') {
                $this->fail('Only administrators can review proposals.');
            }

            $result = DeliberationResult::query()
                ->whereKey($result->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($result->submitted_by === null) {
                $this->fail('Official results cannot be reviewed as teacher proposals.');
            }

            if ($result->status !== DeliberationResult::STATUS_PENDING) {
                $this->fail('Only pending proposals can be reviewed.');
            }

            $deliberation = DB::table('deliberations')
                ->where('id', $result->deliberation_id)
                ->lockForUpdate()
                ->first();

            if (!$deliberation || $deliberation->status !== 'DRAFT') {
                $this->fail('Proposals can only be reviewed during a draft deliberation.');
            }

            $newStatus = $data['status'] ?? null;

            if (!in_array($newStatus, ['ACCEPTED', 'REJECTED'], true)) {
                $this->fail('The review status must be ACCEPTED or REJECTED.');
            }

            $agreedAverage = $result->average;

            if ($newStatus === 'ACCEPTED') {
                if (isset($data['average'])) {
                    if (
                        !is_numeric($data['average']) ||
                        $data['average'] < 0 ||
                        $data['average'] > 20
                    ) {
                        $this->fail('The agreed subject average must be between 0 and 20.');
                    }

                    $agreedAverage = round((float) $data['average'], 2);
                }

                // Reject competing proposals for this same subject.
                DeliberationResult::query()
                    ->where('deliberation_id', $result->deliberation_id)
                    ->where('enrollment_id', $result->enrollment_id)
                    ->where('class_subject_id', $result->class_subject_id)
                    ->whereNotNull('submitted_by')
                    ->where('id', '!=', $result->id)
                    ->whereIn('status', ['PENDING', 'ACCEPTED'])
                    ->update([
                        'status' => DeliberationResult::STATUS_REJECTED,
                        'validated_by' => $adminId,
                        'validated_at' => now(),
                        'updated_at' => now(),
                    ]);
            }

            $result->update([
                'average' => $agreedAverage,
                'status' => $newStatus,
                'comments' => array_key_exists('comments', $data)
                    ? $data['comments']
                    : $result->comments,
                'validated_by' => $adminId,
                'validated_at' => now(),
            ]);

            return $result->refresh();
        });
    }

    /**
     * Create the official deliberation result for a student.
     *
     * Only accepted proposals are used.
     * Each subject contributes once, regardless of how many
     * teachers originally submitted proposals.
     */
    public function createOfficialResult(
        int $deliberationId,
        int $enrollmentId,
        int $adminId
    ): DeliberationResult {
        return DB::transaction(function () use (
            $deliberationId,
            $enrollmentId,
            $adminId
        ) {

            $admin = DB::table('users')
                ->where('id', $adminId)
                ->first();

            if (!$admin || $admin->role !== 'ADMIN') {
                $this->fail('Only administrators can create official results.');
            }

            $deliberation = DB::table('deliberations')
                ->where('id', $deliberationId)
                ->lockForUpdate()
                ->first();

            if (!$deliberation || $deliberation->status !== 'DRAFT') {
                $this->fail('Official results can only be created for draft deliberations.');
            }

            $enrollment = DB::table('enrollments')
                ->where('id', $enrollmentId)
                ->first();

            if (!$enrollment || (int) $enrollment->class_id !== (int) $deliberation->class_id) {
                $this->fail('The enrollment does not belong to the deliberation class.');
            }

            $existingResult = DeliberationResult::query()
                ->where('deliberation_id', $deliberationId)
                ->where('enrollment_id', $enrollmentId)
                ->where('status', DeliberationResult::STATUS_APPROVED)
                ->whereNull('submitted_by')
                ->exists();

            if ($existingResult) {
                $this->fail('An official result already exists for this student.');
            }

            // Every proposal must have been reviewed first.
            $hasPendingProposals = DeliberationResult::query()
                ->where('deliberation_id', $deliberationId)
                ->where('enrollment_id', $enrollmentId)
                ->where('status', DeliberationResult::STATUS_PENDING)
                ->exists();

            if ($hasPendingProposals) {
                $this->fail('All teacher proposals must be reviewed before creating the official result.');
            }

            $average = $this->getFinalAverage(
                $deliberationId,
                $enrollmentId
            );

            $decision = $average >= 10
                ? 'PASSED'
                : 'REPEATED';

            return DeliberationResult::create([
                'deliberation_id' => $deliberationId,
                'enrollment_id' => $enrollmentId,
                'class_subject_id' => null,
                'average' => $average,
                'decision' => $decision,
                'comments' => null,
                'submitted_by' => null,
                'status' => DeliberationResult::STATUS_APPROVED,
                'validated_by' => $adminId,
                'validated_at' => now(),
            ]);
        });
    }

    /**
     * Calculate a subject average from assessment grades.
     *
     * GRADED grades are normalized to 20 and weighted.
     * EXCUSED and EXEMPTED grades are excluded.
     * ABSENT grades must be resolved before calculation.
     */
    private function getSubjectAverage(
        int $enrollmentId,
        int $classSubjectId,
        int $academicPeriodId
    ): float {

        $enrollment = DB::table('enrollments')
            ->where('id', $enrollmentId)
            ->first();

        if (!$enrollment) {
            $this->fail('Enrollment not found.');
        }

        $assessments = DB::table('assessments')
            ->where('class_subject_id', $classSubjectId)
            ->where('class_id', $enrollment->class_id)
            ->where('academic_period_id', $academicPeriodId)
            ->orderBy('id')
            ->get();

        if ($assessments->isEmpty()) {
            $this->fail('No assessments exist for this subject in the selected academic period.');
        }

        $weightedTotal = 0;
        $totalWeight = 0;

        foreach ($assessments as $assessment) {

            if ($assessment->max_score <= 0 || $assessment->weight <= 0) {
                $this->fail('An assessment has an invalid maximum score or weight.');
            }

            $gradingScale = DB::table('grading_scales')
                ->where('id', $assessment->grading_scale_id)
                ->first();

            if (
                !$gradingScale ||
                $gradingScale->maximum_score <= $gradingScale->minimum_score
            ) {
                $this->fail('An assessment has an invalid grading scale configuration.');
            }

            $grade = DB::table('grades')
                ->where('enrollment_id', $enrollmentId)
                ->where('assessment_id', $assessment->id)
                ->where('class_id', $enrollment->class_id)
                ->first();

            if (!$grade) {
                $this->fail('Some assessment grades are still missing for this student.');
            }

            if ($grade->status === 'ABSENT') {
                $this->fail('An absent assessment must be reviewed before calculating the subject average.');
            }

            if (in_array($grade->status, ['EXCUSED', 'EXEMPTED'], true)) {
                continue;
            }

            if ($grade->status !== 'GRADED' || $grade->score === null) {
                $this->fail('An assessment contains an invalid grade status.');
            }

            if ($grade->score < 0 || $grade->score > $assessment->max_score) {
                $this->fail('An assessment score is outside its permitted range.');
            }

            // Normalize the raw assessment score to a scale of 20.
            $normalizedScore = (
                (float) $grade->score / (float) $assessment->max_score
            ) * 20;

            $weightedTotal += $normalizedScore * (float) $assessment->weight;
            $totalWeight += (float) $assessment->weight;
        }

        if ($totalWeight <= 0) {
            $this->fail('No eligible graded assessments are available for calculating this subject average.');
        }

        return round($weightedTotal / $totalWeight, 2);
    }

    /**
     * Calculate the overall average from accepted subject proposals.
     *
     * Each class subject must have exactly one accepted proposal.
     * Its coefficient is applied only once.
     */
    private function getFinalAverage(
        int $deliberationId,
        int $enrollmentId
    ): float {

        $deliberation = DB::table('deliberations')
            ->where('id', $deliberationId)
            ->first();

        $enrollment = DB::table('enrollments')
            ->where('id', $enrollmentId)
            ->first();

        if (!$deliberation || !$enrollment) {
            $this->fail('The deliberation or enrollment could not be found.');
        }

        $academicPeriod = DB::table('academic_periods')
            ->where('id', $deliberation->academic_period_id)
            ->first();

        if (
            !$academicPeriod ||
            (int) $academicPeriod->academic_year_id !== (int) $enrollment->academic_year_id
        ) {
            $this->fail('The deliberation and enrollment must belong to the same academic year.');
        }

        // Only subjects that have assessments in this academic period
        // are required for the final calculation.
        $requiredSubjects = DB::table('class_subjects')
            ->where('class_subjects.class_id', $deliberation->class_id)
            ->whereExists(function ($query) use ($deliberation) {
                $query->select(DB::raw(1))
                    ->from('assessments')
                    ->whereColumn('assessments.class_subject_id', 'class_subjects.id')
                    ->where('assessments.class_id', $deliberation->class_id)
                    ->where('assessments.academic_period_id', $deliberation->academic_period_id);
            })
            ->pluck('class_subjects.id');

        if ($requiredSubjects->isEmpty()) {
            $this->fail('No assessed subjects were found for this deliberation.');
        }

        $acceptedProposals = DeliberationResult::query()
            ->where('deliberation_id', $deliberationId)
            ->where('enrollment_id', $enrollmentId)
            ->where('status', DeliberationResult::STATUS_ACCEPTED)
            ->whereNotNull('submitted_by')
            ->whereNotNull('class_subject_id')
            ->get();

        // Only one accepted proposal may represent each subject.
        $acceptedBySubject = $acceptedProposals->groupBy('class_subject_id');

        foreach ($requiredSubjects as $subjectId) {
            if ($acceptedBySubject->get($subjectId, collect())->count() !== 1) {
                $this->fail('Every assessed subject must have exactly one accepted proposal before the official result can be created.');
            }
        }

        $weightedTotal = 0;
        $totalCoefficient = 0;

        foreach ($requiredSubjects as $subjectId) {

            $proposal = $acceptedBySubject->get($subjectId)->first();

            $classSubject = DB::table('class_subjects')
                ->where('id', $subjectId)
                ->first();

            if (!$classSubject || $classSubject->coefficient <= 0) {
                $this->fail('A subject has an invalid coefficient.');
            }

            $coefficient = (int) $classSubject->coefficient;

            $weightedTotal += (float) $proposal->average * $coefficient;
            $totalCoefficient += $coefficient;
        }

        if ($totalCoefficient <= 0) {
            $this->fail('The final average cannot be calculated because no valid subject coefficients were found.');
        }

        return round($weightedTotal / $totalCoefficient, 2);
    }

    /**
     * Throw a validation exception with a readable message.
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'deliberation_result' => [$message],
        ]);
    }
}
