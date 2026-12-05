<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentType;
use App\Models\ClassSubject;
use App\Models\EducationLevel;
use App\Models\GradingScale;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GradingScaleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Authenticate the current request as a regular API user.
     */
    private function authenticate(): void
    {
        Sanctum::actingAs(User::factory()->create());
    }

    /**
     * Build a valid payload for creating a grading scale.
     *
     * @return array<string, mixed>
     */
    private function validPayload(): array
    {
        return [
            'name' => 'Scale out of 20',
            'minimum_score' => 0,
            'maximum_score' => 20,
        ];
    }

    /**
     * Create a grading scale directly in the database.
     */
    private function createGradingScale(): GradingScale
    {
        return GradingScale::create([
            'name' => 'Scale out of 10',
            'minimum_score' => 0,
            'maximum_score' => 10,
        ]);
    }

    /**
     * Create an assessment that uses the given grading scale.
     *
     * Assessment, AssessmentType and AcademicPeriod belong to the other
     * developers and their mass assignment is not final yet, so
     * forceCreate() keeps this test independent from their progress.
     */
    private function createAssessment(GradingScale $gradingScale): Assessment
    {
        $educationLevel = EducationLevel::create([
            'name' => 'Seconde',
            'code' => 'SEC',
        ]);

        $academicYear = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $schoolClass = SchoolClass::create([
            'education_level_id' => $educationLevel->id,
            'academic_year_id' => $academicYear->id,
        ]);

        $subject = Subject::forceCreate([
            'name' => 'Mathematics',
            'code' => 'MATH',
        ]);

        $classSubject = ClassSubject::forceCreate([
            'class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'coefficient' => 4,
        ]);

        $academicPeriod = AcademicPeriod::forceCreate([
            'academic_year_id' => $academicYear->id,
            'name' => 'First trimester',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-15',
        ]);

        $assessmentType = AssessmentType::forceCreate([
            'name' => 'Composition',
        ]);

        return Assessment::forceCreate([
            'title' => 'First composition',
            'class_subject_id' => $classSubject->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $academicYear->id,
            'academic_period_id' => $academicPeriod->id,
            'grading_scale_id' => $gradingScale->id,
            'assessment_type_id' => $assessmentType->id,
            'assessment_date' => '2026-10-10',
            'max_score' => 20,
            'weight' => 1,
        ]);
    }

    public function test_grading_scales_index_requires_authentication(): void
    {
        $this->getJson('/api/grading-scales')->assertStatus(401);
    }

    public function test_grading_scales_can_be_listed(): void
    {
        $this->authenticate();
        $this->createGradingScale();

        $this->getJson('/api/grading-scales')
            ->assertStatus(200)
            ->assertJsonStructure([
                'grading_scales' => ['data'],
            ]);
    }

    public function test_grading_scale_can_be_created(): void
    {
        $this->authenticate();

        $this->postJson('/api/grading-scales', $this->validPayload())
            ->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'grading_scale' => ['id', 'name', 'minimum_score', 'maximum_score'],
            ]);

        $this->assertDatabaseHas('grading_scales', [
            'name' => 'Scale out of 20',
        ]);
    }

    public function test_grading_scale_creation_requires_the_mandatory_fields(): void
    {
        $this->authenticate();

        $this->postJson('/api/grading-scales', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'name',
                'minimum_score',
                'maximum_score',
            ]);

        $this->assertDatabaseCount('grading_scales', 0);
    }

    public function test_grading_scale_creation_rejects_a_duplicate_name(): void
    {
        $this->authenticate();
        $this->createGradingScale();

        $this->postJson('/api/grading-scales', $this->validPayload() + [
            'name' => 'Scale out of 10',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_grading_scale_creation_rejects_a_maximum_below_the_minimum(): void
    {
        $this->authenticate();

        $this->postJson('/api/grading-scales', [
            'name' => 'Invalid scale',
            'minimum_score' => 20,
            'maximum_score' => 10,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('maximum_score');
    }

    public function test_grading_scale_creation_rejects_a_negative_minimum(): void
    {
        $this->authenticate();

        $this->postJson('/api/grading-scales', [
            'name' => 'Invalid scale',
            'minimum_score' => -1,
            'maximum_score' => 20,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('minimum_score');
    }

    public function test_grading_scale_creation_rejects_a_score_beyond_the_column_precision(): void
    {
        $this->authenticate();

        // decimal(5, 2) stores at most 999.99
        $this->postJson('/api/grading-scales', [
            'name' => 'Invalid scale',
            'minimum_score' => 0,
            'maximum_score' => 1000,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('maximum_score');
    }

    public function test_grading_scale_can_be_shown(): void
    {
        $this->authenticate();
        $gradingScale = $this->createGradingScale();

        $this->getJson("/api/grading-scales/{$gradingScale->id}")
            ->assertStatus(200)
            ->assertJsonStructure([
                'grading_scale' => ['id', 'name', 'assessments_count'],
            ]);
    }

    public function test_showing_an_unknown_grading_scale_returns_404(): void
    {
        $this->authenticate();

        $this->getJson('/api/grading-scales/999999')->assertStatus(404);
    }

    public function test_grading_scale_can_be_updated(): void
    {
        $this->authenticate();
        $gradingScale = $this->createGradingScale();

        $this->putJson("/api/grading-scales/{$gradingScale->id}", [
            'name' => 'Scale out of 10 - revised',
            'minimum_score' => 0,
            'maximum_score' => 10,
        ])
            ->assertStatus(200)
            ->assertJsonPath('grading_scale.name', 'Scale out of 10 - revised');

        $this->assertDatabaseHas('grading_scales', [
            'id' => $gradingScale->id,
            'name' => 'Scale out of 10 - revised',
        ]);
    }

    public function test_grading_scale_name_must_remain_unique_on_update(): void
    {
        $this->authenticate();
        $gradingScale = $this->createGradingScale();
        $this->createGradingScale();

        $this->putJson("/api/grading-scales/{$gradingScale->id}", [
            'name' => 'Scale out of 10',
            'minimum_score' => 0,
            'maximum_score' => 10,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_grading_scale_without_assessments_can_be_deleted(): void
    {
        $this->authenticate();
        $gradingScale = $this->createGradingScale();

        $this->deleteJson("/api/grading-scales/{$gradingScale->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('grading_scales', [
            'id' => $gradingScale->id,
        ]);
    }

    public function test_grading_scale_with_assessments_cannot_be_deleted(): void
    {
        $this->authenticate();
        $gradingScale = $this->createGradingScale();
        $this->createAssessment($gradingScale);

        $this->deleteJson("/api/grading-scales/{$gradingScale->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('grading_scales', [
            'id' => $gradingScale->id,
        ]);
    }
}
