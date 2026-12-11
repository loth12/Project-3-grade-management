<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Grade;
use App\Models\GradeHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GradeTest extends TestCase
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

        return [
            'classId' => $classId,
            'classSubjectId' => $classSubjectId,
            'academicYearId' => $academicYearId,
            'academicPeriodId' => $academicPeriodId,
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
            'description' => 'Test assessment.',
            'assessment_date' => '2026-10-15',
            'max_score' => 20,
            'weight' => 1,
        ]);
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

    private function createGrade(array $context): Grade
    {
        $assessment = $this->createAssessment($context);
        $enrollmentId = $this->createEnrollment($context);

        return Grade::create([
            'enrollment_id' => $enrollmentId,
            'assessment_id' => $assessment->id,
            'class_id' => $context['classId'],
            'score' => 15,
            'status' => 'GRADED',
            'comments' => null,
        ]);
    }

    private function validGradePayload(
        array $context,
        Assessment $assessment,
        int $enrollmentId,
        array $overrides = []
    ): array {
        return array_merge([
            'enrollment_id' => $enrollmentId,
            'assessment_id' => $assessment->id,
            'class_id' => $context['classId'],
            'score' => 15,
            'status' => 'GRADED',
            'comments' => 'Test grade.',
        ], $overrides);
    }


    public function test_unauthenticated_user_cannot_access_grades(): void
    {
        $this->getJson('/api/grades')
            ->assertUnauthorized();
    }

    public function test_non_admin_user_cannot_manage_grades(): void
    {
        Sanctum::actingAs($this->createUser('TEACHER'));

        $this->getJson('/api/grades')
            ->assertForbidden();

        $this->postJson('/api/grades', [])
            ->assertForbidden();
    }

    public function test_admin_can_list_grades(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $grade = $this->createGrade($context);

        $this->getJson('/api/grades')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $grade->id,
                'status' => 'GRADED',
            ]);
    }

    public function test_admin_can_view_a_grade(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $grade = $this->createGrade($context);

        $this->getJson("/api/grades/{$grade->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $grade->id)
            ->assertJsonPath('data.status', 'GRADED');
    }

    public function test_admin_can_create_a_grade(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $assessment = $this->createAssessment($context);
        $enrollmentId = $this->createEnrollment($context);

        $payload = $this->validGradePayload(
            $context,
            $assessment,
            $enrollmentId
        );

        $this->postJson('/api/grades', $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', 'GRADED');

        $this->assertDatabaseHas('grades', [
            'enrollment_id' => $enrollmentId,
            'assessment_id' => $assessment->id,
            'class_id' => $context['classId'],
            'score' => 15,
            'status' => 'GRADED',
        ]);
    }

    public function test_grade_score_cannot_exceed_assessment_maximum(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $assessment = $this->createAssessment($context);
        $enrollmentId = $this->createEnrollment($context);

        $payload = $this->validGradePayload(
            $context,
            $assessment,
            $enrollmentId,
            ['score' => 25]
        );

        $this->postJson('/api/grades', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('score');
    }

    public function test_grade_requires_a_score_when_status_is_graded(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $assessment = $this->createAssessment($context);
        $enrollmentId = $this->createEnrollment($context);

        $payload = $this->validGradePayload(
            $context,
            $assessment,
            $enrollmentId,
            ['score' => null]
        );

        $this->postJson('/api/grades', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('score');
    }

    public function test_non_graded_status_cannot_have_a_score(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $assessment = $this->createAssessment($context);
        $enrollmentId = $this->createEnrollment($context);

        $payload = $this->validGradePayload(
            $context,
            $assessment,
            $enrollmentId,
            [
                'status' => 'ABSENT',
                'score' => null,
            ]
        );

        $this->postJson('/api/grades', $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', 'ABSENT')
            ->assertJsonPath('data.score', null);
    }

    public function test_duplicate_grade_for_same_enrollment_and_assessment_is_rejected(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $grade = $this->createGrade($context);

        $this->postJson('/api/grades', [
            'enrollment_id' => $grade->enrollment_id,
            'assessment_id' => $grade->assessment_id,
            'class_id' => $grade->class_id,
            'score' => 12,
            'status' => 'GRADED',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('assessment_id');
    }



    public function test_admin_can_update_a_grade_score_with_a_reason(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        $context = $this->createAssessmentContext();
        $grade = $this->createGrade($context);

        $this->putJson("/api/grades/{$grade->id}", [
            'score' => 18,
            'reason' => 'Correction after review.',
        ])
            ->assertOk()
            ->assertJsonPath('data.score', '18.00');

        $this->assertDatabaseHas('grades', [
            'id' => $grade->id,
            'score' => 18,
            'status' => 'GRADED',
        ]);

        $this->assertDatabaseHas('grade_histories', [
            'grade_id' => $grade->id,
            'changed_by' => $admin->id,
            'old_score' => 15,
            'new_score' => 18,
            'old_status' => 'GRADED',
            'new_status' => 'GRADED',
            'reason' => 'Correction after review.',
        ]);
    }

    public function test_grade_ownership_fields_are_prohibited_from_updates(): void
    {
        Sanctum::actingAs($this->createUser());
        $context = $this->createAssessmentContext();
        $grade = $this->createGrade($context);

        foreach ([
            'enrollment_id' => $grade->enrollment_id,
            'assessment_id' => $grade->assessment_id,
            'class_id' => $grade->class_id,
        ] as $field => $value) {
            $this->patchJson("/api/grades/{$grade->id}", [$field => $value])
                ->assertUnprocessable()
                ->assertJsonValidationErrors($field);
        }

        $this->patchJson("/api/grades/{$grade->id}", ['class_id' => null])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('class_id');

        $this->assertDatabaseHas('grades', [
            'id' => $grade->id,
            'enrollment_id' => $grade->enrollment_id,
            'assessment_id' => $grade->assessment_id,
            'class_id' => $grade->class_id,
            'score' => 15,
        ]);
        $this->assertDatabaseCount('grade_histories', 0);
    }

    public function test_grade_score_cannot_be_changed_without_a_reason(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $grade = $this->createGrade($context);

        $this->putJson("/api/grades/{$grade->id}", [
            'score' => 18,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->assertDatabaseHas('grades', [
            'id' => $grade->id,
            'score' => 15,
        ]);

        $this->assertDatabaseCount('grade_histories', 0);
    }

    public function test_changing_grade_status_to_absent_clears_score_and_creates_history(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        $context = $this->createAssessmentContext();
        $grade = $this->createGrade($context);

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => 'ABSENT',
            'reason' => 'Student was absent.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'ABSENT')
            ->assertJsonPath('data.score', null);

        $this->assertDatabaseHas('grades', [
            'id' => $grade->id,
            'score' => null,
            'status' => 'ABSENT',
        ]);

        $this->assertDatabaseHas('grade_histories', [
            'grade_id' => $grade->id,
            'changed_by' => $admin->id,
            'old_score' => 15,
            'new_score' => null,
            'old_status' => 'GRADED',
            'new_status' => 'ABSENT',
            'reason' => 'Student was absent.',
        ]);
    }

    public function test_comment_only_update_does_not_create_grade_history(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $grade = $this->createGrade($context);

        $this->putJson("/api/grades/{$grade->id}", [
            'comments' => 'Updated teacher comment.',
        ])
            ->assertOk();

        $this->assertDatabaseHas('grades', [
            'id' => $grade->id,
            'score' => 15,
            'status' => 'GRADED',
            'comments' => 'Updated teacher comment.',
        ]);

        $this->assertDatabaseCount('grade_histories', 0);
    }



    public function test_grade_status_cannot_be_changed_without_a_reason(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $grade = $this->createGrade($context);

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => 'ABSENT',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->assertDatabaseHas('grades', [
            'id' => $grade->id,
            'status' => 'GRADED',
            'score' => 15,
        ]);
    }

    public function test_unchanged_score_does_not_require_reason_or_create_history(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $grade = $this->createGrade($context);

        $this->putJson("/api/grades/{$grade->id}", [
            'score' => 15,
        ])
            ->assertOk();

        $this->assertDatabaseCount('grade_histories', 0);
    }

    public function test_grade_with_history_cannot_be_deleted(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        $context = $this->createAssessmentContext();
        $grade = $this->createGrade($context);

        $this->putJson("/api/grades/{$grade->id}", [
            'score' => 18,
            'reason' => 'Correction after review.',
        ])->assertOk();

        $this->deleteJson("/api/grades/{$grade->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('grades', [
            'id' => $grade->id,
        ]);
    }

    public function test_admin_can_delete_grade_without_history(): void
    {
        Sanctum::actingAs($this->createUser());

        $context = $this->createAssessmentContext();
        $grade = $this->createGrade($context);

        $this->deleteJson("/api/grades/{$grade->id}")
            ->assertOk();

        $this->assertDatabaseMissing('grades', [
            'id' => $grade->id,
        ]);
    }



}
