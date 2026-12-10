<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentGuardianTest extends TestCase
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

    private function createStudent(): Student
    {
        return Student::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'date_of_birth' => '2005-05-15',
            'gender' => 'Male',
            'place_of_birth' => 'Cotonou',
            'address' => '123 Main Street',
            'phone_number' => '97000000',
        ]);
    }

    private function createGuardian(array $attributes = []): Guardian
    {
        return Guardian::create(array_merge([
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone_number' => '97000001',
            'email' => 'jane@example.test',
            'address' => '456 Main Street',
        ], $attributes));
    }

    private function createStudentGuardian(
        Student $student,
        Guardian $guardian,
        array $attributes = []
    ): StudentGuardian {
        return StudentGuardian::create(array_merge([
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'MOTHER',
            'is_primary_contact' => false,
        ], $attributes));
    }

    public function test_unauthenticated_users_cannot_access_student_guardians(): void
    {
        $this->getJson('/api/student-guardians')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_manage_student_guardians(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_TEACHER));

        $this->getJson('/api/student-guardians')
            ->assertForbidden();
    }

    public function test_admin_can_list_student_guardians(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();
        $firstGuardian = $this->createGuardian();

        $secondGuardian = $this->createGuardian([
            'first_name' => 'Mary',
            'email' => 'mary@example.test',
        ]);

        $first = $this->createStudentGuardian($student, $firstGuardian);
        $second = $this->createStudentGuardian($student, $secondGuardian);

        \Illuminate\Support\Facades\DB::table('student_guardians')
            ->where('id', $second->id)
            ->update(['created_at' => now()->addSecond()]);

        $this->getJson('/api/student-guardians')
            ->assertOk()
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.1.id', $first->id);
    }

    public function test_admin_can_create_a_student_guardian_association(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();
        $guardian = $this->createGuardian();

        $this->postJson('/api/student-guardians', [
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'MOTHER',
            'is_primary_contact' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('student_guardian.student_id', $student->id)
            ->assertJsonPath('student_guardian.guardian_id', $guardian->id)
            ->assertJsonPath('student_guardian.relationship', 'MOTHER')
            ->assertJsonPath('student_guardian.is_primary_contact', true);

        $this->assertDatabaseHas('student_guardians', [
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'MOTHER',
            'is_primary_contact' => true,
        ]);
    }

    public function test_student_guardian_requires_all_mandatory_fields(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/student-guardians', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'student_id',
                'guardian_id',
                'relationship',
            ]);
    }

    public function test_student_guardian_requires_existing_student_and_guardian(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/student-guardians', [
            'student_id' => 999999,
            'guardian_id' => 999999,
            'relationship' => 'MOTHER',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'student_id',
                'guardian_id',
            ]);
    }

    public function test_student_guardian_relationship_must_be_valid(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();
        $guardian = $this->createGuardian();

        $this->postJson('/api/student-guardians', [
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'FRIEND',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['relationship']);
    }

    public function test_student_guardian_primary_contact_must_be_a_boolean(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();
        $guardian = $this->createGuardian();

        $this->postJson('/api/student-guardians', [
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'MOTHER',
            'is_primary_contact' => 'yes',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_primary_contact']);
    }

    public function test_primary_contact_defaults_to_false(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();
        $guardian = $this->createGuardian();

        $this->postJson('/api/student-guardians', [
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'MOTHER',
        ])->assertCreated();

        $this->assertDatabaseHas('student_guardians', [
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'is_primary_contact' => false,
        ]);
    }

    public function test_same_guardian_cannot_be_associated_with_the_same_student_twice(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();
        $guardian = $this->createGuardian();

        $this->createStudentGuardian($student, $guardian);

        $this->postJson('/api/student-guardians', [
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'FATHER',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['guardian_id']);
    }

    public function test_admin_can_view_a_student_guardian_association(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();
        $guardian = $this->createGuardian();

        $association = $this->createStudentGuardian($student, $guardian);

        $this->getJson("/api/student-guardians/{$association->id}")
            ->assertOk()
            ->assertJsonPath('student_guardian.id', $association->id)
            ->assertJsonPath('student_guardian.student.id', $student->id)
            ->assertJsonPath('student_guardian.guardian.id', $guardian->id);
    }

    public function test_admin_can_update_a_student_guardian_association(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();
        $guardian = $this->createGuardian();

        $association = $this->createStudentGuardian($student, $guardian);

        $this->putJson("/api/student-guardians/{$association->id}", [
            'relationship' => 'FATHER',
            'is_primary_contact' => true,
        ])
            ->assertOk()
            ->assertJsonPath('student_guardian.relationship', 'FATHER')
            ->assertJsonPath('student_guardian.is_primary_contact', true);

        $this->assertDatabaseHas('student_guardians', [
            'id' => $association->id,
            'relationship' => 'FATHER',
            'is_primary_contact' => true,
        ]);
    }

    public function test_partial_update_preserves_omitted_association_fields(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();
        $guardian = $this->createGuardian();

        $association = $this->createStudentGuardian(
            $student,
            $guardian,
            ['is_primary_contact' => true]
        );

        $this->patchJson("/api/student-guardians/{$association->id}", [
            'relationship' => 'FATHER',
        ])->assertOk();

        $this->assertDatabaseHas('student_guardians', [
            'id' => $association->id,
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'FATHER',
            'is_primary_contact' => true,
        ]);
    }

    public function test_association_cannot_be_updated_to_an_existing_student_guardian_pair(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();

        $firstGuardian = $this->createGuardian();

        $secondGuardian = $this->createGuardian([
            'first_name' => 'Mary',
            'email' => 'mary@example.test',
        ]);

        $this->createStudentGuardian($student, $firstGuardian);

        $secondAssociation = $this->createStudentGuardian(
            $student,
            $secondGuardian
        );

        $this->patchJson("/api/student-guardians/{$secondAssociation->id}", [
            'guardian_id' => $firstGuardian->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['guardian_id']);

        $this->assertDatabaseHas('student_guardians', [
            'id' => $secondAssociation->id,
            'guardian_id' => $secondGuardian->id,
        ]);
    }

    public function test_admin_can_change_the_student_of_an_association(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $firstStudent = $this->createStudent();

        $secondStudent = Student::create([
            'first_name' => 'Alice',
            'last_name' => 'Smith',
            'date_of_birth' => '2006-03-20',
            'gender' => 'Female',
            'place_of_birth' => 'Porto-Novo',
            'address' => '789 School Road',
            'phone_number' => '96000000',
        ]);

        $guardian = $this->createGuardian();

        $association = $this->createStudentGuardian(
            $firstStudent,
            $guardian
        );

        $this->patchJson("/api/student-guardians/{$association->id}", [
            'student_id' => $secondStudent->id,
        ])
            ->assertOk()
            ->assertJsonPath('student_guardian.student_id', $secondStudent->id);

        $this->assertDatabaseHas('student_guardians', [
            'id' => $association->id,
            'student_id' => $secondStudent->id,
        ]);
    }

    public function test_creating_a_new_primary_contact_unsets_the_previous_one(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();

        $firstGuardian = $this->createGuardian();

        $secondGuardian = $this->createGuardian([
            'first_name' => 'Mary',
            'email' => 'mary@example.test',
        ]);

        $firstAssociation = $this->createStudentGuardian(
            $student,
            $firstGuardian,
            ['is_primary_contact' => true]
        );

        $this->postJson('/api/student-guardians', [
            'student_id' => $student->id,
            'guardian_id' => $secondGuardian->id,
            'relationship' => 'FATHER',
            'is_primary_contact' => true,
        ])->assertCreated();

        $this->assertDatabaseHas('student_guardians', [
            'id' => $firstAssociation->id,
            'is_primary_contact' => false,
        ]);

        $this->assertDatabaseHas('student_guardians', [
            'student_id' => $student->id,
            'guardian_id' => $secondGuardian->id,
            'is_primary_contact' => true,
        ]);
    }

    public function test_promoting_an_association_to_primary_unsets_the_previous_primary_contact(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();

        $firstGuardian = $this->createGuardian();

        $secondGuardian = $this->createGuardian([
            'first_name' => 'Mary',
            'email' => 'mary@example.test',
        ]);

        $firstAssociation = $this->createStudentGuardian(
            $student,
            $firstGuardian,
            ['is_primary_contact' => true]
        );

        $secondAssociation = $this->createStudentGuardian(
            $student,
            $secondGuardian
        );

        $this->patchJson("/api/student-guardians/{$secondAssociation->id}", [
            'is_primary_contact' => true,
        ])->assertOk();

        $this->assertDatabaseHas('student_guardians', [
            'id' => $firstAssociation->id,
            'is_primary_contact' => false,
        ]);

        $this->assertDatabaseHas('student_guardians', [
            'id' => $secondAssociation->id,
            'is_primary_contact' => true,
        ]);
    }

    public function test_admin_can_delete_a_student_guardian_association(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $student = $this->createStudent();
        $guardian = $this->createGuardian();

        $association = $this->createStudentGuardian($student, $guardian);

        $this->deleteJson("/api/student-guardians/{$association->id}")
            ->assertOk();

        $this->assertDatabaseMissing('student_guardians', [
            'id' => $association->id,
        ]);
    }

    public function test_student_guardian_belongs_to_a_student(): void
    {
        $student = $this->createStudent();
        $guardian = $this->createGuardian();

        $association = $this->createStudentGuardian($student, $guardian);

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $association->student()
        );
    }

    public function test_student_guardian_belongs_to_a_guardian(): void
    {
        $student = $this->createStudent();
        $guardian = $this->createGuardian();

        $association = $this->createStudentGuardian($student, $guardian);

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $association->guardian()
        );
    }
}
