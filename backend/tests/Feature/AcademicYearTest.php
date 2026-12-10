<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AcademicYearTest extends TestCase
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

    private function createAcademicYear(array $attributes = []): AcademicYear
    {
        return AcademicYear::create(array_merge([
            'name' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_active' => false,
        ], $attributes));
    }

    public function test_unauthenticated_users_cannot_access_academic_years(): void
    {
        $this->getJson('/api/academic-years')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_manage_academic_years(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_TEACHER));

        $this->getJson('/api/academic-years')
            ->assertForbidden();
    }

    public function test_admin_can_list_academic_years(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->createAcademicYear();

        $this->getJson('/api/academic-years')
            ->assertOk()
            ->assertJsonStructure([
                'academic_years' => [
                    'data',
                ],
            ]);
    }

    public function test_admin_can_create_an_academic_year(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/academic-years', [
            'name' => '2027-2028',
            'start_date' => '2027-09-01',
            'end_date' => '2028-07-31',
            'is_active' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('academic_year.name', '2027-2028');

        $this->assertDatabaseHas('academic_years', [
            'name' => '2027-2028',
            'is_active' => true,
        ]);
    }

    public function test_academic_year_creation_rejects_invalid_data(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/academic-years', [
            'name' => '2027-2028',
            'start_date' => '2028-07-31',
            'end_date' => '2027-09-01',
        ])->assertUnprocessable()
          ->assertJsonValidationErrors(['end_date']);

        $this->postJson('/api/academic-years', [
            'name' => '',
            'start_date' => '',
            'end_date' => '',
        ])->assertUnprocessable()
          ->assertJsonValidationErrors([
              'name',
              'start_date',
              'end_date',
          ]);
    }

    public function test_academic_year_name_must_be_unique(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->createAcademicYear();

        $this->postJson('/api/academic-years', [
            'name' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_creating_a_new_active_year_deactivates_the_previous_one(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $oldYear = $this->createAcademicYear([
            'is_active' => true,
        ]);

        $this->postJson('/api/academic-years', [
            'name' => '2027-2028',
            'start_date' => '2027-09-01',
            'end_date' => '2028-07-31',
            'is_active' => true,
        ])->assertCreated();

        $this->assertDatabaseHas('academic_years', [
            'id' => $oldYear->id,
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('academic_years', [
            'name' => '2027-2028',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_an_academic_year(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $year = $this->createAcademicYear();

        $this->putJson("/api/academic-years/{$year->id}", [
            'name' => 'Updated Academic Year',
        ])
            ->assertOk()
            ->assertJsonPath(
                'academic_year.name',
                'Updated Academic Year'
            );

        $this->assertDatabaseHas('academic_years', [
            'id' => $year->id,
            'name' => 'Updated Academic Year',
        ]);
    }

    public function test_activating_an_academic_year_deactivates_the_previous_one(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $oldYear = $this->createAcademicYear([
            'is_active' => true,
        ]);

        $newYear = $this->createAcademicYear([
            'name' => '2027-2028',
            'start_date' => '2027-09-01',
            'end_date' => '2028-07-31',
            'is_active' => false,
        ]);

        $this->patchJson("/api/academic-years/{$newYear->id}", [
            'is_active' => true,
        ])->assertOk();

        $this->assertDatabaseHas('academic_years', [
            'id' => $oldYear->id,
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('academic_years', [
            'id' => $newYear->id,
            'is_active' => true,
        ]);
    }

    public function test_active_academic_year_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $year = $this->createAcademicYear([
            'is_active' => true,
        ]);

        $this->deleteJson("/api/academic-years/{$year->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('academic_years', [
            'id' => $year->id,
        ]);
    }

    public function test_admin_can_delete_an_inactive_academic_year(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $year = $this->createAcademicYear();

        $this->deleteJson("/api/academic-years/{$year->id}")
            ->assertOk();

        $this->assertDatabaseMissing('academic_years', [
            'id' => $year->id,
        ]);
    }
}
