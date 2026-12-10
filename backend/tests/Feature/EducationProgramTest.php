<?php

namespace Tests\Feature;

use App\Models\EducationProgram;
use App\Models\AcademicYear;
use App\Models\EducationLevel;
use App\Models\SchoolClass;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

use Tests\TestCase;

class EducationProgramTest extends TestCase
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

    private function createEducationProgram(array $attributes = []): EducationProgram
    {
        return EducationProgram::create(array_merge([
            'name' => 'General Education',
            'code' => 'GEN',
            'description' => 'General education program',
            'is_active' => true,
        ], $attributes));
    }

    public function test_unauthenticated_users_cannot_access_education_programs(): void
    {
        $this->getJson('/api/education-programs')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_manage_education_programs(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_TEACHER));

        $this->getJson('/api/education-programs')
            ->assertForbidden();
    }

    public function test_admin_can_list_education_programs_alphabetically(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->createEducationProgram([
            'name' => 'Technical Education',
            'code' => 'TEC',
        ]);

        $this->createEducationProgram([
            'name' => 'General Education',
            'code' => 'GEN',
        ]);

        $this->createEducationProgram([
            'name' => 'Scientific Education',
            'code' => 'SCI',
        ]);

        $this->getJson('/api/education-programs')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'GEN')
            ->assertJsonPath('data.1.code', 'SCI')
            ->assertJsonPath('data.2.code', 'TEC');
    }

    public function test_admin_can_create_an_education_program(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/education-programs', [
            'name' => 'Technical Education',
            'code' => 'TEC',
            'description' => 'Technical studies',
            'is_active' => false,
        ])
            ->assertCreated()
            ->assertJsonPath('education_program.code', 'TEC')
            ->assertJsonPath('education_program.is_active', false);

        $this->assertDatabaseHas('education_programs', [
            'name' => 'Technical Education',
            'code' => 'TEC',
            'is_active' => false,
        ]);
    }

    public function test_education_program_requires_name_and_code(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/education-programs', [
            'description' => 'Missing required fields',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'code']);
    }

    public function test_education_program_code_must_be_unique(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->createEducationProgram();

        $this->postJson('/api/education-programs', [
            'name' => 'Another Program',
            'code' => 'GEN',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_is_active_must_be_a_strict_boolean(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/education-programs', [
            'name' => 'Technical Education',
            'code' => 'TEC',
            'is_active' => 'true',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_active']);

        $this->postJson('/api/education-programs', [
            'name' => 'Scientific Education',
            'code' => 'SCI',
            'is_active' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_active']);
    }

    public function test_is_active_defaults_to_true_when_omitted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/education-programs', [
            'name' => 'Technical Education',
            'code' => 'TEC',
        ])
            ->assertCreated()
            ->assertJsonPath('education_program.is_active', true);

        $this->assertDatabaseHas('education_programs', [
            'code' => 'TEC',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_an_education_program(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();

        $this->putJson("/api/education-programs/{$program->id}", [
            'name' => 'Updated General Education',
        ])
            ->assertOk()
            ->assertJsonPath(
                'education_program.name',
                'Updated General Education'
            );
    }

    public function test_partial_update_preserves_omitted_fields(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();

        $this->patchJson("/api/education-programs/{$program->id}", [
            'name' => 'Updated General Education',
        ])->assertOk();

        $this->assertDatabaseHas('education_programs', [
            'id' => $program->id,
            'name' => 'Updated General Education',
            'code' => 'GEN',
            'description' => 'General education program',
            'is_active' => true,
        ]);
    }

    public function test_program_can_keep_its_existing_code_when_updated(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();

        $this->patchJson("/api/education-programs/{$program->id}", [
            'code' => 'GEN',
        ])->assertOk();

        $this->assertDatabaseHas('education_programs', [
            'id' => $program->id,
            'code' => 'GEN',
        ]);
    }

    public function test_admin_can_delete_an_unused_education_program(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();

        $this->deleteJson("/api/education-programs/{$program->id}")
            ->assertOk();

        $this->assertDatabaseMissing('education_programs', [
            'id' => $program->id,
        ]);
    }

    public function test_program_with_specializations_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();

        Specialization::create([
            'education_program_id' => $program->id,
            'name' => 'Computer Science',
            'code' => 'CS',
            'description' => 'Computer science specialization',
            'is_active' => true,
            'display_order' => 1,
        ]);

        $this->deleteJson("/api/education-programs/{$program->id}")
            ->assertStatus(422);

        $this->assertDatabaseHas('education_programs', [
            'id' => $program->id,
        ]);
    }

    public function test_program_with_classes_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $program = $this->createEducationProgram();

        $level = EducationLevel::create([
            'name' => 'Secondary',
            'code' => 'SEC',
            'description' => 'Secondary education',
            'display_order' => 1,
        ]);

        $academicYear = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'is_active' => false,
        ]);

        SchoolClass::create([
            'education_level_id' => $level->id,
            'education_program_id' => $program->id,
            'specialization_id' => null,
            'academic_year_id' => $academicYear->id,
            'section' => 'A',
        ]);

        $this->deleteJson("/api/education-programs/{$program->id}")
            ->assertStatus(422);

        $this->assertDatabaseHas('education_programs', [
            'id' => $program->id,
        ]);
    }

    public function test_program_has_specializations_relationship(): void
    {
        $program = $this->createEducationProgram();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $program->specializations()
        );
    }

    public function test_program_has_classes_relationship(): void
    {
        $program = $this->createEducationProgram();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $program->classes()
        );
    }
}
