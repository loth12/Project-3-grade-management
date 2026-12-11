<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\Deliberation;
use App\Models\DeliberationResult;
use App\Models\EducationLevel;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeliberationTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Authentication and authorization
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_users_cannot_list_deliberations(): void
    {
        $this->getJson('/api/deliberations')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_list_deliberations(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_TEACHER));

        $this->getJson('/api/deliberations')
            ->assertForbidden();
    }


    public function test_non_admin_users_cannot_create_deliberations(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_TEACHER));

        [$period, $schoolClass] = $this->createPeriodAndClass();

        $this->postJson('/api/deliberations', [
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'deliberation_date' => '2026-12-15',
            'status' => 'DRAFT',
        ])->assertForbidden();
    }


    /*
    |--------------------------------------------------------------------------
    | Listing and viewing deliberations
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_list_deliberations(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        $deliberation = $this->createDeliberation();

        $response = $this->getJson('/api/deliberations');

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $deliberation->id,
                'status' => 'DRAFT',
            ]);
    }

    public function test_admin_can_show_a_deliberation(): void
    {
        Sanctum::actingAs($this->createUser());

        $deliberation = $this->createDeliberation();

        $this->getJson("/api/deliberations/{$deliberation->id}")
            ->assertOk()
            ->assertJsonFragment([
                'id' => $deliberation->id,
                'academic_period_id' => $deliberation->academic_period_id,
                'class_id' => $deliberation->class_id,
                'conducted_by' => $deliberation->conducted_by,
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Creating deliberations
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_create_a_deliberation(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        [$period, $schoolClass] = $this->createPeriodAndClass();

        $response = $this->postJson('/api/deliberations', [
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'deliberation_date' => '2026-12-15',
            'status' => 'DRAFT',
            'comments' => 'End of term deliberation.',
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('deliberations', [
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'conducted_by' => $admin->id,
            'deliberation_date' => '2026-12-15',
            'status' => 'DRAFT',
            'comments' => 'End of term deliberation.',
        ]);
    }

    public function test_conducted_by_is_assigned_from_the_authenticated_admin(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        [$period, $schoolClass] = $this->createPeriodAndClass();

        $this->postJson('/api/deliberations', [
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'deliberation_date' => '2026-12-15',
            'status' => 'DRAFT',
        ])->assertCreated();

        $this->assertDatabaseHas('deliberations', [
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'conducted_by' => $admin->id,
        ]);
    }

    public function test_required_fields_are_validated_when_creating_a_deliberation(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/deliberations', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'academic_period_id',
                'class_id',
                'deliberation_date',
                'status',
            ]);
    }

    public function test_academic_period_must_exist_when_creating_a_deliberation(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/deliberations', [
            'academic_period_id' => 999999,
            'class_id' => 999999,
            'deliberation_date' => '2026-12-15',
            'status' => 'DRAFT',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'academic_period_id',
                'class_id',
            ]);
    }

    public function test_invalid_status_is_rejected_when_creating_a_deliberation(): void
    {
        Sanctum::actingAs($this->createUser());

        [$period, $schoolClass] = $this->createPeriodAndClass();

        $this->postJson('/api/deliberations', [
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'deliberation_date' => '2026-12-15',
            'status' => 'PENDING',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_deliberations_must_be_created_as_drafts(): void
    {
        Sanctum::actingAs($this->createUser());
        [$period, $schoolClass] = $this->createPeriodAndClass();

        $this->postJson('/api/deliberations', [
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'deliberation_date' => '2026-12-15',
            'status' => 'COMPLETED',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_conducted_by_cannot_be_submitted_by_the_client(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        [$period, $schoolClass] = $this->createPeriodAndClass();

        $this->postJson('/api/deliberations', [
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'conducted_by' => $admin->id,
            'deliberation_date' => '2026-12-15',
            'status' => 'DRAFT',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('conducted_by');
    }

    public function test_a_class_cannot_have_two_deliberations_for_the_same_period(): void
    {
        Sanctum::actingAs($this->createUser());

        $existing = $this->createDeliberation();

        $this->postJson('/api/deliberations', [
            'academic_period_id' => $existing->academic_period_id,
            'class_id' => $existing->class_id,
            'deliberation_date' => '2026-12-16',
            'status' => 'DRAFT',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('class_id');
    }

    public function test_period_and_class_must_belong_to_the_same_academic_year(): void
    {
        Sanctum::actingAs($this->createUser());

        $yearOne = $this->createAcademicYear('2026-2027');
        $period = $this->createAcademicPeriod($yearOne);

        $yearTwo = $this->createAcademicYear('2027-2028');
        $schoolClass = $this->createSchoolClass($yearTwo);

        $this->postJson('/api/deliberations', [
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'deliberation_date' => '2026-12-15',
            'status' => 'DRAFT',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('academic_period_id');
    }

    public function test_deliberation_date_must_be_within_the_academic_period(): void
    {
        Sanctum::actingAs($this->createUser());

        [$period, $schoolClass] = $this->createPeriodAndClass();

        $this->postJson('/api/deliberations', [
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'deliberation_date' => '2027-01-15',
            'status' => 'DRAFT',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('deliberation_date');
    }

    /*
    |--------------------------------------------------------------------------
    | Updating deliberations
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_update_a_deliberation(): void
    {
        Sanctum::actingAs($this->createUser());

        $deliberation = $this->createDeliberation();

        $this->putJson("/api/deliberations/{$deliberation->id}", [
            'academic_period_id' => $deliberation->academic_period_id,
            'class_id' => $deliberation->class_id,
            'deliberation_date' => '2026-12-16',
            'status' => 'DRAFT',
            'comments' => 'Deliberation completed.',
        ])->assertOk();

        $this->assertDatabaseHas('deliberations', [
            'id' => $deliberation->id,
            'status' => 'DRAFT',
            'comments' => 'Deliberation completed.',
            'deliberation_date' => '2026-12-16',
        ]);
    }

    public function test_admin_can_partially_update_a_deliberation(): void
    {
        Sanctum::actingAs($this->createUser());

        $deliberation = $this->createDeliberation();

        $this->patchJson("/api/deliberations/{$deliberation->id}", [
            'comments' => 'Updated comments.',
        ])->assertOk();

        $this->assertDatabaseHas('deliberations', [
            'id' => $deliberation->id,
            'comments' => 'Updated comments.',
            'status' => 'DRAFT',
        ]);
    }

    public function test_deliberation_cannot_be_completed_while_proposals_are_pending(): void
    {
        Sanctum::actingAs($this->createUser());
        $deliberation = $this->createDeliberation();
        $enrollment = $this->createEnrollmentForDeliberation($deliberation);
        $teacher = $this->createUser(User::ROLE_TEACHER);
        $subjectId = DB::table('subjects')->insertGetId([
            'name' => 'Mathematics',
            'code' => Str::upper(Str::random(8)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $classSubjectId = DB::table('class_subjects')->insertGetId([
            'class_id' => $deliberation->class_id,
            'subject_id' => $subjectId,
            'coefficient' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('deliberation_results')->insert([
            'deliberation_id' => $deliberation->id,
            'enrollment_id' => $enrollment->id,
            'class_subject_id' => $classSubjectId,
            'average' => 12,
            'decision' => null,
            'comments' => null,
            'submitted_by' => $teacher->id,
            'status' => 'PENDING',
            'validated_by' => null,
            'validated_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->patchJson("/api/deliberations/{$deliberation->id}", [
            'status' => 'COMPLETED',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('deliberation_result');

        $this->assertDatabaseHas('deliberations', [
            'id' => $deliberation->id,
            'status' => 'DRAFT',
        ]);
    }

    public function test_deliberation_cannot_be_completed_until_every_enrollment_has_an_official_result(): void
    {
        Sanctum::actingAs($this->createUser());
        $deliberation = $this->createDeliberation();
        $this->createEnrollmentForDeliberation($deliberation);

        $this->patchJson("/api/deliberations/{$deliberation->id}", [
            'status' => 'COMPLETED',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('deliberation_result');

        $this->assertDatabaseHas('deliberations', [
            'id' => $deliberation->id,
            'status' => 'DRAFT',
        ]);
    }

    public function test_admin_can_complete_a_deliberation_after_all_official_results_are_approved(): void
    {
        Sanctum::actingAs($this->createUser());
        $deliberation = $this->createDeliberation();
        $this->createOfficialResult($deliberation);

        $this->patchJson("/api/deliberations/{$deliberation->id}", [
            'status' => 'COMPLETED',
        ])->assertOk()
            ->assertJsonPath('deliberation.status', 'COMPLETED');

        $this->assertDatabaseHas('deliberations', [
            'id' => $deliberation->id,
            'status' => 'COMPLETED',
        ]);
    }

    public function test_update_rejects_a_duplicate_class_and_period_combination(): void
    {
        Sanctum::actingAs($this->createUser());

        $year = $this->createAcademicYear();

        $firstPeriod = $this->createAcademicPeriod(
            $year,
            'First Term',
            '2026-09-01',
            '2026-12-20'
        );

        $secondPeriod = $this->createAcademicPeriod(
            $year,
            'Second Term',
            '2027-01-01',
            '2027-04-30'
        );

        $schoolClass = $this->createSchoolClass($year);

        $first = $this->createDeliberation(
            $firstPeriod,
            $schoolClass,
            null,
            ['deliberation_date' => '2026-12-15']
        );

        $this->createDeliberation(
            $secondPeriod,
            $schoolClass,
            null,
            ['deliberation_date' => '2027-01-15']
        );

        $this->patchJson("/api/deliberations/{$first->id}", [
            'academic_period_id' => $secondPeriod->id,
            'deliberation_date' => '2027-01-15',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('class_id');
    }

    public function test_update_rejects_a_class_from_another_academic_year(): void
    {
        Sanctum::actingAs($this->createUser());

        $deliberation = $this->createDeliberation();

        $otherYear = $this->createAcademicYear('2027-2028');
        $otherClass = $this->createSchoolClass($otherYear);

        $this->patchJson("/api/deliberations/{$deliberation->id}", [
            'class_id' => $otherClass->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('academic_period_id');
    }

    public function test_update_rejects_a_date_outside_the_academic_period(): void
    {
        Sanctum::actingAs($this->createUser());

        $deliberation = $this->createDeliberation();

        $this->patchJson("/api/deliberations/{$deliberation->id}", [
            'deliberation_date' => '2027-01-15',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('deliberation_date');
    }

    public function test_class_cannot_be_changed_after_results_exist(): void
    {
        Sanctum::actingAs($this->createUser());

        $deliberation = $this->createDeliberation();
        $this->createOfficialResult($deliberation);

        $otherClass = $this->createSchoolClass(
            $deliberation->schoolClass->academicYear
        );

        $this->patchJson("/api/deliberations/{$deliberation->id}", [
            'class_id' => $otherClass->id,
        ])->assertStatus(409);

        $this->assertDatabaseHas('deliberations', [
            'id' => $deliberation->id,
            'class_id' => $deliberation->class_id,
        ]);
    }

    public function test_academic_period_cannot_be_changed_after_results_exist(): void
    {
        Sanctum::actingAs($this->createUser());

        $deliberation = $this->createDeliberation();
        $this->createOfficialResult($deliberation);

        $year = $deliberation->schoolClass->academicYear;

        $otherPeriod = $this->createAcademicPeriod(
            $year,
            'Second Term',
            '2027-01-01',
            '2027-04-30'
        );

        $this->patchJson("/api/deliberations/{$deliberation->id}", [
            'academic_period_id' => $otherPeriod->id,
            'deliberation_date' => '2027-01-15',
        ])->assertStatus(409);

        $this->assertDatabaseHas('deliberations', [
            'id' => $deliberation->id,
            'academic_period_id' => $deliberation->academic_period_id,
        ]);
    }

    public function test_other_fields_can_be_updated_when_results_exist(): void
    {
        Sanctum::actingAs($this->createUser());

        $deliberation = $this->createDeliberation();
        $this->createOfficialResult($deliberation);

        $this->patchJson("/api/deliberations/{$deliberation->id}", [
            'comments' => 'Results reviewed.',
            'status' => 'COMPLETED',
        ])->assertOk();

        $this->assertDatabaseHas('deliberations', [
            'id' => $deliberation->id,
            'comments' => 'Results reviewed.',
            'status' => 'COMPLETED',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Deleting deliberations
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_delete_a_deliberation_without_results(): void
    {
        Sanctum::actingAs($this->createUser());

        $deliberation = $this->createDeliberation();

        $this->deleteJson("/api/deliberations/{$deliberation->id}")
            ->assertSuccessful();

        $this->assertDatabaseMissing('deliberations', [
            'id' => $deliberation->id,
        ]);
    }

    public function test_deliberation_cannot_be_deleted_when_results_exist(): void
    {
        Sanctum::actingAs($this->createUser());

        $deliberation = $this->createDeliberation();
        $this->createOfficialResult($deliberation);

        $this->deleteJson("/api/deliberations/{$deliberation->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('deliberations', [
            'id' => $deliberation->id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Model relationships
    |--------------------------------------------------------------------------
    */

    public function test_deliberation_belongs_to_an_academic_period(): void
    {
        $deliberation = $this->createDeliberation();

        $this->assertInstanceOf(
            AcademicPeriod::class,
            $deliberation->academicPeriod
        );

        $this->assertEquals(
            $deliberation->academic_period_id,
            $deliberation->academicPeriod->id
        );
    }

    public function test_deliberation_belongs_to_a_school_class(): void
    {
        $deliberation = $this->createDeliberation();

        $this->assertInstanceOf(
            SchoolClass::class,
            $deliberation->schoolClass
        );

        $this->assertEquals(
            $deliberation->class_id,
            $deliberation->schoolClass->id
        );
    }

    public function test_deliberation_belongs_to_a_conductor(): void
    {
        $deliberation = $this->createDeliberation();

        $this->assertInstanceOf(
            User::class,
            $deliberation->conductor
        );

        $this->assertEquals(
            $deliberation->conducted_by,
            $deliberation->conductor->id
        );
    }

    public function test_deliberation_has_many_deliberation_results(): void
    {
        $deliberation = $this->createDeliberation();
        $this->createOfficialResult($deliberation);

        $this->assertInstanceOf(
            DeliberationResult::class,
            $deliberation->deliberationResults()->first()
        );

        $this->assertCount(1, $deliberation->deliberationResults);
    }

    /*
    |--------------------------------------------------------------------------
    | Test helpers
    |--------------------------------------------------------------------------
    */

    private function createUser(string $role = User::ROLE_ADMIN): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => Str::uuid() . '@example.com',
            'password' => 'Password123!',
            'role' => $role,
            'account_status' => User::STATUS_APPROVED,
            'is_active' => true,
        ]);
    }

    private function createAcademicYear(
        string $name = '2026-2027'
    ): AcademicYear {
        return AcademicYear::create([
            'name' => $name . '-' . Str::random(5),
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_active' => false,
        ]);
    }

    private function createAcademicPeriod(
        AcademicYear $year,
        string $name = 'First Term',
        string $startDate = '2026-09-01',
        string $endDate = '2026-12-20'
    ): AcademicPeriod {
        return AcademicPeriod::create([
            'academic_year_id' => $year->id,
            'name' => $name,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
    }

    private function createSchoolClass(
        AcademicYear $year
    ): SchoolClass {
        $educationLevel = EducationLevel::create([
            'name' => 'Secondary ' . Str::random(5),
            'code' => Str::upper(Str::random(8)),
            'description' => 'Test education level.',
            'display_order' => 1,
        ]);

        return SchoolClass::create([
            'education_level_id' => $educationLevel->id,
            'education_program_id' => null,
            'specialization_id' => null,
            'academic_year_id' => $year->id,
            'section' => Str::upper(Str::random(4)),
        ]);
    }

    private function createPeriodAndClass(): array
    {
        $year = $this->createAcademicYear();

        $period = $this->createAcademicPeriod($year);
        $schoolClass = $this->createSchoolClass($year);

        return [$period, $schoolClass];
    }

    private function createDeliberation(
        ?AcademicPeriod $period = null,
        ?SchoolClass $schoolClass = null,
        ?User $conductor = null,
        array $attributes = []
    ): Deliberation {
        if (!$period) {
            $year = $this->createAcademicYear();
            $period = $this->createAcademicPeriod($year);
        }

        if (!$schoolClass) {
            $schoolClass = $this->createSchoolClass(
                $period->academicYear
            );
        }

        if (!$conductor) {
            $conductor = $this->createUser();
        }

        $date = Carbon::parse($period->start_date)
            ->addDays(5)
            ->toDateString();

        return Deliberation::create(array_merge([
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'conducted_by' => $conductor->id,
            'deliberation_date' => $date,
            'status' => 'DRAFT',
            'comments' => null,
        ], $attributes));
    }

    private function createOfficialResult(
        Deliberation $deliberation
    ): Enrollment {
        $adminReviewer = $this->createUser();
        $enrollment = $this->createEnrollmentForDeliberation($deliberation);

        DB::table('deliberation_results')->insert([
            'deliberation_id' => $deliberation->id,
            'enrollment_id' => $enrollment->id,
            'class_subject_id' => null,
            'average' => 14.50,
            'decision' => 'PASSED',
            'comments' => null,
            'submitted_by' => null,
            'status' => 'APPROVED',
            'validated_by' => $adminReviewer->id,
            'validated_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $enrollment;
    }

    private function createEnrollmentForDeliberation(Deliberation $deliberation): Enrollment
    {
        $schoolClass = $deliberation->schoolClass;
        $student = Student::create([
            'first_name' => 'Test',
            'last_name' => 'Student',
            'date_of_birth' => '2010-05-15',
            'gender' => 'Male',
            'place_of_birth' => 'Porto-Novo',
            'address' => 'Test address',
            'phone_number' => null,
        ]);

        return Enrollment::create([
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $schoolClass->academic_year_id,
            'student_matricule' => 'TEST-' . Str::upper(Str::random(10)),
            'enrollment_date' => '2026-09-01',
            'ended_at' => null,
            'enrollment_type' => 'NEW',
            'status' => 'ACTIVE',
        ]);
    }
}
