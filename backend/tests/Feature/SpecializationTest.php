<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\EducationLevel;
use App\Models\EducationProgram;
use App\Models\SchoolClass;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SpecializationTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => Str::uuid() . '@example.test',
            'password' => 'password123',
            'role' => $role,
            'account_status' => User::STATUS_APPROVED,
            'is_active' => true,
        ]);
    }

    private function createEducationProgram(
        array $attributes = []
    ): EducationProgram {
        return EducationProgram::create(array_merge([
            'name' => 'General Education',
            'code' => 'GEN',
            'description' => 'General education program',
            'is_active' => true,
        ], $attributes));
    }

    private function createSpecialization(
        EducationProgram $program,
        array $attributes = []
    ): Specialization {
        return Specialization::create(array_merge([
            'education_program_id' => $program->id,
            'name' => 'Computer Science',
            'code' => 'CS',
            'description' => 'Computer science specialization',
            'is_active' => true,
            'display_order' => 0,
        ], $attributes));
    }

    private function createSchoolClass(
        EducationProgram $program,
        Specialization $specialization
    ): SchoolClass {
        $level = EducationLevel::create([
            'name' => 'Upper Secondary',
            'code' => 'UPPER',
            'description' => 'Upper secondary education',
            'display_order' => 1,
        ]);

        $year = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        return SchoolClass::create([
            'education_level_id' => $level->id,
            'education_program_id' => $program->id,
            'specialization_id' => $specialization->id,
            'academic_year_id' => $year->id,
            'section' => 'A',
        ]);
    }

    public function test_unauthenticated_users_cannot_access_specializations(): void
    {
        $this->getJson('/api/specializations')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_manage_specializations(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_TEACHER));

        $this->getJson('/api/specializations')
            ->assertForbidden();
    }

    public function test_admin_can_list_specializations_in_expected_order(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();

        $this->createSpecialization($program, [
            'name' => 'Physics',
            'code' => 'PHY',
            'display_order' => 2,
        ]);

        $this->createSpecialization($program, [
            'name' => 'Biology',
            'code' => 'BIO',
            'display_order' => 1,
        ]);

        $this->createSpecialization($program, [
            'name' => 'Chemistry',
            'code' => 'CHEM',
            'display_order' => 1,
        ]);

        $this->getJson('/api/specializations')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'BIO')
            ->assertJsonPath('data.1.code', 'CHEM')
            ->assertJsonPath('data.2.code', 'PHY');
    }

    public function test_admin_can_create_a_specialization(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();

        $this->postJson('/api/specializations', [
            'education_program_id' => $program->id,
            'name' => 'Computer Science',
            'code' => 'CS',
            'description' => 'Computer science',
            'is_active' => false,
            'display_order' => 2,
        ])
            ->assertCreated()
            ->assertJsonPath('specialization.code', 'CS')
            ->assertJsonPath('specialization.is_active', false)
            ->assertJsonPath('specialization.display_order', 2)
            ->assertJsonPath(
                'specialization.education_program.id',
                $program->id
            );

        $this->assertDatabaseHas('specializations', [
            'education_program_id' => $program->id,
            'code' => 'CS',
            'is_active' => false,
            'display_order' => 2,
        ]);
    }

    public function test_specialization_requires_program_name_and_code(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/specializations', [
            'description' => 'Missing required fields',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'education_program_id',
                'name',
                'code',
            ]);
    }

    public function test_specialization_requires_an_existing_program(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/specializations', [
            'education_program_id' => 999999,
            'name' => 'Computer Science',
            'code' => 'CS',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'education_program_id',
            ]);
    }

    public function test_specialization_code_must_be_unique_within_program(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();

        $this->createSpecialization($program);

        $this->postJson('/api/specializations', [
            'education_program_id' => $program->id,
            'name' => 'Another Computer Science',
            'code' => 'CS',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_same_specialization_code_is_allowed_in_another_program(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $firstProgram = $this->createEducationProgram();

        $secondProgram = $this->createEducationProgram([
            'name' => 'Technical Education',
            'code' => 'TEC',
        ]);

        $this->createSpecialization($firstProgram);

        $this->postJson('/api/specializations', [
            'education_program_id' => $secondProgram->id,
            'name' => 'Computer Science',
            'code' => 'CS',
        ])
            ->assertCreated();
    }

    public function test_specialization_optional_fields_use_database_defaults(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();

        $this->postJson('/api/specializations', [
            'education_program_id' => $program->id,
            'name' => 'Computer Science',
            'code' => 'CS',
        ])
            ->assertCreated()
            ->assertJsonPath('specialization.is_active', true)
            ->assertJsonPath('specialization.display_order', 0);
    }

    public function test_specialization_rejects_invalid_boolean_and_display_order(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();

        $this->postJson('/api/specializations', [
            'education_program_id' => $program->id,
            'name' => 'Computer Science',
            'code' => 'CS',
            'is_active' => 'true',
            'display_order' => -1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'is_active',
                'display_order',
            ]);
    }

    public function test_admin_can_update_a_specialization(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();
        $specialization = $this->createSpecialization($program);

        $this->putJson(
            "/api/specializations/{$specialization->id}",
            [
                'name' => 'Updated Computer Science',
                'display_order' => 3,
            ]
        )
            ->assertOk()
            ->assertJsonPath(
                'specialization.name',
                'Updated Computer Science'
            )
            ->assertJsonPath('specialization.display_order', 3);
    }

    public function test_partial_update_preserves_omitted_fields(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();
        $specialization = $this->createSpecialization($program);

        $this->patchJson(
            "/api/specializations/{$specialization->id}",
            ['name' => 'Updated Computer Science']
        )->assertOk();

        $this->assertDatabaseHas('specializations', [
            'id' => $specialization->id,
            'education_program_id' => $program->id,
            'name' => 'Updated Computer Science',
            'code' => 'CS',
            'description' => 'Computer science specialization',
            'is_active' => true,
            'display_order' => 0,
        ]);
    }

    public function test_specialization_can_keep_its_existing_code_when_updated(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();
        $specialization = $this->createSpecialization($program);

        $this->patchJson(
            "/api/specializations/{$specialization->id}",
            ['code' => 'CS']
        )->assertOk();
    }

    public function test_specialization_can_be_moved_to_another_program(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $firstProgram = $this->createEducationProgram();

        $secondProgram = $this->createEducationProgram([
            'name' => 'Technical Education',
            'code' => 'TEC',
        ]);

        $specialization = $this->createSpecialization($firstProgram);

        $this->patchJson(
            "/api/specializations/{$specialization->id}",
            ['education_program_id' => $secondProgram->id]
        )
            ->assertOk()
            ->assertJsonPath(
                'specialization.education_program_id',
                $secondProgram->id
            );

        $this->assertDatabaseHas('specializations', [
            'id' => $specialization->id,
            'education_program_id' => $secondProgram->id,
        ]);
    }

    public function test_admin_can_delete_a_specialization_without_classes(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();
        $specialization = $this->createSpecialization($program);

        $this->deleteJson(
            "/api/specializations/{$specialization->id}"
        )->assertOk();

        $this->assertDatabaseMissing('specializations', [
            'id' => $specialization->id,
        ]);
    }

    public function test_specialization_with_assigned_classes_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();
        $specialization = $this->createSpecialization($program);

        $this->createSchoolClass($program, $specialization);

        $this->deleteJson(
            "/api/specializations/{$specialization->id}"
        )->assertUnprocessable();

        $this->assertDatabaseHas('specializations', [
            'id' => $specialization->id,
        ]);
    }

    public function test_specialization_belongs_to_an_education_program(): void
    {
        $program = $this->createEducationProgram();
        $specialization = $this->createSpecialization($program);

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $specialization->educationProgram()
        );
    }

    public function test_specialization_has_many_classes(): void
    {
        $program = $this->createEducationProgram();
        $specialization = $this->createSpecialization($program);

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $specialization->classes()
        );
    }
}
