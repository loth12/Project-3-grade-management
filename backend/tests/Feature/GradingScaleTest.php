<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentType;
use App\Models\GradingScale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GradingScaleTest extends TestCase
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

    private function createGradingScale(array $attributes = []): GradingScale
    {
        return GradingScale::create(array_merge([
            'name' => 'Grading Scale ' . Str::uuid(),
            'minimum_score' => 0,
            'maximum_score' => 20,
        ], $attributes));
    }

    /**
     * Create the academic records required by the assessments table.
     */
    private function createAssessment(GradingScale $gradingScale): Assessment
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

        $assessmentTypeId = DB::table('assessment_types')->insertGetId([
            'name' => 'Assessment Type ' . $suffix,
            'description' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Assessment::create([
            'title' => 'Test Assessment',
            'class_subject_id' => $classSubjectId,
            'class_id' => $classId,
            'academic_year_id' => $academicYearId,
            'academic_period_id' => $academicPeriodId,
            'grading_scale_id' => $gradingScale->id,
            'assessment_type_id' => $assessmentTypeId,
            'description' => 'Assessment created for feature testing.',
            'assessment_date' => '2026-10-15',
            'max_score' => 20,
            'weight' => 1,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_grading_scales(): void
    {
        $this->getJson('/api/grading-scales')
            ->assertUnauthorized();
    }

    public function test_non_admin_user_cannot_manage_grading_scales(): void
    {
        Sanctum::actingAs($this->createUser('TEACHER'));

        $this->getJson('/api/grading-scales')
            ->assertForbidden();
    }

    public function test_admin_can_list_grading_scales(): void
    {
        Sanctum::actingAs($this->createUser());

        $gradingScale = $this->createGradingScale();

        $this->getJson('/api/grading-scales')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $gradingScale->id,
                'name' => $gradingScale->name,
            ]);
    }

    public function test_admin_can_view_a_grading_scale(): void
    {
        Sanctum::actingAs($this->createUser());

        $gradingScale = $this->createGradingScale();

        $this->getJson("/api/grading-scales/{$gradingScale->id}")
            ->assertOk()
            ->assertJsonPath('grading_scale.id', $gradingScale->id)
            ->assertJsonPath('grading_scale.name', $gradingScale->name);
    }

    public function test_admin_can_create_a_grading_scale(): void
    {
        Sanctum::actingAs($this->createUser());

        $data = [
            'name' => 'Standard 20 Point Scale',
            'minimum_score' => 0,
            'maximum_score' => 20,
        ];

        $this->postJson('/api/grading-scales', $data)
            ->assertCreated()
            ->assertJsonPath('grading_scale.name', $data['name'])
            ->assertJsonPath('grading_scale.minimum_score', '0.00')
            ->assertJsonPath('grading_scale.maximum_score', '20.00');

        $this->assertDatabaseHas('grading_scales', $data);
    }

    public function test_grading_scale_name_is_required(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/grading-scales', [
            'minimum_score' => 0,
            'maximum_score' => 20,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_grading_scale_name_must_be_unique(): void
    {
        Sanctum::actingAs($this->createUser());

        $gradingScale = $this->createGradingScale([
            'name' => 'Unique Grading Scale',
        ]);

        $this->postJson('/api/grading-scales', [
            'name' => $gradingScale->name,
            'minimum_score' => 0,
            'maximum_score' => 20,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_minimum_score_cannot_be_negative(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/grading-scales', [
            'name' => 'Negative Minimum Scale',
            'minimum_score' => -1,
            'maximum_score' => 20,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('minimum_score');
    }

    public function test_maximum_score_must_be_greater_than_minimum_score(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/grading-scales', [
            'name' => 'Invalid Range Scale',
            'minimum_score' => 20,
            'maximum_score' => 20,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('maximum_score');
    }

    public function test_scores_must_have_at_most_two_decimal_places(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/grading-scales', [
            'name' => 'Invalid Decimal Scale',
            'minimum_score' => 0.123,
            'maximum_score' => 20,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('minimum_score');
    }

    public function test_admin_can_update_a_grading_scale(): void
    {
        Sanctum::actingAs($this->createUser());

        $gradingScale = $this->createGradingScale();

        $this->putJson("/api/grading-scales/{$gradingScale->id}", [
            'name' => 'Updated Grading Scale',
            'minimum_score' => 2,
            'maximum_score' => 25,
        ])
            ->assertOk()
            ->assertJsonPath('grading_scale.name', 'Updated Grading Scale')
            ->assertJsonPath('grading_scale.minimum_score', '2.00')
            ->assertJsonPath('grading_scale.maximum_score', '25.00');

        $this->assertDatabaseHas('grading_scales', [
            'id' => $gradingScale->id,
            'name' => 'Updated Grading Scale',
            'minimum_score' => 2,
            'maximum_score' => 25,
        ]);
    }

    public function test_admin_can_partially_update_a_grading_scale(): void
    {
        Sanctum::actingAs($this->createUser());

        $gradingScale = $this->createGradingScale([
            'name' => 'Original Scale',
            'minimum_score' => 0,
            'maximum_score' => 20,
        ]);

        $this->patchJson("/api/grading-scales/{$gradingScale->id}", [
            'maximum_score' => 30,
        ])
            ->assertOk()
            ->assertJsonPath('grading_scale.name', 'Original Scale')
            ->assertJsonPath('grading_scale.minimum_score', '0.00')
            ->assertJsonPath('grading_scale.maximum_score', '30.00');
    }

    public function test_grading_scale_can_keep_its_existing_name_when_updated(): void
    {
        Sanctum::actingAs($this->createUser());

        $gradingScale = $this->createGradingScale([
            'name' => 'Existing Scale',
        ]);

        $this->putJson("/api/grading-scales/{$gradingScale->id}", [
            'name' => 'Existing Scale',
            'minimum_score' => 0,
            'maximum_score' => 20,
        ])
            ->assertOk();
    }

    public function test_grading_scale_cannot_be_updated_with_another_scales_name(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->createGradingScale([
            'name' => 'First Scale',
        ]);

        $gradingScale = $this->createGradingScale([
            'name' => 'Second Scale',
        ]);

        $this->putJson("/api/grading-scales/{$gradingScale->id}", [
            'name' => 'First Scale',
            'minimum_score' => 0,
            'maximum_score' => 20,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_update_cannot_make_maximum_score_less_than_minimum_score(): void
    {
        Sanctum::actingAs($this->createUser());

        $gradingScale = $this->createGradingScale([
            'minimum_score' => 0,
            'maximum_score' => 20,
        ]);

        $this->patchJson("/api/grading-scales/{$gradingScale->id}", [
            'minimum_score' => 25,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('maximum_score');
    }

    public function test_update_cannot_make_minimum_score_equal_to_maximum_score(): void
    {
        Sanctum::actingAs($this->createUser());

        $gradingScale = $this->createGradingScale([
            'minimum_score' => 0,
            'maximum_score' => 20,
        ]);

        $this->patchJson("/api/grading-scales/{$gradingScale->id}", [
            'minimum_score' => 20,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('maximum_score');
    }

    public function test_admin_can_delete_an_unused_grading_scale(): void
    {
        Sanctum::actingAs($this->createUser());

        $gradingScale = $this->createGradingScale();

        $this->deleteJson("/api/grading-scales/{$gradingScale->id}")
            ->assertOk();

        $this->assertDatabaseMissing('grading_scales', [
            'id' => $gradingScale->id,
        ]);
    }

    public function test_grading_scale_cannot_be_deleted_when_assessments_exist(): void
    {
        Sanctum::actingAs($this->createUser());

        $gradingScale = $this->createGradingScale();

        $assessment = $this->createAssessment($gradingScale);

        $this->deleteJson("/api/grading-scales/{$gradingScale->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('grading_scales', [
            'id' => $gradingScale->id,
        ]);

        $this->assertDatabaseHas('assessments', [
            'id' => $assessment->id,
            'grading_scale_id' => $gradingScale->id,
        ]);
    }

    public function test_grading_scale_has_many_assessments(): void
    {
        $gradingScale = $this->createGradingScale();

        $assessment = $this->createAssessment($gradingScale);

        $this->assertTrue(
            $gradingScale->assessments()->whereKey($assessment->id)->exists()
        );
    }
}
