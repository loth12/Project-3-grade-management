<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\GradeValidation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GradeValidationTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'ADMIN'): User
    {
        return User::create([
            'name' => fake()->name(),
            'email' => Str::uuid() . '@example.com',
            'password' => 'Password123!',
            'role' => $role,
            'account_status' => User::STATUS_APPROVED,
            'is_active' => true,
        ]);
    }

    private function createAssessment(): Assessment
    {
        $suffix = Str::uuid();

        $academicYearId = DB::table('academic_years')->insertGetId([
            'name' => 'Academic Year ' . $suffix,
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $educationLevelId = DB::table('education_levels')->insertGetId([
            'name' => 'Level ' . $suffix,
            'code' => 'LVL-' . Str::upper(Str::random(8)),
            'description' => 'Test education level.',
            'display_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classId = DB::table('classes')->insertGetId([
            'education_level_id' => $educationLevelId,
            'education_program_id' => null,
            'specialization_id' => null,
            'academic_year_id' => $academicYearId,
            'section' => 'A',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $subjectId = DB::table('subjects')->insertGetId([
            'name' => 'Subject ' . $suffix,
            'code' => 'SUB-' . Str::upper(Str::random(8)),
            'description' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classSubjectId = DB::table('class_subjects')->insertGetId([
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'coefficient' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $academicPeriodId = DB::table('academic_periods')->insertGetId([
            'academic_year_id' => $academicYearId,
            'name' => 'First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-31',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $gradingScaleId = DB::table('grading_scales')->insertGetId([
            'name' => 'Scale ' . $suffix,
            'minimum_score' => 0,
            'maximum_score' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assessmentTypeId = DB::table('assessment_types')->insertGetId([
            'name' => 'Type ' . $suffix,
            'description' => 'Test assessment type.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Assessment::create([
            'title' => 'Test Assessment',
            'class_subject_id' => $classSubjectId,
            'class_id' => $classId,
            'academic_year_id' => $academicYearId,
            'academic_period_id' => $academicPeriodId,
            'grading_scale_id' => $gradingScaleId,
            'assessment_type_id' => $assessmentTypeId,
            'description' => 'Test assessment.',
            'assessment_date' => '2026-10-15',
            'max_score' => 20,
            'weight' => 1,
        ]);
    }

    private function createGradeValidation(
        Assessment $assessment,
        User $submitter,
        string $status = 'PENDING',
        ?User $reviewer = null
    ): GradeValidation {
        return GradeValidation::create([
            'assessment_id' => $assessment->id,
            'submitted_by' => $submitter->id,
            'validated_by' => $reviewer?->id,
            'status' => $status,
            'comments' => 'Initial submission.',
            'validated_at' => $reviewer ? now() : null,
        ]);
    }


    public function test_unauthenticated_user_cannot_access_grade_validations(): void
    {
        $this->getJson('/api/grade-validations')
            ->assertUnauthorized();
    }

    public function test_non_admin_user_cannot_access_grade_validations(): void
    {
        Sanctum::actingAs($this->createUser('TEACHER'));

        $this->getJson('/api/grade-validations')
            ->assertForbidden();

        $this->postJson('/api/grade-validations', [])
            ->assertForbidden();
    }

    public function test_admin_can_list_grade_validations(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        $assessment = $this->createAssessment();
        $validation = $this->createGradeValidation($assessment, $admin);

        $this->getJson('/api/grade-validations')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $validation->id,
                'status' => 'PENDING',
            ]);
    }

    public function test_admin_can_submit_grades_for_validation(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        $assessment = $this->createAssessment();

        $this->postJson('/api/grade-validations', [
            'assessment_id' => $assessment->id,
            'comments' => 'Grades are ready for review.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.assessment_id', $assessment->id)
           ->assertJsonPath('data.submitted_by.id', $admin->id)
            ->assertJsonPath('data.status', 'PENDING')
            ->assertJsonPath('data.validated_by', null)
            ->assertJsonPath('data.validated_at', null);
    }

    public function test_admin_can_view_a_grade_validation(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        $assessment = $this->createAssessment();
        $validation = $this->createGradeValidation($assessment, $admin);

        $this->getJson("/api/grade-validations/{$validation->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $validation->id)
            ->assertJsonPath('data.assessment_id', $assessment->id)
            ->assertJsonPath('data.status', 'PENDING');
    }

    public function test_admin_can_approve_a_pending_grade_validation(): void
    {
        $submitter = $this->createUser();
        $admin = $this->createUser();

        Sanctum::actingAs($admin);

        $assessment = $this->createAssessment();
        $validation = $this->createGradeValidation($assessment, $submitter);

        $this->putJson("/api/grade-validations/{$validation->id}", [
            'status' => 'APPROVED',
            'comments' => 'Grades approved.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'APPROVED')
            ->assertJsonPath('data.validated_by.id', $admin->id)
            ->assertJsonPath('data.comments', 'Grades approved.');

        $this->assertDatabaseHas('grade_validations', [
            'id' => $validation->id,
            'status' => 'APPROVED',
            'validated_by' => $admin->id,
        ]);

        $this->assertNotNull($validation->fresh()->validated_at);
    }

    public function test_admin_can_reject_a_pending_grade_validation(): void
    {
        $submitter = $this->createUser();
        $admin = $this->createUser();

        Sanctum::actingAs($admin);

        $assessment = $this->createAssessment();
        $validation = $this->createGradeValidation($assessment, $submitter);

        $this->putJson("/api/grade-validations/{$validation->id}", [
            'status' => 'REJECTED',
            'comments' => 'Please correct the submitted grades.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'REJECTED')
           ->assertJsonPath('data.validated_by.id', $admin->id);

        $this->assertDatabaseHas('grade_validations', [
            'id' => $validation->id,
            'status' => 'REJECTED',
            'validated_by' => $admin->id,
        ]);
    }

    public function test_admin_cannot_review_their_own_submission(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        $assessment = $this->createAssessment();
        $validation = $this->createGradeValidation($assessment, $admin);

        $this->putJson("/api/grade-validations/{$validation->id}", [
            'status' => 'APPROVED',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_admin_cannot_review_an_already_processed_submission(): void
    {
        $submitter = $this->createUser();
        $reviewer = $this->createUser();
        $admin = $this->createUser();

        Sanctum::actingAs($admin);

        $assessment = $this->createAssessment();

        $validation = $this->createGradeValidation(
            $assessment,
            $submitter,
            'APPROVED',
            $reviewer
        );

        $this->putJson("/api/grade-validations/{$validation->id}", [
            'status' => 'REJECTED',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_assessment_cannot_have_two_pending_validations(): void
    {
        $submitter = $this->createUser();
        $admin = $this->createUser();

        Sanctum::actingAs($admin);

        $assessment = $this->createAssessment();

        $this->createGradeValidation($assessment, $submitter);

        $this->postJson('/api/grade-validations', [
            'assessment_id' => $assessment->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('assessment_id');
    }



}
