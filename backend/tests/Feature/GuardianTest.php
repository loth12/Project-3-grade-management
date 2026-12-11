<?php

namespace Tests\Feature;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GuardianTest extends TestCase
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

    private function createGuardian(array $attributes = []): Guardian
    {
        return Guardian::create(array_merge([
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone_number' => '97000001',
            'email' => 'jane@example.test',
            'address' => '123 Main Street',
        ], $attributes));
    }

    private function createStudent(): Student
    {
        return Student::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'date_of_birth' => '2005-05-15',
            'gender' => 'Male',
            'place_of_birth' => 'Cotonou',
            'address' => '456 School Road',
            'phone_number' => '97000002',
        ]);
    }

    private function associateGuardianWithStudent(
        Guardian $guardian,
        Student $student
    ): void {
        DB::table('student_guardians')->insert([
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
            'relationship' => 'MOTHER',
            'is_primary_contact' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_unauthenticated_users_cannot_access_guardians(): void
    {
        $this->getJson('/api/guardians')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_manage_guardians(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_TEACHER));

        $this->getJson('/api/guardians')
            ->assertForbidden();
    }

    public function test_admin_can_list_guardians(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $first = $this->createGuardian();
        $second = $this->createGuardian([
            'first_name' => 'Mary',
            'email' => 'mary@example.test',
        ]);

        DB::table('guardians')
            ->where('id', $second->id)
            ->update(['created_at' => now()->addSecond()]);

        $this->getJson('/api/guardians')
            ->assertOk()
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.1.id', $first->id);
    }

    public function test_admin_can_create_a_guardian(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/guardians', [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone_number' => '97000001',
            'email' => 'jane@example.test',
            'address' => '123 Main Street',
        ])
            ->assertCreated()
            ->assertJsonPath('guardian.first_name', 'Jane')
            ->assertJsonPath('guardian.last_name', 'Doe');

        $this->assertDatabaseHas('guardians', [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone_number' => '97000001',
        ]);
    }

    public function test_guardian_requires_mandatory_fields(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/guardians', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'first_name',
                'last_name',
                'phone_number',
            ]);
    }

    public function test_guardian_phone_number_is_required(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/guardians', [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone_number']);
    }

    public function test_guardian_email_must_be_valid(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/guardians', [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone_number' => '97000001',
            'email' => 'invalid-email',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_guardian_email_and_address_are_optional(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/guardians', [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone_number' => '97000001',
        ])
            ->assertCreated();

        $this->assertDatabaseHas('guardians', [
            'first_name' => 'Jane',
            'email' => null,
            'address' => null,
        ]);
    }

    public function test_user_id_cannot_be_assigned_during_guardian_creation(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/guardians', [
            'user_id' => $this->createUser(User::ROLE_GUARDIAN)->id,
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone_number' => '97000001',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id']);
    }

    public function test_admin_can_view_a_guardian(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $guardian = $this->createGuardian();

        $this->getJson("/api/guardians/{$guardian->id}")
            ->assertOk()
            ->assertJsonPath('guardian.id', $guardian->id)
            ->assertJsonPath('guardian.first_name', 'Jane');
    }

    public function test_admin_can_view_guardian_with_associated_students(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $guardian = $this->createGuardian();
        $student = $this->createStudent();

        $this->associateGuardianWithStudent($guardian, $student);

        $this->getJson("/api/guardians/{$guardian->id}")
            ->assertOk()
            ->assertJsonPath('guardian.students.0.id', $student->id);
    }

    public function test_admin_can_update_a_guardian(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $guardian = $this->createGuardian();

        $this->putJson("/api/guardians/{$guardian->id}", [
            'first_name' => 'Janet',
            'last_name' => 'Smith',
        ])
            ->assertOk()
            ->assertJsonPath('guardian.first_name', 'Janet');

        $this->assertDatabaseHas('guardians', [
            'id' => $guardian->id,
            'first_name' => 'Janet',
            'last_name' => 'Smith',
        ]);
    }

    public function test_partial_update_preserves_omitted_guardian_fields(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $guardian = $this->createGuardian();

        $this->patchJson("/api/guardians/{$guardian->id}", [
            'first_name' => 'Janet',
        ])->assertOk();

        $this->assertDatabaseHas('guardians', [
            'id' => $guardian->id,
            'first_name' => 'Janet',
            'last_name' => 'Doe',
            'phone_number' => '97000001',
            'email' => 'jane@example.test',
            'address' => '123 Main Street',
        ]);
    }

    public function test_user_id_cannot_be_changed_during_guardian_update(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $guardian = $this->createGuardian();

        $this->patchJson("/api/guardians/{$guardian->id}", [
            'user_id' => $this->createUser(User::ROLE_GUARDIAN)->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id']);
    }

    public function test_admin_can_delete_a_guardian_without_dependencies(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $guardian = $this->createGuardian();

        $this->deleteJson("/api/guardians/{$guardian->id}")
            ->assertOk();

        $this->assertDatabaseMissing('guardians', [
            'id' => $guardian->id,
        ]);
    }

    public function test_linked_guardian_profile_cannot_be_deleted_or_unlinked_implicitly(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));
        $user = $this->createUser(User::ROLE_GUARDIAN);
        $guardian = $this->createGuardian();
        $guardian->user_id = $user->id;
        $guardian->save();

        $this->deleteJson("/api/guardians/{$guardian->id}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'This guardian cannot be deleted while linked to a user account. Unlink the account first.');

        $this->assertDatabaseHas('guardians', [
            'id' => $guardian->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_guardian_with_students_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $guardian = $this->createGuardian();
        $student = $this->createStudent();

        $this->associateGuardianWithStudent($guardian, $student);

        $this->deleteJson("/api/guardians/{$guardian->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('guardians', [
            'id' => $guardian->id,
        ]);
    }

    public function test_guardian_belongs_to_a_user(): void
    {
        $guardian = $this->createGuardian();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $guardian->user()
        );
    }

    public function test_guardian_has_student_guardians_relationship(): void
    {
        $guardian = $this->createGuardian();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $guardian->studentGuardians()
        );
    }

    public function test_guardian_has_many_to_many_students_relationship(): void
    {
        $guardian = $this->createGuardian();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsToMany::class,
            $guardian->students()
        );
    }
}
