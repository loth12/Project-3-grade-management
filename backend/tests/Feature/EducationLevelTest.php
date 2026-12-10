<?php

namespace Tests\Feature;

use App\Models\EducationLevel;
use App\Models\SchoolClass;
use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EducationLevelTest extends TestCase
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

    private function createEducationLevel(array $attributes = []): EducationLevel
    {
        return EducationLevel::create(array_merge([
            'name' => 'Secondary',
            'code' => 'SEC',
            'description' => 'Secondary education',
            'display_order' => 1,
        ], $attributes));
    }

    public function test_unauthenticated_users_cannot_access_education_levels(): void
    {
        $this->getJson('/api/education-levels')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_manage_education_levels(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_TEACHER));

        $this->getJson('/api/education-levels')
            ->assertForbidden();
    }

    public function test_admin_can_list_education_levels(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->createEducationLevel([
            'name' => 'University',
            'code' => 'UNI',
            'display_order' => 2,
        ]);

        $this->createEducationLevel([
            'name' => 'Primary',
            'code' => 'PRI',
            'display_order' => 1,
        ]);

        $this->createEducationLevel([
            'name' => 'Secondary',
            'code' => 'SEC',
            'display_order' => 3,
        ]);

        $this->getJson('/api/education-levels')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'PRI')
            ->assertJsonPath('data.1.code', 'UNI')
            ->assertJsonPath('data.2.code', 'SEC');
    }

    public function test_admin_can_create_an_education_level(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/education-levels', [
            'name' => 'University',
            'code' => 'UNI',
            'description' => 'University education',
            'display_order' => 3,
        ])
            ->assertCreated()
            ->assertJsonPath('education_level.code', 'UNI');

        $this->assertDatabaseHas('education_levels', [
            'name' => 'University',
            'code' => 'UNI',
            'display_order' => 3,
        ]);
    }

    public function test_education_level_requires_name_and_code(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/education-levels', [
            'description' => 'Missing required fields',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'code']);
    }

    public function test_education_level_code_must_be_unique(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->createEducationLevel();

        $this->postJson('/api/education-levels', [
            'name' => 'Another Secondary',
            'code' => 'SEC',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_display_order_cannot_be_negative(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/education-levels', [
            'name' => 'University',
            'code' => 'UNI',
            'display_order' => -1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['display_order']);
    }

    public function test_admin_can_update_an_education_level(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $level = $this->createEducationLevel();

        $this->putJson("/api/education-levels/{$level->id}", [
            'name' => 'Updated Secondary',
        ])
            ->assertOk()
            ->assertJsonPath('education_level.name', 'Updated Secondary');

        $this->assertDatabaseHas('education_levels', [
            'id' => $level->id,
            'name' => 'Updated Secondary',
        ]);
    }

    public function test_partial_update_preserves_omitted_fields(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $level = $this->createEducationLevel();

        $this->patchJson("/api/education-levels/{$level->id}", [
            'name' => 'Updated Secondary',
        ])->assertOk();

        $this->assertDatabaseHas('education_levels', [
            'id' => $level->id,
            'name' => 'Updated Secondary',
            'code' => 'SEC',
            'description' => 'Secondary education',
            'display_order' => 1,
        ]);
    }

    public function test_education_level_can_keep_its_existing_code_when_updated(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $level = $this->createEducationLevel();

        $this->patchJson("/api/education-levels/{$level->id}", [
            'code' => 'SEC',
        ])->assertOk();

        $this->assertDatabaseHas('education_levels', [
            'id' => $level->id,
            'code' => 'SEC',
        ]);
    }

    public function test_admin_can_delete_an_education_level_without_classes(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $level = $this->createEducationLevel();

        $this->deleteJson("/api/education-levels/{$level->id}")
            ->assertOk();

        $this->assertDatabaseMissing('education_levels', [
            'id' => $level->id,
        ]);
    }

    public function test_education_level_with_assigned_classes_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $level = $this->createEducationLevel();

        $academicYear = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'is_active' => false,
        ]);

        SchoolClass::create([
            'education_level_id' => $level->id,
            'academic_year_id' => $academicYear->id,
            'education_program_id' => null,
            'specialization_id' => null,
            'section' => 'A',
        ]);

        $this->deleteJson("/api/education-levels/{$level->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('education_levels', [
            'id' => $level->id,
        ]);
    }

    public function test_education_level_has_many_classes(): void
    {
        $level = $this->createEducationLevel();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $level->classes()
        );
    }
}
