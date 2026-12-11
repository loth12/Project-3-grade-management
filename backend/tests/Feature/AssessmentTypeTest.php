<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssessmentTypeTest extends TestCase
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

    private function createAssessmentType(array $attributes = []): AssessmentType
    {
        return AssessmentType::create(array_merge([
            'name' => 'Assessment Type ' . Str::uuid(),
            'description' => 'Test assessment type description.',
        ], $attributes));
    }

    /**
     * Create the academic records required by the assessments table.
     */
    private function createAssessment(AssessmentType $assessmentType): Assessment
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

        return Assessment::create([
            'title' => 'Test Assessment',
            'class_subject_id' => $classSubjectId,
            'class_id' => $classId,
            'academic_year_id' => $academicYearId,
            'academic_period_id' => $academicPeriodId,
            'grading_scale_id' => $gradingScaleId,
            'assessment_type_id' => $assessmentType->id,
            'description' => 'Assessment created for feature testing.',
            'assessment_date' => '2026-10-15',
            'max_score' => 20,
            'weight' => 1,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_assessment_types(): void
    {
        $this->getJson('/api/assessment-types')
            ->assertUnauthorized();
    }

    public function test_non_admin_user_cannot_manage_assessment_types(): void
    {
        Sanctum::actingAs($this->createUser('TEACHER'));

        $this->getJson('/api/assessment-types')
            ->assertForbidden();
    }

    public function test_admin_can_list_assessment_types(): void
    {
        Sanctum::actingAs($this->createUser());

        $assessmentType = $this->createAssessmentType();

        $this->getJson('/api/assessment-types')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $assessmentType->id,
                'name' => $assessmentType->name,
            ]);
    }

    public function test_admin_can_view_an_assessment_type(): void
    {
        Sanctum::actingAs($this->createUser());

        $assessmentType = $this->createAssessmentType();

        $this->getJson("/api/assessment-types/{$assessmentType->id}")
            ->assertOk()
            ->assertJsonPath('assessment_type.id', $assessmentType->id)
            ->assertJsonPath('assessment_type.name', $assessmentType->name);
    }

    public function test_admin_can_create_an_assessment_type(): void
    {
        Sanctum::actingAs($this->createUser());

        $data = [
            'name' => 'Examination',
            'description' => 'Formal examination.',
        ];

        $this->postJson('/api/assessment-types', $data)
            ->assertCreated()
            ->assertJsonPath('assessment_type.name', 'Examination');

        $this->assertDatabaseHas('assessment_types', $data);
    }

    public function test_assessment_type_name_is_required(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/assessment-types', [
            'description' => 'Description without a name.',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_assessment_type_name_must_be_unique(): void
    {
        Sanctum::actingAs($this->createUser());

        $assessmentType = $this->createAssessmentType([
            'name' => 'Unique Examination',
        ]);

        $this->postJson('/api/assessment-types', [
            'name' => $assessmentType->name,
            'description' => 'Duplicate name.',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_admin_can_update_an_assessment_type(): void
    {
        Sanctum::actingAs($this->createUser());

        $assessmentType = $this->createAssessmentType();

        $this->putJson("/api/assessment-types/{$assessmentType->id}", [
            'name' => 'Updated Examination',
            'description' => 'Updated description.',
        ])
            ->assertOk()
            ->assertJsonPath('assessment_type.name', 'Updated Examination');

        $this->assertDatabaseHas('assessment_types', [
            'id' => $assessmentType->id,
            'name' => 'Updated Examination',
            'description' => 'Updated description.',
        ]);
    }

    public function test_admin_can_partially_update_an_assessment_type(): void
    {
        Sanctum::actingAs($this->createUser());

        $assessmentType = $this->createAssessmentType([
            'name' => 'Original Examination',
            'description' => 'Original description.',
        ]);

        $this->patchJson("/api/assessment-types/{$assessmentType->id}", [
            'description' => 'New description.',
        ])
            ->assertOk()
            ->assertJsonPath('assessment_type.name', 'Original Examination')
            ->assertJsonPath('assessment_type.description', 'New description.');
    }

    public function test_assessment_type_can_keep_its_existing_name_when_updated(): void
    {
        Sanctum::actingAs($this->createUser());

        $assessmentType = $this->createAssessmentType([
            'name' => 'Existing Examination',
        ]);

        $this->putJson("/api/assessment-types/{$assessmentType->id}", [
            'name' => 'Existing Examination',
        ])
            ->assertOk();
    }

    public function test_assessment_type_cannot_be_updated_with_another_types_name(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->createAssessmentType([
            'name' => 'First Examination',
        ]);

        $assessmentType = $this->createAssessmentType([
            'name' => 'Second Examination',
        ]);

        $this->putJson("/api/assessment-types/{$assessmentType->id}", [
            'name' => 'First Examination',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_admin_can_delete_an_unused_assessment_type(): void
    {
        Sanctum::actingAs($this->createUser());

        $assessmentType = $this->createAssessmentType();

        $this->deleteJson("/api/assessment-types/{$assessmentType->id}")
            ->assertOk();

        $this->assertDatabaseMissing('assessment_types', [
            'id' => $assessmentType->id,
        ]);
    }

    public function test_assessment_type_cannot_be_deleted_when_assessments_exist(): void
    {
        Sanctum::actingAs($this->createUser());

        $assessmentType = $this->createAssessmentType();

        $assessment = $this->createAssessment($assessmentType);

        $this->deleteJson("/api/assessment-types/{$assessmentType->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('assessment_types', [
            'id' => $assessmentType->id,
        ]);

        $this->assertDatabaseHas('assessments', [
            'id' => $assessment->id,
            'assessment_type_id' => $assessmentType->id,
        ]);
    }

    public function test_assessment_type_has_many_assessments(): void
    {
        $assessmentType = $this->createAssessmentType();

        $assessment = $this->createAssessment($assessmentType);

        $this->assertTrue(
            $assessmentType->assessments()->whereKey($assessment->id)->exists()
        );
    }
}
