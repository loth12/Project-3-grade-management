<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Deliberation;
use App\Models\Guardian;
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

class GuardianPortalTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = User::ROLE_GUARDIAN): User
    {
        return User::create([
            'name' => 'Portal User', 'email' => Str::uuid().'@example.test',
            'password' => 'Password123!', 'role' => $role,
            'account_status' => User::STATUS_APPROVED, 'is_active' => true,
        ]);
    }

    private function guardian(?User $user = null): array
    {
        $user ??= $this->user();
        $guardian = Guardian::create([
            'first_name' => 'Guardian', 'last_name' => Str::random(8),
            'phone_number' => '97000002', 'email' => Str::uuid().'@example.test',
        ]);
        $guardian->user_id = $user->id;
        $guardian->save();

        return [$user, $guardian];
    }

    private function student(): Student
    {
        return Student::create([
            'first_name' => 'Student', 'last_name' => Str::random(8), 'date_of_birth' => '2010-01-01',
            'gender' => 'Female', 'place_of_birth' => 'Cotonou', 'address' => 'Student Street',
            'phone_number' => '97000003',
        ]);
    }

    private function link(Guardian $guardian, Student $student): void
    {
        DB::table('student_guardians')->insert([
            'guardian_id' => $guardian->id, 'student_id' => $student->id,
            'relationship' => 'LEGAL_GUARDIAN', 'is_primary_contact' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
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
            'name' => 'Type '.$suffix, 'description' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
        return compact('year', 'class', 'subject', 'classSubject', 'period', 'scale', 'type');
    }

    private function enrollment(array $context, Student $student): int
    {
        return DB::table('enrollments')->insertGetId([
            'student_id' => $student->id, 'class_id' => $context['class'], 'academic_year_id' => $context['year'],
            'student_matricule' => 'MAT-'.Str::uuid(), 'enrollment_date' => '2026-09-01', 'ended_at' => null,
            'enrollment_type' => 'NEW', 'status' => 'ACTIVE', 'created_at' => now(), 'updated_at' => now(),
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

    private function deliberation(array $context, User $admin, string $status): Deliberation
    {
        return Deliberation::create([
            'academic_period_id' => $context['period'], 'class_id' => $context['class'],
            'conducted_by' => $admin->id, 'deliberation_date' => '2026-12-15', 'status' => $status,
        ]);
    }

    private function deliberationResult(Deliberation $deliberation, int $enrollment, array $overrides = []): int
    {
        return DB::table('deliberation_results')->insertGetId(array_merge([
            'deliberation_id' => $deliberation->id, 'enrollment_id' => $enrollment,
            'class_subject_id' => null, 'average' => 14, 'decision' => 'PASSED', 'comments' => null,
            'submitted_by' => null, 'status' => 'APPROVED', 'validated_by' => $deliberation->conducted_by,
            'validated_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ], $overrides));
    }

    public function test_guardian_endpoints_require_authentication_role_and_linked_profile(): void
    {
        $this->getJson('/api/guardian/students')->assertUnauthorized();

        Sanctum::actingAs($this->user(User::ROLE_STUDENT));
        $this->getJson('/api/guardian/students')->assertForbidden();

        Sanctum::actingAs($this->user());
        $this->getJson('/api/guardian/students')->assertForbidden();
    }

    public function test_guardian_with_no_linked_students_gets_empty_list_and_cannot_guess_student_ids(): void
    {
        [$user, $guardian] = $this->guardian();
        $student = $this->student();
        Sanctum::actingAs($user);

        $this->getJson('/api/guardian/students')->assertOk()->assertJsonPath('total', 0)->assertJsonPath('data', []);
        $this->getJson("/api/guardian/students/{$student->id}")->assertForbidden();
        $this->getJson("/api/guardian/students/{$student->id}/enrollments")->assertForbidden();
        $this->assertDatabaseHas('guardians', ['id' => $guardian->id]);
    }

    public function test_guardian_sees_linked_student_and_only_that_students_enrollments(): void
    {
        [$user, $guardian] = $this->guardian();
        $linkedStudent = $this->student();
        $otherStudent = $this->student();
        $this->link($guardian, $linkedStudent);
        [, $otherGuardian] = $this->guardian();
        $this->link($otherGuardian, $otherStudent);
        $context = $this->context();
        $linkedEnrollment = $this->enrollment($context, $linkedStudent);
        $otherEnrollment = $this->enrollment($context, $otherStudent);
        Sanctum::actingAs($user);

        $students = $this->getJson('/api/guardian/students')->assertOk();
        $this->assertSame([$linkedStudent->id], array_column($students->json('data'), 'id'));
        $this->getJson("/api/guardian/students/{$linkedStudent->id}")->assertOk()
            ->assertJsonPath('data.id', $linkedStudent->id)
            ->assertJsonPath('data.pivot.guardian_id', $guardian->id);
        $this->getJson("/api/guardian/students/{$linkedStudent->id}/enrollments")->assertOk()
            ->assertJsonFragment(['id' => $linkedEnrollment])
            ->assertJsonMissing(['id' => $otherEnrollment]);
        $this->getJson("/api/guardian/students/{$otherStudent->id}/enrollments")->assertForbidden();
    }

    public function test_nested_grade_access_and_enrollment_filter_are_scoped_to_linked_student(): void
    {
        [$user, $guardian] = $this->guardian();
        $linkedStudent = $this->student();
        $otherStudent = $this->student();
        $this->link($guardian, $linkedStudent);
        $context = $this->context();
        $linkedEnrollment = $this->enrollment($context, $linkedStudent);
        $otherEnrollment = $this->enrollment($context, $otherStudent);
        $assessment = $this->assessment($context);
        $linkedGrade = Grade::create([
            'enrollment_id' => $linkedEnrollment, 'assessment_id' => $assessment->id,
            'class_id' => $context['class'], 'status' => 'GRADED', 'score' => 17,
        ]);
        $otherGrade = Grade::create([
            'enrollment_id' => $otherEnrollment, 'assessment_id' => $assessment->id,
            'class_id' => $context['class'], 'status' => 'GRADED', 'score' => 9,
        ]);
        Sanctum::actingAs($user);

        $grades = $this->getJson("/api/guardian/students/{$linkedStudent->id}/grades")->assertOk();
        $this->assertSame([$linkedGrade->id], array_column($grades->json('data'), 'id'));
        $this->getJson("/api/guardian/students/{$linkedStudent->id}/grades?enrollment_id={$linkedEnrollment}")
            ->assertOk()->assertJsonFragment(['id' => $linkedGrade->id]);
        $this->getJson("/api/guardian/students/{$linkedStudent->id}/grades?enrollment_id={$otherEnrollment}")->assertForbidden();
        $this->getJson("/api/guardian/students/{$otherStudent->id}/grades")->assertForbidden();
        $this->assertDatabaseHas('grades', ['id' => $otherGrade->id]);
    }

    public function test_guardian_sees_only_official_results_for_linked_students_and_completed_deliberations(): void
    {
        [$user, $guardian] = $this->guardian();
        $linkedStudent = $this->student();
        $otherStudent = $this->student();
        $this->link($guardian, $linkedStudent);
        $context = $this->context();
        $linkedEnrollment = $this->enrollment($context, $linkedStudent);
        $otherEnrollment = $this->enrollment($context, $otherStudent);
        $admin = $this->user(User::ROLE_ADMIN);
        $completed = $this->deliberation($context, $admin, 'COMPLETED');
        $draftContext = $this->context();
        $draftEnrollment = $this->enrollment($draftContext, $linkedStudent);
        $draft = $this->deliberation($draftContext, $admin, 'DRAFT');

        $officialId = $this->deliberationResult($completed, $linkedEnrollment);
        $this->deliberationResult($completed, $otherEnrollment);
        $pendingId = $this->deliberationResult($completed, $linkedEnrollment, [
            'submitted_by' => $this->user(User::ROLE_TEACHER)->id,
            'class_subject_id' => $context['classSubject'], 'decision' => null,
            'status' => 'PENDING', 'validated_by' => null, 'validated_at' => null,
        ]);
        $draftId = $this->deliberationResult($draft, $draftEnrollment);
        Sanctum::actingAs($user);

        $this->getJson("/api/guardian/students/{$linkedStudent->id}/deliberation-results")->assertOk();
        $response = $this->getJson("/api/guardian/students/{$linkedStudent->id}/deliberation-results");
        $this->assertSame([$officialId], array_column($response->json('data'), 'id'));
        $this->getJson("/api/guardian/students/{$otherStudent->id}/deliberation-results")->assertForbidden();
        $this->assertDatabaseHas('deliberations', ['id' => $draft->id]);
        $this->assertDatabaseHas('deliberation_results', ['id' => $pendingId]);
        $this->assertDatabaseHas('deliberation_results', ['id' => $draftId]);
    }

    public function test_guardian_can_view_only_published_report_cards_for_the_nested_student(): void
    {
        [$user, $guardian] = $this->guardian();
        $linkedStudent = $this->student();
        $otherStudent = $this->student();
        $this->link($guardian, $linkedStudent);
        $context = $this->context();
        $linkedEnrollment = $this->enrollment($context, $linkedStudent);
        $otherEnrollment = $this->enrollment($context, $otherStudent);
        $draft = ReportCard::create(['enrollment_id' => $linkedEnrollment, 'academic_period_id' => $context['period']]);
        $publishedForOther = ReportCard::create([
            'enrollment_id' => $otherEnrollment, 'academic_period_id' => $context['period'],
            'status' => 'PUBLISHED', 'published_by' => $this->user(User::ROLE_ADMIN)->id, 'published_at' => now(),
        ]);
        $period2 = DB::table('academic_periods')->insertGetId([
            'academic_year_id' => $context['year'], 'name' => 'Second Term', 'start_date' => '2027-01-01',
            'end_date' => '2027-06-30', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $published = ReportCard::create([
            'enrollment_id' => $linkedEnrollment, 'academic_period_id' => $period2,
            'status' => 'PUBLISHED', 'published_by' => $this->user(User::ROLE_ADMIN)->id, 'published_at' => now(),
        ]);
        $item = ReportCardItem::create([
            'report_card_id' => $published->id, 'subject_id' => $context['subject'],
            'subject_name' => 'Subject', 'coefficient' => 2, 'average' => 15,
        ]);
        Sanctum::actingAs($user);

        $cards = $this->getJson("/api/guardian/students/{$linkedStudent->id}/report-cards")->assertOk();
        $this->assertSame([$published->id], array_column($cards->json('data'), 'id'));
        $this->getJson("/api/guardian/students/{$linkedStudent->id}/report-cards/{$published->id}")
            ->assertOk()->assertJsonPath('data.id', $published->id)->assertJsonFragment(['id' => $item->id]);
        $this->getJson("/api/guardian/students/{$linkedStudent->id}/report-cards/{$draft->id}")->assertForbidden();
        $this->getJson("/api/guardian/students/{$linkedStudent->id}/report-cards/{$publishedForOther->id}")->assertForbidden();
        $this->getJson("/api/guardian/students/{$otherStudent->id}/report-cards")->assertForbidden();
    }

    public function test_guardian_portal_preserves_existing_admin_teacher_and_student_permissions(): void
    {
        Sanctum::actingAs($this->user(User::ROLE_ADMIN));
        $this->getJson('/api/guardians')->assertOk();
        $this->getJson('/api/students')->assertOk();

        Sanctum::actingAs($this->user(User::ROLE_TEACHER));
        $this->getJson('/api/guardians')->assertForbidden();
        $this->getJson('/api/guardian/students')->assertForbidden();

        [$studentUser, $student] = [$this->user(User::ROLE_STUDENT), null];
        $student = Student::create([
            'first_name' => 'Portal', 'last_name' => 'Student', 'date_of_birth' => '2010-01-01',
            'gender' => 'Male', 'place_of_birth' => 'Cotonou', 'address' => 'Test',
        ]);
        $student->user_id = $studentUser->id;
        $student->save();
        Sanctum::actingAs($studentUser);
        $this->getJson('/api/student/profile')->assertOk()->assertJsonPath('data.id', $student->id);
        $this->getJson('/api/guardian/students')->assertForbidden();
        $this->getJson('/api/guardians')->assertForbidden();
    }
}
