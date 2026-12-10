<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentTest extends TestCase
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

    private function createStudent(array $attributes = []): Student
    {
        return Student::create(array_merge([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'date_of_birth' => '2005-05-15',
            'gender' => 'Male',
            'place_of_birth' => 'Cotonou',
            'address' => '123 Main Street',
            'phone_number' => '97000000',
        ], $attributes));
    }

    public function test_unauthenticated_users_cannot_access_students(): void
    {
        $this->getJson('/api/students')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_manage_students(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_TEACHER));

        $this->getJson('/api/students')
            ->assertForbidden();
    }

    public function test_admin_can_list_students(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $first = $this->createStudent([
            'first_name' => 'Alice',
            'last_name' => 'Johnson',
        ]);

        $second = $this->createStudent([
            'first_name' => 'Bob',
            'last_name' => 'Smith',
        ]);

        DB::table('students')
            ->where('id', $second->id)
            ->update([
                'created_at' => now()->addSecond(),
        ]);

        $this->getJson('/api/students')
            ->assertOk()
            ->assertJsonPath('students.data.0.id', $second->id)
            ->assertJsonPath('students.data.1.id', $first->id);
    }

    public function test_admin_can_create_a_student(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/students', [
            'first_name' => 'Alice',
            'last_name' => 'Johnson',
            'date_of_birth' => '2006-03-20',
            'gender' => 'Female',
            'place_of_birth' => 'Porto-Novo',
            'address' => '456 School Road',
            'phone_number' => '96000000',
        ])
            ->assertCreated()
            ->assertJsonPath('student.first_name', 'Alice')
            ->assertJsonPath('student.last_name', 'Johnson');

        $this->assertDatabaseHas('students', [
            'first_name' => 'Alice',
            'last_name' => 'Johnson',
            'gender' => 'Female',
        ]);
    }

    public function test_student_requires_all_mandatory_fields(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/students', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'first_name',
                'last_name',
                'date_of_birth',
                'gender',
                'place_of_birth',
                'address',
            ]);
    }

    public function test_student_date_of_birth_must_be_in_the_past(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/students', [
            'first_name' => 'Alice',
            'last_name' => 'Johnson',
            'date_of_birth' => now()->addDay()->toDateString(),
            'gender' => 'Female',
            'place_of_birth' => 'Cotonou',
            'address' => '456 School Road',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_of_birth']);
    }

    public function test_student_gender_must_be_male_or_female(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/students', [
            'first_name' => 'Alex',
            'last_name' => 'Smith',
            'date_of_birth' => '2005-05-15',
            'gender' => 'Other',
            'place_of_birth' => 'Cotonou',
            'address' => '123 Main Street',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['gender']);
    }

    public function test_phone_number_is_optional(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/students', [
            'first_name' => 'Alice',
            'last_name' => 'Johnson',
            'date_of_birth' => '2006-03-20',
            'gender' => 'Female',
            'place_of_birth' => 'Porto-Novo',
            'address' => '456 School Road',
        ])
            ->assertCreated();

        $this->assertDatabaseHas('students', [
            'first_name' => 'Alice',
            'phone_number' => null,
        ]);
    }

    public function test_user_id_cannot_be_assigned_during_student_creation(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/students', [
            'user_id' => $this->createUser(User::ROLE_STUDENT)->id,
            'first_name' => 'Alice',
            'last_name' => 'Johnson',
            'date_of_birth' => '2006-03-20',
            'gender' => 'Female',
            'place_of_birth' => 'Cotonou',
            'address' => '456 School Road',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id']);
    }

    public function test_admin_can_view_a_student(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();

        $this->getJson("/api/students/{$student->id}")
            ->assertOk()
            ->assertJsonPath('student.id', $student->id)
            ->assertJsonPath('student.first_name', 'John');
    }

    public function test_admin_can_update_a_student(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();

        $this->putJson("/api/students/{$student->id}", [
            'first_name' => 'Jonathan',
            'last_name' => 'Doe',
        ])
            ->assertOk()
            ->assertJsonPath('student.first_name', 'Jonathan');

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'first_name' => 'Jonathan',
        ]);
    }

    public function test_partial_update_preserves_omitted_student_fields(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();

        $this->patchJson("/api/students/{$student->id}", [
            'first_name' => 'Jonathan',
        ])->assertOk();

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'first_name' => 'Jonathan',
            'last_name' => 'Doe',
            'gender' => 'Male',
            'place_of_birth' => 'Cotonou',
            'address' => '123 Main Street',
        ]);
    }

    public function test_user_id_cannot_be_changed_during_student_update(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();

        $this->patchJson("/api/students/{$student->id}", [
            'user_id' => $this->createUser(User::ROLE_STUDENT)->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id']);
    }

    public function test_admin_can_delete_a_student_without_dependencies(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();

        $this->deleteJson("/api/students/{$student->id}")
            ->assertOk();

        $this->assertDatabaseMissing('students', [
            'id' => $student->id,
        ]);
    }

    public function test_student_with_enrollments_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();

        $academicYear = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'is_active' => false,
        ]);

        DB::table('enrollments')->insert([
            'student_id' => $student->id,
            'class_id' => DB::table('classes')->insertGetId([
                'education_level_id' => DB::table('education_levels')->insertGetId([
                    'name' => 'Secondary',
                    'code' => 'SEC',
                    'description' => 'Secondary education',
                    'display_order' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]),
                'academic_year_id' => $academicYear->id,
                'section' => 'A',
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            'academic_year_id' => $academicYear->id,
            'student_matricule' => 'STU-2026-001',
            'enrollment_date' => '2026-09-01',
            'ended_at' => null,
            'enrollment_type' => 'NEW',
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deleteJson("/api/students/{$student->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
        ]);
    }

    public function test_student_with_guardians_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();

        $guardianId = DB::table('guardians')->insertGetId([
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone_number' => '97000001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('student_guardians')->insert([
            'student_id' => $student->id,
            'guardian_id' => $guardianId,
            'relationship' => 'MOTHER',
            'is_primary_contact' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deleteJson("/api/students/{$student->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
        ]);
    }

    public function test_student_has_enrollments_relationship(): void
    {
        $student = $this->createStudent();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $student->enrollments()
        );
    }

    public function test_student_belongs_to_a_user(): void
    {
        $student = $this->createStudent();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $student->user()
        );
    }
}
