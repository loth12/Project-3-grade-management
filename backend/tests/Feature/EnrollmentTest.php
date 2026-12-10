<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\DeliberationResult;
use App\Models\Enrollment;
use App\Models\EducationLevel;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'ADMIN'): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => Str::uuid() . '@example.com',
            'password' => 'Password123!',
            'role' => $role,
            'account_status' => 'APPROVED',
            'is_active' => true,
        ]);
    }

    private function createStudent(): Student
    {
        return Student::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'date_of_birth' => '2010-05-15',
            'gender' => 'Male',
            'place_of_birth' => 'Cotonou',
            'address' => 'Test address',
            'phone_number' => '90000000',
        ]);
    }

    private function createAcademicYear(
        string $name = '2026-2027'
    ): AcademicYear {
        return AcademicYear::create([
            'name' => $name,
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_active' => false,
        ]);
    }

    private function createSchoolClass(
        AcademicYear $academicYear
    ): SchoolClass {
        $educationLevel = EducationLevel::create([
            'name' => 'Secondary',
            'code' => Str::uuid(),
            'display_order' => 1,
        ]);

        return SchoolClass::create([
            'education_level_id' => $educationLevel->id,
            'education_program_id' => null,
            'specialization_id' => null,
            'academic_year_id' => $academicYear->id,
            'section' => 'A',
        ]);
    }

    private function createEnrollment(
        ?Student $student = null,
        ?AcademicYear $academicYear = null,
        ?SchoolClass $schoolClass = null,
        array $attributes = []
    ): Enrollment {
        $student ??= $this->createStudent();
        $academicYear ??= $this->createAcademicYear();

        $schoolClass ??= $this->createSchoolClass($academicYear);

        return Enrollment::create(array_merge([
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $academicYear->id,
            'student_matricule' => 'MAT-' . Str::upper(Str::random(8)),
            'enrollment_date' => '2026-09-15',
            'enrollment_type' => 'NEW',
            'status' => 'ACTIVE',
        ], $attributes))->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_users_cannot_list_enrollments(): void
    {
        $this->getJson('/api/enrollments')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_list_enrollments(): void
    {
        Sanctum::actingAs($this->createUser('TEACHER'));

        $this->getJson('/api/enrollments')
            ->assertForbidden();
    }

    public function test_admin_can_list_enrollments(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->createEnrollment();

        $this->getJson('/api/enrollments')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'student_id',
                        'class_id',
                        'academic_year_id',
                        'student_matricule',
                        'student',
                        'school_class',
                        'academic_year',
                    ],
                ],
            ]);
    }

    public function test_admin_can_show_an_enrollment(): void
    {
        Sanctum::actingAs($this->createUser());

        $enrollment = $this->createEnrollment();

        $this->getJson("/api/enrollments/{$enrollment->id}")
            ->assertOk()
            ->assertJsonPath('enrollment.id', $enrollment->id)
            ->assertJsonStructure([
                'enrollment' => [
                    'student',
                    'school_class',
                    'academic_year',
                ],
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Creation
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_create_an_enrollment(): void
    {
        Sanctum::actingAs($this->createUser());

        $student = $this->createStudent();
        $academicYear = $this->createAcademicYear();
        $schoolClass = $this->createSchoolClass($academicYear);

        $this->postJson('/api/enrollments', [
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $academicYear->id,
            'student_matricule' => 'MAT-001',
            'enrollment_date' => '2026-09-15',
        ])
            ->assertCreated()
            ->assertJsonPath('enrollment.student_id', $student->id)
            ->assertJsonPath('enrollment.class_id', $schoolClass->id)
            ->assertJsonPath('enrollment.academic_year_id', $academicYear->id)
            ->assertJsonPath('enrollment.enrollment_type', 'NEW')
            ->assertJsonPath('enrollment.status', 'ACTIVE');

        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'student_matricule' => 'MAT-001',
            'status' => 'ACTIVE',
        ]);
    }

    public function test_enrollment_creation_requires_mandatory_fields(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/enrollments', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'student_id',
                'class_id',
                'academic_year_id',
                'student_matricule',
                'enrollment_date',
            ]);
    }

    public function test_enrollment_requires_existing_student(): void
    {
        Sanctum::actingAs($this->createUser());

        $academicYear = $this->createAcademicYear();
        $schoolClass = $this->createSchoolClass($academicYear);

        $this->postJson('/api/enrollments', [
            'student_id' => 999999,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $academicYear->id,
            'student_matricule' => 'MAT-002',
            'enrollment_date' => '2026-09-15',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['student_id']);
    }

    public function test_enrollment_class_must_belong_to_selected_academic_year(): void
    {
        Sanctum::actingAs($this->createUser());

        $student = $this->createStudent();

        $firstYear = $this->createAcademicYear('2026-2027');
        $secondYear = $this->createAcademicYear('2027-2028');

        $schoolClass = $this->createSchoolClass($firstYear);

        $this->postJson('/api/enrollments', [
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $secondYear->id,
            'student_matricule' => 'MAT-003',
            'enrollment_date' => '2027-09-15',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['class_id']);
    }

    public function test_student_matricule_must_be_unique_within_academic_year(): void
    {
        Sanctum::actingAs($this->createUser());

        $academicYear = $this->createAcademicYear();
        $schoolClass = $this->createSchoolClass($academicYear);

        $this->createEnrollment(
            academicYear: $academicYear,
            schoolClass: $schoolClass,
            attributes: ['student_matricule' => 'MAT-004']
        );

        $this->postJson('/api/enrollments', [
            'student_id' => $this->createStudent()->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $academicYear->id,
            'student_matricule' => 'MAT-004',
            'enrollment_date' => '2026-09-15',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['student_matricule']);
    }

    public function test_same_matricule_can_be_used_in_another_academic_year(): void
    {
        Sanctum::actingAs($this->createUser());

        $firstYear = $this->createAcademicYear('2026-2027');
        $secondYear = $this->createAcademicYear('2027-2028');

        $firstClass = $this->createSchoolClass($firstYear);
        $secondClass = $this->createSchoolClass($secondYear);

        $this->createEnrollment(
            academicYear: $firstYear,
            schoolClass: $firstClass,
            attributes: ['student_matricule' => 'MAT-005']
        );

        $response = $this->postJson('/api/enrollments', [
            'student_id' => $this->createStudent()->id,
            'class_id' => $secondClass->id,
            'academic_year_id' => $secondYear->id,
            'student_matricule' => 'MAT-005',
            'enrollment_date' => '2027-09-15',
        ]);

        $response->assertCreated();
    }

    public function test_active_enrollment_cannot_have_an_end_date(): void
    {
        Sanctum::actingAs($this->createUser());

        $student = $this->createStudent();
        $academicYear = $this->createAcademicYear();
        $schoolClass = $this->createSchoolClass($academicYear);

        $this->postJson('/api/enrollments', [
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $academicYear->id,
            'student_matricule' => 'MAT-006',
            'enrollment_date' => '2026-09-15',
            'status' => 'ACTIVE',
            'ended_at' => '2027-01-15',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ended_at']);
    }

    public function test_completed_enrollment_requires_an_end_date(): void
    {
        Sanctum::actingAs($this->createUser());

        $student = $this->createStudent();
        $academicYear = $this->createAcademicYear();
        $schoolClass = $this->createSchoolClass($academicYear);

        $this->postJson('/api/enrollments', [
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $academicYear->id,
            'student_matricule' => 'MAT-007',
            'enrollment_date' => '2026-09-15',
            'status' => 'COMPLETED',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ended_at']);
    }

    public function test_end_date_cannot_precede_enrollment_date(): void
    {
        Sanctum::actingAs($this->createUser());

        $student = $this->createStudent();
        $academicYear = $this->createAcademicYear();
        $schoolClass = $this->createSchoolClass($academicYear);

        $this->postJson('/api/enrollments', [
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $academicYear->id,
            'student_matricule' => 'MAT-008',
            'enrollment_date' => '2026-09-15',
            'status' => 'COMPLETED',
            'ended_at' => '2026-09-10',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ended_at']);
    }

    public function test_invalid_enrollment_type_is_rejected(): void
    {
        Sanctum::actingAs($this->createUser());

        $student = $this->createStudent();
        $academicYear = $this->createAcademicYear();
        $schoolClass = $this->createSchoolClass($academicYear);

        $this->postJson('/api/enrollments', [
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $academicYear->id,
            'student_matricule' => 'MAT-009',
            'enrollment_date' => '2026-09-15',
            'enrollment_type' => 'INVALID',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['enrollment_type']);
    }

    /*
    |--------------------------------------------------------------------------
    | Updating
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_update_an_enrollment(): void
    {
        Sanctum::actingAs($this->createUser());

        $enrollment = $this->createEnrollment();

        $this->putJson("/api/enrollments/{$enrollment->id}", [
            'student_matricule' => 'MAT-UPDATED',
        ])
            ->assertOk()
            ->assertJsonPath('enrollment.student_matricule', 'MAT-UPDATED');

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
            'student_matricule' => 'MAT-UPDATED',
        ]);
    }

    public function test_admin_can_partially_update_an_enrollment(): void
    {
        Sanctum::actingAs($this->createUser());

        $enrollment = $this->createEnrollment();

        $this->patchJson("/api/enrollments/{$enrollment->id}", [
            'enrollment_type' => 'RE_ENROLLMENT',
        ])
            ->assertOk()
            ->assertJsonPath('enrollment.enrollment_type', 'RE_ENROLLMENT');
    }

    public function test_admin_can_complete_an_active_enrollment(): void
    {
        Sanctum::actingAs($this->createUser());

        $enrollment = $this->createEnrollment();

        $this->patchJson("/api/enrollments/{$enrollment->id}", [
            'status' => 'COMPLETED',
            'ended_at' => '2027-06-30',
        ])
            ->assertOk()
            ->assertJsonPath('enrollment.status', 'COMPLETED')
            ->assertJsonPath('enrollment.ended_at', '2027-06-30T00:00:00.000000Z');
    }

    public function test_admin_can_reactivate_an_enrollment(): void
    {
        Sanctum::actingAs($this->createUser());

        $enrollment = $this->createEnrollment(
            attributes: [
                'status' => 'COMPLETED',
                'ended_at' => '2027-06-30',
            ]
        );

        $this->patchJson("/api/enrollments/{$enrollment->id}", [
            'status' => 'ACTIVE',
            'ended_at' => null,
        ])
            ->assertOk()
            ->assertJsonPath('enrollment.status', 'ACTIVE')
            ->assertJsonPath('enrollment.ended_at', null);
    }

    public function test_reactivation_requires_explicit_null_end_date(): void
    {
        Sanctum::actingAs($this->createUser());

        $enrollment = $this->createEnrollment(
            attributes: [
                'status' => 'COMPLETED',
                'ended_at' => '2027-06-30',
            ]
        );

        $this->patchJson("/api/enrollments/{$enrollment->id}", [
            'status' => 'ACTIVE',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ended_at']);
    }

    public function test_changing_academic_year_requires_new_class_and_matricule(): void
    {
        Sanctum::actingAs($this->createUser());

        $enrollment = $this->createEnrollment();

        $newYear = $this->createAcademicYear('2027-2028');

        $this->patchJson("/api/enrollments/{$enrollment->id}", [
            'academic_year_id' => $newYear->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'class_id',
                'student_matricule',
            ]);
    }

    public function test_admin_can_change_academic_year_with_matching_class_and_matricule(): void
    {
        Sanctum::actingAs($this->createUser());

        $enrollment = $this->createEnrollment();

        $newYear = $this->createAcademicYear('2027-2028');
        $newClass = $this->createSchoolClass($newYear);

        $this->patchJson("/api/enrollments/{$enrollment->id}", [
            'academic_year_id' => $newYear->id,
            'class_id' => $newClass->id,
            'student_matricule' => 'MAT-NEW-YEAR',
        ])
            ->assertOk()
            ->assertJsonPath('enrollment.academic_year_id', $newYear->id)
            ->assertJsonPath('enrollment.class_id', $newClass->id)
            ->assertJsonPath('enrollment.student_matricule', 'MAT-NEW-YEAR');
    }

    public function test_enrollment_date_cannot_be_changed_to_after_existing_end_date(): void
    {
        Sanctum::actingAs($this->createUser());

        $enrollment = $this->createEnrollment(
            attributes: [
                'status' => 'COMPLETED',
                'ended_at' => '2027-03-01',
            ]
        );

        $this->patchJson("/api/enrollments/{$enrollment->id}", [
            'enrollment_date' => '2027-04-01',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ended_at']);
    }

    /*
    |--------------------------------------------------------------------------
    | Deletion
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_delete_an_enrollment_without_dependencies(): void
    {
        Sanctum::actingAs($this->createUser());

        $enrollment = $this->createEnrollment();

        $this->deleteJson("/api/enrollments/{$enrollment->id}")
            ->assertOk()
            ->assertJson([
                'message' => 'Enrollment deleted successfully.',
            ]);

        $this->assertDatabaseMissing('enrollments', [
            'id' => $enrollment->id,
        ]);
    }

    public function test_enrollment_with_deliberation_result_cannot_be_deleted(): void
    {
        Sanctum::actingAs($admin = $this->createUser());

        $enrollment = $this->createEnrollment();
        $academicPeriod = AcademicPeriod::create([
            'academic_year_id' => $enrollment->academic_year_id,
            'name' => 'First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-20',
        ]);

        $deliberationId = DB::table('deliberations')->insertGetId([
            'academic_period_id' => $academicPeriod->id,
            'class_id' => $enrollment->class_id,
            'conducted_by' => $admin->id,
            'deliberation_date' => '2026-12-21',
            'status' => 'COMPLETED',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $reviewer = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'account_status' => User::STATUS_APPROVED,
        ]);

        DB::table('deliberation_results')->insert([
            'deliberation_id' => $deliberationId,
            'enrollment_id' => $enrollment->id,
            'average' => 14.50,
            'decision' => 'PASSED',
            'status' => 'APPROVED',
            'submitted_by' => null,
            'class_subject_id' => null,
            'validated_by' => $reviewer->id,
            'validated_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);


        $this->deleteJson("/api/enrollments/{$enrollment->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
        ]);
    }

    public function test_enrollment_with_report_card_cannot_be_deleted(): void
    {
        Sanctum::actingAs($admin = $this->createUser());

        $enrollment = $this->createEnrollment();

        $academicPeriod = AcademicPeriod::create([
            'academic_year_id' => $enrollment->academic_year_id,
            'name' => 'First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-20',
        ]);

        DB::table('report_cards')->insert([
            'enrollment_id' => $enrollment->id,
            'academic_period_id' => $academicPeriod->id,
            'published_by' => null,
            'status' => 'DRAFT',
            'published_at' => null,
            'overall_average' => null,
            'class_rank' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deleteJson("/api/enrollments/{$enrollment->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Model relationships
    |--------------------------------------------------------------------------
    */

    public function test_enrollment_belongs_to_student(): void
    {
        $enrollment = $this->createEnrollment();

        $this->assertInstanceOf(
            Student::class,
            $enrollment->student
        );
    }

    public function test_enrollment_belongs_to_school_class(): void
    {
        $enrollment = $this->createEnrollment();

        $this->assertInstanceOf(
            SchoolClass::class,
            $enrollment->schoolClass
        );
    }

    public function test_enrollment_belongs_to_academic_year(): void
    {
        $enrollment = $this->createEnrollment();

        $this->assertInstanceOf(
            AcademicYear::class,
            $enrollment->academicYear
        );
    }
}
