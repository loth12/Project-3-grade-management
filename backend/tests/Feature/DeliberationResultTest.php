<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\Deliberation;
use App\Models\DeliberationResult;
use App\Models\EducationLevel;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeliberationResultTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_users_cannot_list_deliberation_results(): void
    {
        $this->getJson('/api/deliberation-results')
            ->assertUnauthorized();
    }

    public function test_non_admin_and_non_teacher_users_cannot_list_results(): void
    {
        Sanctum::actingAs($this->createUser('STUDENT'));

        $this->getJson('/api/deliberation-results')
            ->assertForbidden();
    }

    public function test_admin_can_list_deliberation_results(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->createOfficialResult();

        $this->getJson('/api/deliberation-results')
            ->assertOk();
    }

    public function test_teacher_can_list_own_proposals(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);

        $this->submitProposal($context);

        $this->getJson('/api/deliberation-results')
            ->assertOk();
    }

    public function test_teacher_cannot_list_another_teachers_proposals(): void
    {
        $first = $this->createTeacherContext();

        $second = $this->createTeacherContext(
            $first['period'],
            $first['schoolClass'],
            $first['enrollment'],
            $first['deliberation']
        );

        // The second teacher must submit their own proposal.
        Sanctum::actingAs($second['teacherUser']);

        $this->submitProposal($second);

        // The first teacher must not see the second teacher's proposal.
        Sanctum::actingAs($first['teacherUser']);

        $response = $this->getJson('/api/deliberation-results')
            ->assertOk();

        $this->assertCount(
            0,
            $response->json('deliberation_results.data')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Creating proposals and official results
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_users_cannot_create_results(): void
    {
        $this->postJson('/api/deliberation-results', [])
            ->assertUnauthorized();
    }

    public function test_student_cannot_create_a_deliberation_result(): void
    {
        Sanctum::actingAs($this->createUser('STUDENT'));

        $this->postJson('/api/deliberation-results', [])
            ->assertForbidden();
    }

    public function test_teacher_can_submit_a_subject_proposal(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);

        $response = $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $context['classSubjectId'],
            'comments' => 'Proposal submitted for review.',
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('deliberation_results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $context['classSubjectId'],
            'submitted_by' => $context['teacherUser']->id,
            'average' => 15.00,
            'decision' => null,
            'status' => 'PENDING',
            'validated_by' => null,
            'validated_at' => null,
        ]);
    }

    public function test_teacher_cannot_supply_the_proposal_average(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $context['classSubjectId'],
            'average' => 18,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['average']);
    }

    public function test_teacher_cannot_supply_the_proposal_decision(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $context['classSubjectId'],
            'decision' => 'PASSED',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['decision']);
    }

    public function test_admin_cannot_supply_a_class_subject_when_creating_official_result(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $context['classSubjectId'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['class_subject_id']);
    }

    public function test_teacher_cannot_submit_a_proposal_without_a_teacher_profile(): void
    {
        $context = $this->createTeacherContext();

        $unlinkedTeacher = $this->createUser('TEACHER');

        Sanctum::actingAs($unlinkedTeacher);

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $context['classSubjectId'],
        ])
            ->assertForbidden();

        $this->postJson('/api/deliberation-results', [])
            ->assertForbidden();
    }

    public function test_teacher_cannot_submit_for_an_enrollment_in_another_class(): void
    {
        $context = $this->createTeacherContext();

        $otherYear = $this->createAcademicYear('2027-2028');
        $otherClass = $this->createSchoolClass($otherYear);
        $otherStudent = $this->createStudent();

        $otherEnrollment = $this->createEnrollment(
            $otherStudent,
            $otherYear,
            $otherClass
        );

        Sanctum::actingAs($context['teacherUser']);

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $otherEnrollment->id,
            'class_subject_id' => $context['classSubjectId'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['enrollment_id']);
    }

   public function test_teacher_cannot_submit_for_a_subject_from_another_class(): void
    {
        $context = $this->createTeacherContext();

        $otherClass = $this->createSchoolClass(
            $context['schoolClass']->academicYear
        );

        $otherClassSubjectId = $this->createClassSubject($otherClass->id);

        Sanctum::actingAs($context['teacherUser']);

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $otherClassSubjectId,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['class_subject_id']);
    }

   public function test_teacher_cannot_submit_for_a_subject_they_do_not_teach(): void
    {
        $context = $this->createTeacherContext();

        $unassignedTeacher = $this->createUser('TEACHER');

        $this->createTeacherProfile($unassignedTeacher);

        Sanctum::actingAs($unassignedTeacher);

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $context['classSubjectId'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['class_subject_id']);
    }

    public function test_teacher_cannot_submit_duplicate_proposals_for_the_same_subject(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);

        $this->submitProposal($context);

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $context['classSubjectId'],
        ])
            ->assertUnprocessable();
    }

    public function test_teacher_cannot_submit_proposal_for_completed_deliberation(): void
    {
        $context = $this->createTeacherContext();

        $context['deliberation']->update([
            'status' => 'COMPLETED',
        ]);

        Sanctum::actingAs($context['teacherUser']);

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $context['classSubjectId'],
        ])
            ->assertUnprocessable();
    }

    public function test_proposal_requires_assessment_grades_to_calculate_average(): void
    {
        $context = $this->createTeacherContext();

        DB::table('grades')
            ->where('enrollment_id', $context['enrollment']->id)
            ->delete();

        Sanctum::actingAs($context['teacherUser']);

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $context['classSubjectId'],
        ])
            ->assertUnprocessable();
    }

    public function test_absent_grade_must_be_resolved_before_proposal_submission(): void
    {
        $context = $this->createTeacherContext();

        DB::table('grades')
            ->where('enrollment_id', $context['enrollment']->id)
            ->update([
                'status' => 'ABSENT',
                'score' => null,
            ]);

        Sanctum::actingAs($context['teacherUser']);

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $context['classSubjectId'],
        ])
            ->assertUnprocessable();
    }

    public function test_proposal_cannot_be_calculated_when_all_grades_are_excused_or_exempted(): void
    {
        $context = $this->createTeacherContext();

        // Create a second assessment and grade for the same enrollment and subject.
       $this->createAssessmentAndGrade(
            $context['classSubjectId'],
            $context['schoolClass'],
            $context['schoolClass']->academicYear,
            $context['period'],
            $context['enrollment']
        );

        $grades = DB::table('grades')
            ->where('enrollment_id', $context['enrollment']->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $grades);

        DB::table('grades')
            ->where('id', $grades[0]->id)
            ->update([
                'score' => null,
                'status' => 'EXCUSED',
            ]);

        DB::table('grades')
            ->where('id', $grades[1]->id)
            ->update([
                'score' => null,
                'status' => 'EXEMPTED',
            ]);

        Sanctum::actingAs($context['teacherUser']);

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $context['classSubjectId'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['deliberation_result']);
    }

    public function test_admin_cannot_create_official_result_while_proposals_are_pending(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
        ])
            ->assertUnprocessable();
    }

    /*
    |--------------------------------------------------------------------------
    | Showing results
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_users_cannot_show_a_result(): void
    {
        $result = $this->createOfficialResult();

        $this->getJson("/api/deliberation-results/{$result->id}")
            ->assertUnauthorized();
    }

    public function test_admin_can_show_an_official_result(): void
    {
        Sanctum::actingAs($this->createUser());

        $result = $this->createOfficialResult();

        $this->getJson("/api/deliberation-results/{$result->id}")
            ->assertOk();
    }

    public function test_teacher_can_show_own_proposal(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);

        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();

        $this->getJson("/api/deliberation-results/{$result->id}")
            ->assertOk();
    }

    public function test_teacher_cannot_show_another_teachers_proposal(): void
    {
        $first = $this->createTeacherContext();

        Sanctum::actingAs($first['teacherUser']);
        $this->submitProposal($first);

        $result = DeliberationResult::query()->firstOrFail();

        $secondTeacher = $this->createUser('TEACHER');

        Sanctum::actingAs($secondTeacher);

        $this->getJson("/api/deliberation-results/{$result->id}")
            ->assertForbidden();
    }

    public function test_student_cannot_show_a_result(): void
    {
        $result = $this->createOfficialResult();

        Sanctum::actingAs($this->createUser('STUDENT'));

        $this->getJson("/api/deliberation-results/{$result->id}")
            ->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Reviewing proposals
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_users_cannot_review_proposals(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();

        // Remove the authenticated user from Sanctum's guard.
        app('auth')->forgetGuards();

        $this->patchJson("/api/deliberation-results/{$result->id}", [
            'status' => 'ACCEPTED',
            'average' => 15,
        ])
            ->assertUnauthorized();
    }

    public function test_teacher_can_update_comments_on_own_pending_proposal(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();

        $this->patchJson("/api/deliberation-results/{$result->id}", [
            'comments' => 'Updated teacher comment.',
        ])
            ->assertOk();

        $this->assertDatabaseHas('deliberation_results', [
            'id' => $result->id,
            'comments' => 'Updated teacher comment.',
            'status' => 'PENDING',
        ]);
    }

    public function test_teacher_cannot_change_proposal_status(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();

        $this->patchJson("/api/deliberation-results/{$result->id}", [
            'status' => 'ACCEPTED',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_admin_can_accept_a_pending_proposal(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();
        $admin = $this->createUser();

        Sanctum::actingAs($admin);

        $this->patchJson("/api/deliberation-results/{$result->id}", [
            'status' => 'ACCEPTED',
            'average' => 16,
        ])
            ->assertOk();

        $this->assertDatabaseHas('deliberation_results', [
            'id' => $result->id,
            'status' => 'ACCEPTED',
            'average' => 16.00,
            'validated_by' => $admin->id,
        ]);
    }

    public function test_admin_can_reject_a_pending_proposal(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();
        $admin = $this->createUser();

        Sanctum::actingAs($admin);

        $this->patchJson("/api/deliberation-results/{$result->id}", [
            'status' => 'REJECTED',
        ])
            ->assertOk();

        $this->assertDatabaseHas('deliberation_results', [
            'id' => $result->id,
            'status' => 'REJECTED',
            'validated_by' => $admin->id,
        ]);
    }

    public function test_admin_can_accept_proposal_without_replacing_its_average(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();
        $originalAverage = (float) $result->average;

        $admin = $this->createUser();

        Sanctum::actingAs($admin);

        $this->patchJson("/api/deliberation-results/{$result->id}", [
            'status' => 'ACCEPTED',
        ])
            ->assertOk();

        $this->assertDatabaseHas('deliberation_results', [
            'id' => $result->id,
            'status' => 'ACCEPTED',
            'validated_by' => $admin->id,
        ]);

        $this->assertEquals(
            $originalAverage,
            (float) $result->fresh()->average
        );
    }

    public function test_admin_cannot_set_an_average_above_twenty(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();

        Sanctum::actingAs($this->createUser());

        $this->patchJson("/api/deliberation-results/{$result->id}", [
            'status' => 'ACCEPTED',
            'average' => 21,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['average']);
    }

    public function test_admin_cannot_set_a_negative_average(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();

        Sanctum::actingAs($this->createUser());

        $this->patchJson("/api/deliberation-results/{$result->id}", [
            'status' => 'ACCEPTED',
            'average' => -1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['average']);
    }

    public function test_admin_cannot_review_a_proposal_twice(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();

        Sanctum::actingAs($this->createUser());

        $this->patchJson("/api/deliberation-results/{$result->id}", [
            'status' => 'REJECTED',
        ])->assertOk();

        $this->patchJson("/api/deliberation-results/{$result->id}", [
            'status' => 'ACCEPTED',
            'average' => 15,
        ])
            ->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Creating official results
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_create_official_result_after_accepting_all_proposals(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $proposal = DeliberationResult::query()->firstOrFail();

        $admin = $this->createUser();

        Sanctum::actingAs($admin);

        $this->patchJson("/api/deliberation-results/{$proposal->id}", [
            'status' => 'ACCEPTED',
            'average' => 15,
        ])->assertOk();

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
        ])
            ->assertCreated();

        $this->assertDatabaseHas('deliberation_results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'average' => 15.00,
            'decision' => 'PASSED',
            'status' => 'APPROVED',
            'submitted_by' => null,
            'class_subject_id' => null,
            'validated_by' => $admin->id,
        ]);
    }

    public function test_admin_cannot_create_official_result_without_accepted_proposals(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
        ])
            ->assertUnprocessable();
    }

    public function test_admin_cannot_create_duplicate_official_results(): void
    {
        $result = $this->createOfficialResult();

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $result->deliberation_id,
            'enrollment_id' => $result->enrollment_id,
        ])
            ->assertUnprocessable();
    }

    /*
    |--------------------------------------------------------------------------
    | Deleting results
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_users_cannot_delete_results(): void
    {
        $result = $this->createOfficialResult();

        $this->deleteJson("/api/deliberation-results/{$result->id}")
            ->assertUnauthorized();
    }

    public function test_teacher_cannot_delete_a_proposal(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();

        $this->deleteJson("/api/deliberation-results/{$result->id}")
            ->assertForbidden();
    }

    public function test_admin_can_delete_a_pending_proposal_during_draft_deliberation(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();

        Sanctum::actingAs($this->createUser());

        $this->deleteJson("/api/deliberation-results/{$result->id}")
            ->assertOk();

        $this->assertDatabaseMissing('deliberation_results', [
            'id' => $result->id,
        ]);
    }

    public function test_admin_cannot_delete_an_official_result(): void
    {
        $result = $this->createOfficialResult();

        Sanctum::actingAs($this->createUser());

        $this->deleteJson("/api/deliberation-results/{$result->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('deliberation_results', [
            'id' => $result->id,
        ]);
    }

    public function test_admin_cannot_delete_an_accepted_proposal(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();

        Sanctum::actingAs($this->createUser());

        $this->patchJson("/api/deliberation-results/{$result->id}", [
            'status' => 'ACCEPTED',
            'average' => 15,
        ])->assertOk();

        $this->deleteJson("/api/deliberation-results/{$result->id}")
            ->assertStatus(409);
    }

    public function test_admin_cannot_delete_a_proposal_after_deliberation_is_completed(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();

        $context['deliberation']->update([
            'status' => 'COMPLETED',
        ]);

        Sanctum::actingAs($this->createUser());

        $this->deleteJson("/api/deliberation-results/{$result->id}")
            ->assertStatus(409);
    }

    /*
    |--------------------------------------------------------------------------
    | Model relationships
    |--------------------------------------------------------------------------
    */

    public function test_result_belongs_to_a_deliberation(): void
    {
        $result = $this->createOfficialResult();

        $this->assertInstanceOf(
            Deliberation::class,
            $result->deliberation
        );
    }

    public function test_result_belongs_to_an_enrollment(): void
    {
        $result = $this->createOfficialResult();

        $this->assertInstanceOf(
            Enrollment::class,
            $result->enrollment
        );
    }

    public function test_result_belongs_to_a_validator(): void
    {
        $result = $this->createOfficialResult();

        $this->assertInstanceOf(
            User::class,
            $result->validator
        );
    }

    public function test_proposal_belongs_to_a_submitter(): void
    {
        $context = $this->createTeacherContext();

        Sanctum::actingAs($context['teacherUser']);
        $this->submitProposal($context);

        $result = DeliberationResult::query()->firstOrFail();

        $this->assertInstanceOf(
            User::class,
            $result->submitter
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Test helpers
    |--------------------------------------------------------------------------
    */

    private function createUser(string $role = 'ADMIN'): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => Str::uuid() . '@example.com',
            'password' => 'Password123!',
            'role' => $role,
            'account_status' => 'APPROVED',
            'is_active' => true,
        ]);
    }

    private function createStudent(): Student
    {
        return Student::create([
            'first_name' => 'Test',
            'last_name' => 'Student',
            'date_of_birth' => '2010-05-15',
            'gender' => 'Male',
            'place_of_birth' => 'Porto-Novo',
            'address' => 'Test address',
            'phone_number' => '90000000',
        ]);
    }

    private function createAcademicYear(
        string $name = '2026-2027'
    ): AcademicYear {
        return AcademicYear::create([
            'name' => $name . '-' . Str::random(5),
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_active' => false,
        ]);
    }

    private function createAcademicPeriod(
        AcademicYear $year
    ): AcademicPeriod {
        return AcademicPeriod::create([
            'academic_year_id' => $year->id,
            'name' => 'First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-20',
        ]);
    }

    private function createSchoolClass(
        AcademicYear $year
    ): SchoolClass {
        $level = EducationLevel::create([
            'name' => 'Secondary ' . Str::random(5),
            'code' => Str::upper(Str::random(8)),
            'description' => 'Test education level.',
            'display_order' => 1,
        ]);

        return SchoolClass::create([
            'education_level_id' => $level->id,
            'education_program_id' => null,
            'specialization_id' => null,
            'academic_year_id' => $year->id,
            'section' => Str::upper(Str::random(4)),
        ]);
    }

    private function createEnrollment(
        Student $student,
        AcademicYear $year,
        SchoolClass $schoolClass
    ): Enrollment {
        return Enrollment::create([
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $year->id,
            'student_matricule' => 'MAT-' . Str::upper(Str::random(8)),
            'enrollment_date' => '2026-09-15',
            'enrollment_type' => 'NEW',
            'status' => 'ACTIVE',
        ])->refresh();
    }

    private function createClassSubject(int $classId): int
    {
        $subjectId = DB::table('subjects')->insertGetId([
            'name' => 'Mathematics ' . Str::random(5),
            'code' => Str::upper(Str::random(8)),
            'description' => 'Test subject.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('class_subjects')->insertGetId([
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'coefficient' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createTeacherProfile(User $user): int
    {
        return DB::table('teachers')->insertGetId([
            'user_id' => $user->id,
            'first_name' => 'Test',
            'last_name' => 'Teacher',
            'phone_number' => '91000000',
            'email' => $user->email,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createAssessmentAndGrade(
        int $classSubjectId,
        SchoolClass $schoolClass,
        AcademicYear $year,
        AcademicPeriod $period,
        Enrollment $enrollment,
        float $score = 75
    ): void {
        $gradingScaleId = DB::table('grading_scales')->insertGetId([
            'name' => 'Test Scale ' . Str::random(8),
            'minimum_score' => 0,
            'maximum_score' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assessmentTypeId = DB::table('assessment_types')->insertGetId([
            'name' => 'Test Type ' . Str::random(8),
            'description' => 'Test assessment type.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assessmentId = DB::table('assessments')->insertGetId([
            'title' => 'Test Assessment',
            'class_subject_id' => $classSubjectId,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $year->id,
            'academic_period_id' => $period->id,
            'grading_scale_id' => $gradingScaleId,
            'assessment_type_id' => $assessmentTypeId,
            'description' => null,
            'assessment_date' => '2026-10-15',
            'max_score' => 100,
            'weight' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('grades')->insert([
            'enrollment_id' => $enrollment->id,
            'assessment_id' => $assessmentId,
            'class_id' => $schoolClass->id,
            'score' => $score,
            'status' => 'GRADED',
            'comments' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createTeacherContext(
        ?AcademicPeriod $period = null,
        ?SchoolClass $schoolClass = null,
        ?Enrollment $enrollment = null,
        ?Deliberation $deliberation = null,
        ?int $existingClassSubjectId = null
    ): array {
        if (!$period || !$schoolClass) {
            $year = $this->createAcademicYear();
            $period ??= $this->createAcademicPeriod($year);
            $schoolClass ??= $this->createSchoolClass($year);
        } else {
            $year = $schoolClass->academicYear;
        }

        $enrollment ??= $this->createEnrollment(
            $this->createStudent(),
            $year,
            $schoolClass
        );

        $deliberation ??= Deliberation::create([
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'conducted_by' => $this->createUser()->id,
            'deliberation_date' => '2026-10-15',
            'status' => 'DRAFT',
            'comments' => null,
        ]);

        $teacherUser = $this->createUser('TEACHER');
        $teacherId = $this->createTeacherProfile($teacherUser);

        $classSubjectId = $existingClassSubjectId
            ?? $this->createClassSubject($schoolClass->id);

        DB::table('teacher_assignments')->insert([
            'teacher_id' => $teacherId,
            'class_subject_id' => $classSubjectId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!$existingClassSubjectId) {
            $this->createAssessmentAndGrade(
                $classSubjectId,
                $schoolClass,
                $year,
                $period,
                $enrollment
            );
        }

        return [
            'teacherUser' => $teacherUser,
            'teacherId' => $teacherId,
            'period' => $period,
            'schoolClass' => $schoolClass,
            'enrollment' => $enrollment,
            'deliberation' => $deliberation,
            'classSubjectId' => $classSubjectId,
        ];
    }

    private function submitProposal(array $context): void
    {
        $this->postJson('/api/deliberation-results', [
            'deliberation_id' => $context['deliberation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'class_subject_id' => $context['classSubjectId'],
        ])->assertCreated();
    }

    private function createOfficialResult(): DeliberationResult
    {
        $year = $this->createAcademicYear();
        $period = $this->createAcademicPeriod($year);
        $schoolClass = $this->createSchoolClass($year);

        $student = $this->createStudent();

        $enrollment = $this->createEnrollment(
            $student,
            $year,
            $schoolClass
        );

        $admin = $this->createUser();

        $deliberation = Deliberation::create([
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'conducted_by' => $admin->id,
            'deliberation_date' => '2026-10-15',
            'status' => 'DRAFT',
            'comments' => null,
        ]);

        $reviewer = $this->createUser();

        $resultId = DB::table('deliberation_results')->insertGetId([
            'deliberation_id' => $deliberation->id,
            'enrollment_id' => $enrollment->id,
            'class_subject_id' => null,
            'average' => 14.50,
            'decision' => 'PASSED',
            'comments' => null,
            'submitted_by' => null,
            'status' => 'APPROVED',
            'validated_by' => $reviewer->id,
            'validated_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DeliberationResult::findOrFail($resultId);
    }
}
