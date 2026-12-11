<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentType;
use App\Models\Grade;
use App\Models\GradeValidation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssessmentTest extends TestCase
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

    private function createAssessmentContext(): array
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

        $academicPeriodId = DB::table('academic_periods')->insertGetId([
            'academic_year_id' => $academicYearId,
            'name' => 'First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-31',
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

        return [
            'academicYearId' => $academicYearId,
            'classId' => $classId,
            'academicPeriodId' => $academicPeriodId,
            'classSubjectId' => $classSubjectId,
            'gradingScaleId' => $gradingScaleId,
            'assessmentTypeId' => $assessmentTypeId,
        ];
    }

    private function createAssessment(array $context): Assessment
    {
        return Assessment::create([
            'title' => 'Test Assessment',
            'class_subject_id' => $context['classSubjectId'],
            'class_id' => $context['classId'],
            'academic_year_id' => $context['academicYearId'],
            'academic_period_id' => $context['academicPeriodId'],
            'grading_scale_id' => $context['gradingScaleId'],
            'assessment_type_id' => $context['assessmentTypeId'],
            'description' => 'Assessment created for feature testing.',
            'assessment_date' => '2026-10-15',
            'max_score' => 20,
            'weight' => 1,
        ]);
    }

    private function validAssessmentPayload(array $context, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Mathematics Examination',
            'class_subject_id' => $context['classSubjectId'],
            'class_id' => $context['classId'],
            'academic_year_id' => $context['academicYearId'],
            'academic_period_id' => $context['academicPeriodId'],
            'grading_scale_id' => $context['gradingScaleId'],
            'assessment_type_id' => $context['assessmentTypeId'],
            'description' => 'Mathematics assessment.',
            'assessment_date' => '2026-10-20',
            'max_score' => 20,
            'weight' => 1,
        ], $overrides);
    }

    private function createEnrollment(array $context): int
    {
        $suffix = Str::uuid();
       $studentId = DB::table('students')->insertGetId([
            'first_name' => 'Test',
            'last_name' => 'Student',
            'date_of_birth' => '2010-01-01',
            'place_of_birth' => 'Porto-Novo',
            'gender' => 'Male',
            'address' => 'Test Street',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('enrollments')->insertGetId([
            'student_id' => $studentId,
            'class_id' => $context['classId'],
            'academic_year_id' => $context['academicYearId'],
            'student_matricule' => 'MAT-' . $suffix,
            'enrollment_date' => '2026-09-01',
            'ended_at' => null,
            'enrollment_type' => 'NEW',
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_unauthenticated_user_cannot_access_assessments(): void
    {
        $this->getJson('/api/assessments')
            ->assertUnauthorized();
    }

    public function test_non_admin_user_cannot_manage_assessments(): void
    {
        Sanctum::actingAs($this->createUser('TEACHER'));

        $this->getJson('/api/assessments')
            ->assertForbidden();
    }

    public function test_admin_can_list_assessments(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $assessment = $this->createAssessment($context);

        $this->getJson('/api/assessments')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $assessment->id,
                'title' => $assessment->title,
            ]);
    }

    public function test_admin_can_view_an_assessment(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $assessment = $this->createAssessment($context);

        $this->getJson("/api/assessments/{$assessment->id}")
            ->assertOk()
            ->assertJsonPath('assessment.id', $assessment->id)
            ->assertJsonPath('assessment.title', $assessment->title);
    }

    public function test_admin_can_create_an_assessment(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $payload = $this->validAssessmentPayload($context);

        $this->postJson('/api/assessments', $payload)
            ->assertCreated()
            ->assertJsonPath('assessment.title', $payload['title']);

        $this->assertDatabaseHas('assessments', [
            'title' => $payload['title'],
            'class_subject_id' => $context['classSubjectId'],
            'class_id' => $context['classId'],
        ]);
    }

    public function test_assessment_title_is_required(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $payload = $this->validAssessmentPayload($context);
        unset($payload['title']);

        $this->postJson('/api/assessments', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_assessment_max_score_must_be_positive(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();

        $this->postJson('/api/assessments', $this->validAssessmentPayload(
            $context,
            ['max_score' => 0]
        ))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('max_score');
    }

    public function test_assessment_weight_must_be_positive(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();

        $this->postJson('/api/assessments', $this->validAssessmentPayload(
            $context,
            ['weight' => 0]
        ))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('weight');
    }

    public function test_class_subject_must_belong_to_the_selected_class(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();

        $otherContext = $this->createAssessmentContext();

        $this->postJson('/api/assessments', $this->validAssessmentPayload(
            $context,
            ['class_subject_id' => $otherContext['classSubjectId']]
        ))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('class_subject_id');
    }

    public function test_academic_period_must_belong_to_the_selected_academic_year(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();

        $otherContext = $this->createAssessmentContext();

        $this->postJson('/api/assessments', $this->validAssessmentPayload(
            $context,
            ['academic_period_id' => $otherContext['academicPeriodId']]
        ))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('academic_period_id');
    }

    public function test_class_must_belong_to_the_selected_academic_year(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();

        $otherContext = $this->createAssessmentContext();

        $this->postJson('/api/assessments', $this->validAssessmentPayload(
            $context,
            ['class_id' => $otherContext['classId']]
        ))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('class_id');
    }

    public function test_admin_can_update_an_assessment(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $assessment = $this->createAssessment($context);

        $this->putJson("/api/assessments/{$assessment->id}", [
            'title' => 'Updated Mathematics Examination',
            'class_subject_id' => $context['classSubjectId'],
            'class_id' => $context['classId'],
            'academic_year_id' => $context['academicYearId'],
            'academic_period_id' => $context['academicPeriodId'],
            'grading_scale_id' => $context['gradingScaleId'],
            'assessment_type_id' => $context['assessmentTypeId'],
            'assessment_date' => '2026-11-01',
            'max_score' => 25,
            'weight' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('assessment.title', 'Updated Mathematics Examination');

        $this->assertDatabaseHas('assessments', [
            'id' => $assessment->id,
            'title' => 'Updated Mathematics Examination',
        ]);
    }

    public function test_admin_can_partially_update_an_assessment(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $assessment = $this->createAssessment($context);

        $this->patchJson("/api/assessments/{$assessment->id}", [
            'title' => 'Updated Assessment Title',
        ])
            ->assertOk()
            ->assertJsonPath('assessment.title', 'Updated Assessment Title')
            ->assertJsonPath('assessment.max_score', '20.00');
    }

    public function test_assessment_can_keep_its_existing_relationships_when_updated(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $assessment = $this->createAssessment($context);

        $this->putJson("/api/assessments/{$assessment->id}", [
            'title' => 'Updated Assessment',
            'assessment_date' => '2026-11-05',
            'max_score' => 30,
            'weight' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('assessment.title', 'Updated Assessment');
    }

    public function test_admin_can_delete_an_unused_assessment(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $assessment = $this->createAssessment($context);

        $this->deleteJson("/api/assessments/{$assessment->id}")
            ->assertOk();

        $this->assertDatabaseMissing('assessments', [
            'id' => $assessment->id,
        ]);
    }

    public function test_assessment_cannot_be_deleted_when_grades_exist(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $assessment = $this->createAssessment($context);
        $enrollmentId = $this->createEnrollment($context);

        Grade::create([
            'enrollment_id' => $enrollmentId,
            'assessment_id' => $assessment->id,
            'class_id' => $context['classId'],
            'score' => 15,
            'status' => 'GRADED',
            'comments' => null,
        ]);

        $this->deleteJson("/api/assessments/{$assessment->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('assessments', [
            'id' => $assessment->id,
        ]);
    }

    public function test_assessment_cannot_be_deleted_when_grade_validations_exist(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $assessment = $this->createAssessment($context);

        $submitter = $this->createUser('TEACHER');

        GradeValidation::create([
            'assessment_id' => $assessment->id,
            'submitted_by' => $submitter->id,
            'validated_by' => null,
            'status' => 'PENDING',
            'comments' => 'Awaiting review.',
            'validated_at' => null,
        ]);

        $this->deleteJson("/api/assessments/{$assessment->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('assessments', [
            'id' => $assessment->id,
        ]);
    }
}
