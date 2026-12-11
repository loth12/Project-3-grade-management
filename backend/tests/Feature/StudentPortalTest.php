<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Deliberation;
use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\ReportCardItem;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = User::ROLE_STUDENT): User
    {
        return User::create([
            'name' => 'Student Portal User', 'email' => Str::uuid().'@example.test',
            'password' => 'Password123!', 'role' => $role,
            'account_status' => User::STATUS_APPROVED, 'is_active' => true,
        ]);
    }

    private function linkedStudent(?User $user = null): array
    {
        $user ??= $this->user();
        $student = Student::create([
            'first_name' => 'Student', 'last_name' => Str::random(8), 'date_of_birth' => '2010-01-01',
            'gender' => 'Female', 'place_of_birth' => 'Cotonou', 'address' => 'Student Street',
            'phone_number' => '97000001',
        ]);
        $student->user_id = $user->id;
        $student->save();

        return [$user, $student];
    }

    private function context(): array
    {
        $suffix = Str::uuid();
        $year = DB::table('academic_years')->insertGetId([
            'name' => 'Academic Year '.$suffix, 'start_date' => '2026-09-01', 'end_date' => '2027-06-30',
            'is_active' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $level = DB::table('education_levels')->insertGetId([
            'name' => 'Level '.$suffix, 'code' => 'LVL-'.Str::upper(Str::random(8)),
            'description' => 'Test level', 'display_order' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $class = DB::table('classes')->insertGetId([
            'education_level_id' => $level, 'education_program_id' => null, 'specialization_id' => null,
            'academic_year_id' => $year, 'section' => 'A', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $subject = DB::table('subjects')->insertGetId([
            'name' => 'Subject '.$suffix, 'code' => 'SUB-'.Str::upper(Str::random(8)),
            'description' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $classSubject = DB::table('class_subjects')->insertGetId([
            'class_id' => $class, 'subject_id' => $subject, 'coefficient' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $period = DB::table('academic_periods')->insertGetId([
            'academic_year_id' => $year, 'name' => 'First Term', 'start_date' => '2026-09-01',
            'end_date' => '2026-12-31', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $scale = DB::table('grading_scales')->insertGetId([
            'name' => 'Scale '.$suffix, 'minimum_score' => 0, 'maximum_score' => 20,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $type = DB::table('assessment_types')->insertGetId([
            'name' => 'Test '.$suffix, 'description' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
        return compact('year', 'class', 'subject', 'classSubject', 'period', 'scale', 'type');
    }

    private function enrollment(array $context, Student $student): int
    {
        return DB::table('enrollments')->insertGetId([
            'student_id' => $student->id, 'class_id' => $context['class'], 'academic_year_id' => $context['year'],
            'student_matricule' => 'MAT-'.Str::uuid(), 'enrollment_date' => '2026-09-01',
            'ended_at' => null, 'enrollment_type' => 'NEW', 'status' => 'ACTIVE',
            'created_at' => now(), 'updated_at' => now(),
        ]);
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

    private function deliberation(array $context, User $conductor, string $status): Deliberation
    {
        return Deliberation::create([
            'academic_period_id' => $context['period'], 'class_id' => $context['class'],
            'conducted_by' => $conductor->id, 'deliberation_date' => '2026-12-15', 'status' => $status,
        ]);
    }

    private function createDeliberationResult(Deliberation $deliberation, int $enrollment, array $attributes = []): int
    {
        return DB::table('deliberation_results')->insertGetId(array_merge([
            'deliberation_id' => $deliberation->id, 'enrollment_id' => $enrollment,
            'class_subject_id' => null, 'average' => 14, 'decision' => 'PASSED', 'comments' => null,
            'submitted_by' => null, 'status' => 'APPROVED', 'validated_by' => $deliberation->conducted_by,
            'validated_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ], $attributes));
    }

    public function test_student_portal_requires_authentication_role_and_linked_profile(): void
    {
        $this->getJson('/api/student/profile')->assertUnauthorized();

        Sanctum::actingAs($this->user(User::ROLE_TEACHER));
        $this->getJson('/api/student/profile')->assertForbidden();

        Sanctum::actingAs($this->user());
        $this->getJson('/api/student/profile')->assertForbidden();
    }

    public function test_student_can_access_only_their_own_profile_and_enrollments(): void
    {
        [$user, $student] = $this->linkedStudent();
        [$otherUser, $otherStudent] = $this->linkedStudent();
        $context = $this->context();
        $ownEnrollment = $this->enrollment($context, $student);
        $otherEnrollment = $this->enrollment($context, $otherStudent);
        Sanctum::actingAs($user);

        $this->getJson('/api/student/profile')->assertOk()
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonPath('data.user_id', $user->id);
        $enrollments = $this->getJson('/api/student/enrollments')->assertOk();
        $this->assertSame([$ownEnrollment], array_column($enrollments->json('data'), 'id'));
        $this->getJson("/api/student/enrollments/{$ownEnrollment}")->assertOk()
            ->assertJsonPath('data.id', $ownEnrollment);
        $this->getJson("/api/student/enrollments/{$otherEnrollment}")->assertForbidden();
        $this->getJson('/api/student/enrollments?academic_year_id='.$context['year'])->assertOk();
    }

    public function test_student_grade_lists_and_details_are_scoped_to_owned_enrollments(): void
    {
        [$user, $student] = $this->linkedStudent();
        [, $otherStudent] = $this->linkedStudent();
        $context = $this->context();
        $ownEnrollment = $this->enrollment($context, $student);
        $otherEnrollment = $this->enrollment($context, $otherStudent);
        $assessment = $this->assessment($context);
        $ownGrade = Grade::create([
            'enrollment_id' => $ownEnrollment, 'assessment_id' => $assessment->id,
            'class_id' => $context['class'], 'status' => 'GRADED', 'score' => 16,
        ]);
        $otherGrade = Grade::create([
            'enrollment_id' => $otherEnrollment, 'assessment_id' => $assessment->id,
            'class_id' => $context['class'], 'status' => 'GRADED', 'score' => 11,
        ]);
        Sanctum::actingAs($user);

        $gradesResponse = $this->getJson('/api/student/grades')->assertOk();
        $this->assertSame([$ownGrade->id], array_column($gradesResponse->json('data'), 'id'));
        $this->getJson('/api/student/grades?enrollment_id='.$ownEnrollment)->assertOk()
            ->assertJsonFragment(['id' => $ownGrade->id]);
        $this->getJson('/api/student/grades?enrollment_id='.$otherEnrollment)->assertForbidden();
        $this->getJson('/api/student/grades?academic_period_id='.$context['period'])->assertOk();
        $this->getJson("/api/student/grades/{$ownGrade->id}")->assertOk()
            ->assertJsonPath('data.id', $ownGrade->id);
        $this->getJson("/api/student/grades/{$otherGrade->id}")->assertForbidden();
    }

    public function test_only_fully_finalized_official_results_in_completed_deliberations_are_visible(): void
    {
        [$user, $student] = $this->linkedStudent();
        [, $otherStudent] = $this->linkedStudent();
        $context = $this->context();
        $ownEnrollment = $this->enrollment($context, $student);
        $otherEnrollment = $this->enrollment($context, $otherStudent);
        $conductor = $this->user(User::ROLE_ADMIN);
        $completed = $this->deliberation($context, $conductor, 'COMPLETED');
        $draftContext = $this->context();
        $draftEnrollment = $this->enrollment($draftContext, $student);
        $draft = $this->deliberation($draftContext, $conductor, 'DRAFT');

        $official = $this->createDeliberationResult($completed, $ownEnrollment);
        $otherOfficial = $this->createDeliberationResult($completed, $otherEnrollment);
        $pendingProposal = $this->createDeliberationResult($completed, $ownEnrollment, [
            'submitted_by' => $this->user(User::ROLE_TEACHER)->id,
            'class_subject_id' => $context['classSubject'], 'decision' => null,
            'status' => 'PENDING', 'validated_by' => null, 'validated_at' => null,
        ]);
        $rejectedProposal = $this->createDeliberationResult($completed, $ownEnrollment, [
            'submitted_by' => $this->user(User::ROLE_TEACHER)->id,
            'class_subject_id' => $context['classSubject'], 'decision' => null,
            'status' => 'REJECTED', 'validated_by' => $conductor->id, 'validated_at' => now(),
        ]);
        $draftResult = $this->createDeliberationResult($draft, $draftEnrollment);
        Sanctum::actingAs($user);

        $resultsResponse = $this->getJson('/api/student/deliberation-results')->assertOk();
        $this->assertSame([$official], array_column($resultsResponse->json('data'), 'id'));
    }

    public function test_only_own_published_report_cards_are_visible(): void
    {
        [$user, $student] = $this->linkedStudent();
        [, $otherStudent] = $this->linkedStudent();
        $context = $this->context();
        $ownEnrollment = $this->enrollment($context, $student);
        $otherEnrollment = $this->enrollment($context, $otherStudent);
        $draft = ReportCard::create(['enrollment_id' => $ownEnrollment, 'academic_period_id' => $context['period']]);
        $published = ReportCard::create([
            'enrollment_id' => $otherEnrollment, 'academic_period_id' => $context['period'],
            'status' => 'PUBLISHED', 'published_by' => $this->user(User::ROLE_ADMIN)->id, 'published_at' => now(),
        ]);

        // Use a second period to satisfy the enrollment/period uniqueness constraint.
        $period2 = DB::table('academic_periods')->insertGetId([
            'academic_year_id' => $context['year'], 'name' => 'Second Term', 'start_date' => '2027-01-01',
            'end_date' => '2027-06-30', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $ownPublished = ReportCard::create([
            'enrollment_id' => $ownEnrollment, 'academic_period_id' => $period2,
            'status' => 'PUBLISHED', 'published_by' => $this->user(User::ROLE_ADMIN)->id, 'published_at' => now(),
        ]);
        $item = ReportCardItem::create([
            'report_card_id' => $ownPublished->id, 'subject_id' => $context['subject'],
            'subject_name' => 'Subject', 'coefficient' => 2, 'average' => 15,
        ]);
        Sanctum::actingAs($user);

        $cardsResponse = $this->getJson('/api/student/report-cards')->assertOk();
        $this->assertSame([$ownPublished->id], array_column($cardsResponse->json('data'), 'id'));
        $this->getJson("/api/student/report-cards/{$ownPublished->id}")->assertOk()
            ->assertJsonPath('data.id', $ownPublished->id)
            ->assertJsonFragment(['id' => $item->id]);
        $this->getJson("/api/student/report-cards/{$draft->id}")->assertForbidden();
        $this->getJson("/api/student/report-cards/{$published->id}")->assertForbidden();
    }

    public function test_existing_admin_and_teacher_management_permissions_are_unchanged(): void
    {
        Sanctum::actingAs($this->user(User::ROLE_ADMIN));
        $this->getJson('/api/students')->assertOk();
        $this->getJson('/api/report-cards')->assertOk();

        Sanctum::actingAs($this->user(User::ROLE_TEACHER));
        $this->getJson('/api/students')->assertForbidden();
        $this->getJson('/api/report-cards')->assertForbidden();
    }
}
