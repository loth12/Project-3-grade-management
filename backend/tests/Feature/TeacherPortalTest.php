<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Deliberation;
use App\Models\Grade;
use App\Models\GradeHistory;
use App\Models\GradeValidation;
use App\Models\ReportCard;
use App\Models\ReportCardItem;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherPortalTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = User::ROLE_TEACHER): User
    {
        return User::create([
            'name' => 'Portal User', 'email' => Str::uuid().'@example.test',
            'password' => 'Password123!', 'role' => $role,
            'account_status' => User::STATUS_APPROVED, 'is_active' => true,
        ]);
    }

    private function academicContext(): array
    {
        $suffix = Str::uuid();
        $year = DB::table('academic_years')->insertGetId([
            'name' => 'Year '.$suffix, 'start_date' => '2026-09-01', 'end_date' => '2027-06-30',
            'is_active' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $level = DB::table('education_levels')->insertGetId([
            'name' => 'Level '.$suffix, 'code' => 'L-'.Str::upper(Str::random(8)),
            'description' => 'Test', 'display_order' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $class = DB::table('classes')->insertGetId([
            'education_level_id' => $level, 'education_program_id' => null, 'specialization_id' => null,
            'academic_year_id' => $year, 'section' => 'A', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $subject = DB::table('subjects')->insertGetId([
            'name' => 'Subject '.$suffix, 'code' => 'S-'.Str::upper(Str::random(8)),
            'description' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $classSubject = DB::table('class_subjects')->insertGetId([
            'class_id' => $class, 'subject_id' => $subject, 'coefficient' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $period = DB::table('academic_periods')->insertGetId([
            'academic_year_id' => $year, 'name' => 'Term', 'start_date' => '2026-09-01',
            'end_date' => '2026-12-31', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $scale = DB::table('grading_scales')->insertGetId([
            'name' => 'Scale '.$suffix, 'minimum_score' => 0, 'maximum_score' => 20,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $type = DB::table('assessment_types')->insertGetId([
            'name' => 'Type '.$suffix, 'description' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
        return compact('year', 'class', 'subject', 'classSubject', 'period', 'scale', 'type');
    }

    private function teacher(array $context, ?User $user = null, bool $active = true): array
    {
        $user ??= $this->user();
        $teacher = Teacher::create([
            'first_name' => 'Test', 'last_name' => 'Teacher',
            'phone_number' => '97000000', 'email' => Str::uuid().'@example.test', 'is_active' => $active,
        ]);
        $teacher->user_id = $user->id;
        $teacher->save();
        DB::table('teacher_assignments')->insert([
            'teacher_id' => $teacher->id, 'class_subject_id' => $context['classSubject'],
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return [$user, $teacher];
    }

    private function assessment(array $context): Assessment
    {
        return Assessment::create([
            'title' => 'Assessment', 'class_subject_id' => $context['classSubject'], 'class_id' => $context['class'],
            'academic_year_id' => $context['year'], 'academic_period_id' => $context['period'],
            'grading_scale_id' => $context['scale'], 'assessment_type_id' => $context['type'],
            'assessment_date' => '2026-10-15', 'max_score' => 20, 'weight' => 1,
        ]);
    }

    private function enrollment(array $context): int
    {
        $student = DB::table('students')->insertGetId([
            'first_name' => 'A', 'last_name' => 'Student', 'date_of_birth' => '2010-01-01',
            'gender' => 'Male', 'place_of_birth' => 'Cotonou', 'address' => 'Street',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return DB::table('enrollments')->insertGetId([
            'student_id' => $student, 'class_id' => $context['class'], 'academic_year_id' => $context['year'],
            'student_matricule' => 'MAT-'.Str::uuid(), 'enrollment_date' => '2026-09-01', 'ended_at' => null,
            'enrollment_type' => 'NEW', 'status' => 'ACTIVE', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function grade(array $context, Assessment $assessment, int $enrollment): Grade
    {
        return Grade::create([
            'enrollment_id' => $enrollment, 'assessment_id' => $assessment->id,
            'class_id' => $context['class'], 'score' => 12, 'status' => 'GRADED',
        ]);
    }

    public function test_portal_requires_teacher_role_linked_profile_and_active_teacher(): void
    {
        $this->getJson('/api/teacher/assignments')->assertUnauthorized();
        Sanctum::actingAs($this->user(User::ROLE_STUDENT));
        $this->getJson('/api/teacher/assignments')->assertForbidden();

        $unlinked = $this->user();
        Sanctum::actingAs($unlinked);
        $this->getJson('/api/teacher/assignments')->assertForbidden();

        [$inactive] = $this->teacher($this->academicContext(), active: false);
        Sanctum::actingAs($inactive);
        $this->getJson('/api/teacher/assignments')->assertForbidden();
        $this->getJson('/api/deliberation-results')->assertForbidden();
        $this->postJson('/api/deliberation-results', [])->assertForbidden();
    }

    public function test_teacher_assignment_enrollment_assessment_and_grade_data_are_scoped(): void
    {
        $context = $this->academicContext();
        [$user] = $this->teacher($context);
        $assessment = $this->assessment($context);
        $enrollment = $this->enrollment($context);
        $grade = $this->grade($context, $assessment, $enrollment);
        Sanctum::actingAs($user);

        $this->getJson('/api/teacher/assignments')->assertOk()
            ->assertJsonFragment(['class_subject_id' => $context['classSubject']])
            ->assertJsonPath('data.0.class_subject.school_class.education_level.id', DB::table('classes')->where('id', $context['class'])->value('education_level_id'))
            ->assertJsonPath('data.0.class_subject.school_class.academic_year.id', $context['year'])
            ->assertJsonPath('data.0.class_subject.subject.id', $context['subject']);
        $this->getJson('/api/teacher/enrollments')->assertOk()
            ->assertJsonFragment(['id' => $enrollment])
            ->assertJsonPath('data.0.student.first_name', 'A')
            ->assertJsonPath('data.0.school_class.education_level.id', DB::table('classes')->where('id', $context['class'])->value('education_level_id'))
            ->assertJsonPath('data.0.academic_year.id', $context['year']);
        $this->getJson("/api/teacher/enrollments/{$enrollment}")->assertOk()->assertJsonPath('data.id', $enrollment);
        $this->getJson('/api/teacher/assessments')->assertOk()
            ->assertJsonFragment(['id' => $assessment->id])
            ->assertJsonPath('data.0.school_class.education_level.id', DB::table('classes')->where('id', $context['class'])->value('education_level_id'))
            ->assertJsonPath('data.0.class_subject.subject.id', $context['subject'])
            ->assertJsonPath('data.0.academic_year.id', $context['year'])
            ->assertJsonPath('data.0.academic_period.academic_year.id', $context['year']);
        $this->getJson("/api/teacher/assessments/{$assessment->id}")->assertOk()->assertJsonPath('data.id', $assessment->id);
        $this->getJson('/api/teacher/grades')->assertOk()->assertJsonFragment(['id' => $grade->id]);
        $this->getJson("/api/teacher/grades/{$grade->id}")->assertOk()->assertJsonPath('data.id', $grade->id);
    }

    public function test_teacher_cannot_access_records_from_another_teachers_assignment(): void
    {
        $context = $this->academicContext();
        [$teacherA] = $this->teacher($context);
        $assessment = $this->assessment($context);
        $enrollment = $this->enrollment($context);
        $grade = $this->grade($context, $assessment, $enrollment);

        $otherContext = $this->academicContext();
        [$teacherB] = $this->teacher($otherContext);
        $otherAssessment = $this->assessment($otherContext);
        $otherEnrollment = $this->enrollment($otherContext);
        $otherGrade = $this->grade($otherContext, $otherAssessment, $otherEnrollment);
        Sanctum::actingAs($teacherA);

        $this->getJson("/api/teacher/enrollments/{$otherEnrollment}")->assertForbidden();
        $this->getJson("/api/teacher/assessments/{$otherAssessment->id}")->assertForbidden();
        $this->getJson("/api/teacher/grades/{$otherGrade->id}")->assertForbidden();
        $this->putJson("/api/teacher/grades/{$otherGrade->id}", ['score' => 9, 'status' => 'GRADED', 'reason' => 'changed'])
            ->assertForbidden();
        $this->deleteJson("/api/teacher/grades/{$otherGrade->id}")->assertForbidden();
        $this->assertDatabaseHas('grades', ['id' => $grade->id]);
    }

    public function test_teacher_grade_mutations_use_service_and_preserve_history_rules(): void
    {
        $context = $this->academicContext();
        [$user] = $this->teacher($context);
        $assessment = $this->assessment($context);
        $enrollment = $this->enrollment($context);
        Sanctum::actingAs($user);

        $created = $this->postJson('/api/teacher/grades', [
            'class_id' => $context['class'], 'assessment_id' => $assessment->id,
            'enrollment_id' => $enrollment, 'status' => 'GRADED', 'score' => 12,
        ])->assertCreated()->json('data.id');
        $this->putJson("/api/teacher/grades/{$created}", [
            'score' => 14, 'status' => 'GRADED', 'reason' => 'Correction requested',
        ])->assertOk()->assertJsonPath('data.score', '14.00');
        $this->assertDatabaseHas('grade_histories', [
            'grade_id' => $created, 'changed_by' => $user->id,
            'old_score' => 12, 'new_score' => 14, 'reason' => 'Correction requested',
        ]);
        $this->deleteJson("/api/teacher/grades/{$created}")->assertStatus(409);

        $withoutHistory = $this->grade($context, $assessment, $this->enrollment($context));
        $this->deleteJson("/api/teacher/grades/{$withoutHistory->id}")->assertOk();

        $another = $this->enrollment($context);
        $this->postJson('/api/teacher/grades', [
            'class_id' => $context['class'], 'assessment_id' => $assessment->id,
            'enrollment_id' => $another, 'status' => 'GRADED', 'score' => 22,
        ])->assertUnprocessable()->assertJsonValidationErrors('score');
    }

    public function test_teacher_can_submit_validation_but_cannot_review_and_duplicate_pending_is_rejected(): void
    {
        $context = $this->academicContext();
        [$user] = $this->teacher($context);
        $assessment = $this->assessment($context);
        Sanctum::actingAs($user);

        $id = $this->postJson('/api/teacher/grade-validations', ['assessment_id' => $assessment->id])
            ->assertCreated()->assertJsonPath('data.status', 'PENDING')
            ->assertJsonPath('data.submitted_by.id', $user->id)->json('data.id');
        $this->getJson('/api/teacher/grade-validations')->assertOk()->assertJsonFragment(['id' => $id]);
        $this->getJson("/api/teacher/grade-validations/{$id}")->assertOk();
        $this->postJson('/api/teacher/grade-validations', ['assessment_id' => $assessment->id])
            ->assertUnprocessable()->assertJsonValidationErrors('assessment_id');
        $this->putJson("/api/grade-validations/{$id}", ['status' => 'APPROVED'])->assertForbidden();

        $admin = $this->user(User::ROLE_ADMIN);
        Sanctum::actingAs($admin);
        $this->putJson("/api/grade-validations/{$id}", ['status' => 'APPROVED'])
            ->assertOk()->assertJsonPath('data.status', 'APPROVED')
            ->assertJsonPath('data.validated_by.id', $admin->id);
    }

    public function test_teacher_deliberation_detail_only_contains_their_own_proposals(): void
    {
        $context = $this->academicContext();
        [$user] = $this->teacher($context);
        $other = $this->user();
        $enrollment = $this->enrollment($context);
        $deliberation = Deliberation::create([
            'academic_period_id' => $context['period'], 'class_id' => $context['class'],
            'conducted_by' => $user->id, 'deliberation_date' => '2026-12-15', 'status' => 'DRAFT',
        ]);
        $resultIds = [];
        foreach ([$user, $other] as $submitter) {
            $resultIds[] = DB::table('deliberation_results')->insertGetId([
                'deliberation_id' => $deliberation->id, 'enrollment_id' => $enrollment,
                'class_subject_id' => $context['classSubject'], 'average' => 12, 'decision' => null,
                'comments' => null, 'submitted_by' => $submitter->id, 'status' => 'PENDING',
                'validated_by' => null, 'validated_at' => null, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        Sanctum::actingAs($user);

        $this->getJson('/api/teacher/deliberations')->assertOk()
            ->assertJsonFragment(['id' => $deliberation->id])
            ->assertJsonPath('data.0.school_class.education_level.id', DB::table('classes')->where('id', $context['class'])->value('education_level_id'))
            ->assertJsonPath('data.0.academic_period.academic_year.id', $context['year']);
        $this->getJson("/api/teacher/deliberations/{$deliberation->id}")
            ->assertOk()->assertJsonCount(1, 'data.deliberation_results')
            ->assertJsonPath('data.school_class.education_level.id', DB::table('classes')->where('id', $context['class'])->value('education_level_id'))
            ->assertJsonPath('data.academic_period.academic_year.id', $context['year'])
            ->assertJsonPath('data.deliberation_results.0.submitted_by', $user->id);
        $this->getJson('/api/deliberation-results')->assertOk()
            ->assertJsonFragment(['id' => $resultIds[0]])
            ->assertJsonPath('deliberation_results.data.0.deliberation.academic_period.academic_year.id', $context['year'])
            ->assertJsonPath('deliberation_results.data.0.deliberation.school_class.education_level.id', DB::table('classes')->where('id', $context['class'])->value('education_level_id'))
            ->assertJsonPath('deliberation_results.data.0.enrollment.student.first_name', 'A')
            ->assertJsonPath('deliberation_results.data.0.class_subject.subject.id', $context['subject'])
            ->assertJsonMissing(['id' => $resultIds[1]]);
        $this->getJson("/api/deliberation-results/{$resultIds[0]}")->assertOk();
        $this->getJson("/api/deliberation-results/{$resultIds[1]}")->assertForbidden();
    }

    public function test_teacher_can_see_own_deliberation_proposal_after_submission(): void
    {
        $context = $this->academicContext();
        [$user] = $this->teacher($context);
        $enrollment = $this->enrollment($context);
        $assessment = $this->assessment($context);
        $this->grade($context, $assessment, $enrollment);
        $deliberation = Deliberation::create([
            'academic_period_id' => $context['period'], 'class_id' => $context['class'],
            'conducted_by' => $user->id, 'deliberation_date' => '2026-12-15', 'status' => 'DRAFT',
        ]);
        Sanctum::actingAs($user);

        $proposalId = $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $deliberation->id,
            'enrollment_id' => $enrollment,
            'class_subject_id' => $context['classSubject'],
            'comments' => 'Submitted by assigned teacher.',
        ])->assertCreated()->json('deliberation_result.id');

        $this->assertDatabaseHas('deliberation_results', [
            'id' => $proposalId,
            'submitted_by' => $user->id,
            'deliberation_id' => $deliberation->id,
            'enrollment_id' => $enrollment,
            'class_subject_id' => $context['classSubject'],
            'status' => 'PENDING',
        ]);

        $this->getJson('/api/deliberation-results')->assertOk()
            ->assertJsonPath('deliberation_results.data.0.id', $proposalId)
            ->assertJsonPath('deliberation_results.data.0.submitted_by', $user->id)
            ->assertJsonPath('deliberation_results.data.0.enrollment.student.first_name', 'A')
            ->assertJsonPath('deliberation_results.data.0.class_subject.subject.id', $context['subject']);
    }

    public function test_teacher_report_cards_include_only_assigned_subject_items_and_existing_item_update_checks_active_draft(): void
    {
        $context = $this->academicContext();
        [$user] = $this->teacher($context);
        $enrollmentId = $this->enrollment($context);
        $reportCard = ReportCard::create([
            'enrollment_id' => $enrollmentId, 'academic_period_id' => $context['period'], 'status' => 'DRAFT',
        ]);
        $assignedItem = ReportCardItem::create([
            'report_card_id' => $reportCard->id, 'subject_id' => $context['subject'],
            'subject_name' => 'Assigned', 'coefficient' => 2, 'average' => 12,
        ]);
        $otherSubject = DB::table('subjects')->insertGetId([
            'name' => 'Other', 'code' => 'OTHER-'.Str::upper(Str::random(6)), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherItem = ReportCardItem::create([
            'report_card_id' => $reportCard->id, 'subject_id' => $otherSubject,
            'subject_name' => 'Other', 'coefficient' => 1, 'average' => 10,
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/teacher/report-cards')->assertOk()
            ->assertJsonPath('data.0.enrollment.student.first_name', 'A')
            ->assertJsonPath('data.0.enrollment.school_class.education_level.id', DB::table('classes')->where('id', $context['class'])->value('education_level_id'))
            ->assertJsonPath('data.0.enrollment.academic_year.id', $context['year'])
            ->assertJsonPath('data.0.academic_period.academic_year.id', $context['year'])
            ->assertJsonPath('data.0.report_card_items.0.subject.id', $context['subject'])
            ->assertJsonFragment(['id' => $assignedItem->id])->assertJsonMissing(['id' => $otherItem->id]);
        $this->getJson("/api/teacher/report-cards/{$reportCard->id}")->assertOk()
            ->assertJsonPath('data.enrollment.school_class.education_level.id', DB::table('classes')->where('id', $context['class'])->value('education_level_id'))
            ->assertJsonPath('data.report_card_items.0.subject.id', $context['subject'])
            ->assertJsonFragment(['id' => $assignedItem->id])->assertJsonMissing(['id' => $otherItem->id]);
        $this->patchJson("/api/report-card-items/{$assignedItem->id}", ['teacher_comment' => 'Good work'])
            ->assertOk();

        $reportCard->update(['status' => 'PUBLISHED', 'published_by' => $this->user(User::ROLE_ADMIN)->id, 'published_at' => now()]);
        $this->patchJson("/api/report-card-items/{$assignedItem->id}", ['teacher_comment' => 'Late edit'])->assertForbidden();
    }

    public function test_teacher_portal_does_not_change_admin_route_permissions(): void
    {
        Sanctum::actingAs($this->user());
        $this->getJson('/api/grades')->assertForbidden();
        $this->getJson('/api/assessments')->assertForbidden();
        $this->getJson('/api/deliberations')->assertForbidden();
        $this->getJson('/api/report-cards')->assertForbidden();
    }
}
