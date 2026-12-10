<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AcademicPeriodTest extends TestCase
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
            'is_active' => true,
        ], $attributes));
    }

    private function createAcademicPeriod(
        AcademicYear $academicYear,
        array $attributes = []
    ): AcademicPeriod {
        return AcademicPeriod::create(array_merge([
            'academic_year_id' => $academicYear->id,
            'name' => 'First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-31',
        ], $attributes));
    }

    public function test_unauthenticated_users_cannot_access_academic_periods(): void
    {
        $this->getJson('/api/academic-periods')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_manage_academic_periods(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_TEACHER));

        $this->getJson('/api/academic-periods')
            ->assertForbidden();
    }

    public function test_admin_can_list_academic_periods(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $year = $this->createAcademicYear();
        $this->createAcademicPeriod($year);

        $this->getJson('/api/academic-periods')
            ->assertOk()
            ->assertJsonStructure([
                'academic_periods' => [
                    'data',
                ],
            ]);
    }

    public function test_admin_can_create_an_academic_period(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $year = $this->createAcademicYear();

        $this->postJson('/api/academic-periods', [
            'academic_year_id' => $year->id,
            'name' => 'Second Term',
            'start_date' => '2027-01-01',
            'end_date' => '2027-04-30',
        ])
            ->assertCreated()
            ->assertJsonPath('academic_period.name', 'Second Term');

        $this->assertDatabaseHas('academic_periods', [
            'academic_year_id' => $year->id,
            'name' => 'Second Term',
        ]);
    }

    public function test_academic_period_requires_an_existing_academic_year(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/academic-periods', [
            'academic_year_id' => 999999,
            'name' => 'First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-31',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['academic_year_id']);
    }

    public function test_academic_period_name_must_be_unique_within_its_year(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $year = $this->createAcademicYear();
        $this->createAcademicPeriod($year);

        $this->postJson('/api/academic-periods', [
            'academic_year_id' => $year->id,
            'name' => 'First Term',
            'start_date' => '2027-01-01',
            'end_date' => '2027-04-30',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_same_period_name_is_allowed_in_different_academic_years(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $firstYear = $this->createAcademicYear();

        $secondYear = $this->createAcademicYear([
            'name' => '2027-2028',
            'start_date' => '2027-09-01',
            'end_date' => '2028-07-31',
            'is_active' => false,
        ]);

        $this->createAcademicPeriod($firstYear);

        $this->postJson('/api/academic-periods', [
            'academic_year_id' => $secondYear->id,
            'name' => 'First Term',
            'start_date' => '2027-09-01',
            'end_date' => '2027-12-31',
        ])->assertCreated();
    }

    public function test_period_dates_must_fall_within_academic_year(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $year = $this->createAcademicYear();

        $this->postJson('/api/academic-periods', [
            'academic_year_id' => $year->id,
            'name' => 'Invalid Term',
            'start_date' => '2026-08-01',
            'end_date' => '2027-08-01',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'start_date',
                'end_date',
            ]);
    }

    public function test_period_end_date_must_be_after_start_date(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $year = $this->createAcademicYear();

        $this->postJson('/api/academic-periods', [
            'academic_year_id' => $year->id,
            'name' => 'Invalid Term',
            'start_date' => '2026-11-01',
            'end_date' => '2026-10-01',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_date']);
    }

    public function test_academic_periods_cannot_overlap_within_the_same_year(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $year = $this->createAcademicYear();
        $this->createAcademicPeriod($year);

        $this->postJson('/api/academic-periods', [
            'academic_year_id' => $year->id,
            'name' => 'Second Term',
            'start_date' => '2026-12-15',
            'end_date' => '2027-04-30',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_date']);
    }

    public function test_admin_can_update_an_academic_period(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $year = $this->createAcademicYear();
        $period = $this->createAcademicPeriod($year);

        $this->patchJson("/api/academic-periods/{$period->id}", [
            'name' => 'Updated First Term',
        ])
            ->assertOk()
            ->assertJsonPath('academic_period.name', 'Updated First Term');

        $this->assertDatabaseHas('academic_periods', [
            'id' => $period->id,
            'name' => 'Updated First Term',
        ]);
    }

    public function test_partial_update_preserves_omitted_period_fields(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $year = $this->createAcademicYear();
        $period = $this->createAcademicPeriod($year);

        $this->patchJson("/api/academic-periods/{$period->id}", [
            'name' => 'Updated First Term',
        ])->assertOk();

        $this->assertDatabaseHas('academic_periods', [
            'id' => $period->id,
            'academic_year_id' => $year->id,
            'name' => 'Updated First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-31',
        ]);
    }

    public function test_admin_can_delete_an_academic_period_without_dependencies(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $year = $this->createAcademicYear();
        $period = $this->createAcademicPeriod($year);

        $this->deleteJson("/api/academic-periods/{$period->id}")
            ->assertOk();

        $this->assertDatabaseMissing('academic_periods', [
            'id' => $period->id,
        ]);
    }

    public function test_academic_period_model_belongs_to_academic_year(): void
    {
        $year = $this->createAcademicYear();
        $period = $this->createAcademicPeriod($year);

        $this->assertInstanceOf(AcademicYear::class, $period->academicYear);
        $this->assertSame($year->id, $period->academicYear->id);
    }
}
