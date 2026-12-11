<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create an authenticated user with the specified role.
     */
    private function createUser(string $role = 'ADMIN'): User
    {
        return User::create([
            'name' => fake()->name(),
            'email' => Str::uuid() . '@example.com',
            'password' => 'Password123!',
            'role' => $role,
            'account_status' => User::STATUS_APPROVED,
            'is_active' => true,
        ]);
    }

    /**
     * Create a valid teacher profile.
     */
    private function createTeacher(array $attributes = []): Teacher
    {
        return Teacher::create(array_merge([
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone_number' => fake()->numerify('##########'),
            'email' => Str::uuid() . '@example.com',
            'is_active' => true,
        ], $attributes));
    }

    /**
     * Create a valid academic class.
     */
    private function createSchoolClass(): int
    {
        $suffix = Str::uuid();

        $academicYearId = DB::table('academic_years')->insertGetId([
            'name' => 'Academic Year ' . $suffix,
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $educationLevelId = DB::table('education_levels')->insertGetId([
            'name' => 'Level ' . $suffix,
            'code' => 'LVL-' . Str::upper(Str::random(8)),
            'description' => 'Test education level.',
            'display_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('classes')->insertGetId([
            'education_level_id' => $educationLevelId,
            'education_program_id' => null,
            'specialization_id' => null,
            'academic_year_id' => $academicYearId,
            'section' => 'A',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Create a valid subject.
     */
    private function createSubject(): Subject
    {
        return Subject::create([
            'name' => 'Subject ' . Str::uuid(),
            'code' => 'SUB-' . Str::upper(Str::random(8)),
            'description' => 'Test subject.',
        ]);
    }

    /**
     * Create a class-subject association.
     */
    private function createClassSubject(array $attributes = []): ClassSubject
    {
        return ClassSubject::create(array_merge([
            'class_id' => $this->createSchoolClass(),
            'subject_id' => $this->createSubject()->id,
            'coefficient' => 2,
        ], $attributes));
    }

    /**
     * Create a teacher assignment.
     */
    private function createTeacherAssignment(Teacher $teacher): TeacherAssignment
    {
        return TeacherAssignment::create([
            'teacher_id' => $teacher->id,
            'class_subject_id' => $this->createClassSubject()->id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Authentication and authorization
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_user_cannot_access_teachers(): void
    {
        $this->getJson('/api/teachers')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_manage_teachers(): void
    {
        foreach (['TEACHER', 'STUDENT', 'GUARDIAN'] as $role) {
            $teacher = $this->createTeacher();

            Sanctum::actingAs($this->createUser($role));

            $this->getJson('/api/teachers')
                ->assertForbidden();

            $this->postJson('/api/teachers', [
                'first_name' => 'John',
                'last_name' => 'Doe',
                'phone_number' => '1234567890',
            ])->assertForbidden();

            $this->getJson("/api/teachers/{$teacher->id}")
                ->assertForbidden();

            $this->patchJson("/api/teachers/{$teacher->id}", [
                'first_name' => 'Updated',
            ])->assertForbidden();

            $this->deleteJson("/api/teachers/{$teacher->id}")
                ->assertForbidden();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Listing and viewing teachers
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_list_teachers(): void
    {
        Sanctum::actingAs($this->createUser());

        $teacher = $this->createTeacher();

        $this->getJson('/api/teachers')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $teacher->id,
                'first_name' => $teacher->first_name,
                'last_name' => $teacher->last_name,
            ]);
    }

    public function test_teacher_listing_is_paginated(): void
    {
        Sanctum::actingAs($this->createUser());

        for ($i = 0; $i < 16; $i++) {
            $this->createTeacher();
        }

        $this->getJson('/api/teachers')
            ->assertOk()
            ->assertJsonPath('per_page', 15)
            ->assertJsonPath('total', 16);
    }

    public function test_admin_can_view_a_teacher_with_assignments(): void
    {
        Sanctum::actingAs($this->createUser());

        $teacher = $this->createTeacher();

        $this->createTeacherAssignment($teacher);

        $this->getJson("/api/teachers/{$teacher->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $teacher->id)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'first_name',
                    'last_name',
                    'assignments' => [
                        '*' => [
                            'class_subject' => [
                                'school_class',
                                'subject',
                            ],
                        ],
                    ],
                ],
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Teacher creation
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_create_a_teacher(): void
    {
        Sanctum::actingAs($this->createUser());

        $data = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone_number' => '1234567890',
            'email' => 'john.doe@example.com',
            'address' => 'Test address',
            'specialization' => 'Mathematics',
            'hire_date' => '2026-09-01',
            'is_active' => true,
        ];

        $this->postJson('/api/teachers', $data)
            ->assertCreated()
            ->assertJsonPath('data.first_name', 'John')
            ->assertJsonPath('data.last_name', 'Doe');

        $this->assertDatabaseHas('teachers', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone_number' => '1234567890',
            'email' => 'john.doe@example.com',
        ]);
    }

    public function test_first_name_is_required(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/teachers', [
            'last_name' => 'Doe',
            'phone_number' => '1234567890',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('first_name');
    }

    public function test_last_name_is_required(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/teachers', [
            'first_name' => 'John',
            'phone_number' => '1234567890',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('last_name');
    }

    public function test_phone_number_is_required(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/teachers', [
            'first_name' => 'John',
            'last_name' => 'Doe',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone_number');
    }

    public function test_teacher_email_must_be_valid(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/teachers', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone_number' => '1234567890',
            'email' => 'invalid-email',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_teacher_phone_number_cannot_exceed_20_characters(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/teachers', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone_number' => str_repeat('1', 21),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone_number');
    }

    public function test_optional_teacher_fields_can_be_null(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/teachers', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone_number' => '1234567890',
            'email' => null,
            'address' => null,
            'specialization' => null,
            'hire_date' => null,
        ])
            ->assertCreated()
            ->assertJsonPath('data.email', null)
            ->assertJsonPath('data.address', null)
            ->assertJsonPath('data.specialization', null);
    }

    public function test_teacher_user_id_cannot_be_assigned_through_creation(): void
    {
        Sanctum::actingAs($this->createUser());

        $user = $this->createUser('TEACHER');

        $this->postJson('/api/teachers', [
            'user_id' => $user->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone_number' => '1234567890',
        ])
            ->assertCreated();

        $this->assertDatabaseHas('teachers', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'user_id' => null,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Teacher updates
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_update_a_teacher(): void
    {
        Sanctum::actingAs($this->createUser());

        $teacher = $this->createTeacher();

        $this->putJson("/api/teachers/{$teacher->id}", [
            'first_name' => 'Updated',
            'last_name' => 'Teacher',
            'phone_number' => '9876543210',
            'email' => 'updated@example.com',
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.first_name', 'Updated')
            ->assertJsonPath('data.last_name', 'Teacher')
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('teachers', [
            'id' => $teacher->id,
            'first_name' => 'Updated',
            'last_name' => 'Teacher',
            'is_active' => false,
        ]);
    }

    public function test_admin_can_partially_update_a_teacher(): void
    {
        Sanctum::actingAs($this->createUser());

        $teacher = $this->createTeacher();

        $this->patchJson("/api/teachers/{$teacher->id}", [
            'first_name' => 'Updated',
        ])
            ->assertOk()
            ->assertJsonPath('data.first_name', 'Updated')
            ->assertJsonPath('data.last_name', $teacher->last_name);
    }

    public function test_teacher_user_id_cannot_be_changed_through_update(): void
    {
        Sanctum::actingAs($this->createUser());

        $user = $this->createUser('TEACHER');

        $teacher = $this->createTeacher();

        $this->patchJson("/api/teachers/{$teacher->id}", [
            'user_id' => $user->id,
            'first_name' => 'Updated',
        ])
            ->assertOk();

        $this->assertDatabaseHas('teachers', [
            'id' => $teacher->id,
            'first_name' => 'Updated',
            'user_id' => null,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Teacher deletion
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_delete_a_teacher_without_dependencies(): void
    {
        Sanctum::actingAs($this->createUser());

        $teacher = $this->createTeacher();

        $this->deleteJson("/api/teachers/{$teacher->id}")
            ->assertOk()
            ->assertJsonFragment([
                'message' => 'Teacher deleted successfully.',
            ]);

        $this->assertDatabaseMissing('teachers', [
            'id' => $teacher->id,
        ]);
    }

    public function test_teacher_with_assignments_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser());

        $teacher = $this->createTeacher();

        $this->createTeacherAssignment($teacher);

        $this->deleteJson("/api/teachers/{$teacher->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('teachers', [
            'id' => $teacher->id,
        ]);
    }

    public function test_teacher_linked_to_a_user_account_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser());

        $user = $this->createUser('TEACHER');

        $teacher = $this->createTeacher();

        // Explicitly link the account for this test fixture.
        $teacher->user_id = $user->id;
        $teacher->save();

        $this->deleteJson("/api/teachers/{$teacher->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('teachers', [
            'id' => $teacher->id,
            'user_id' => $user->id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Model relationships
    |--------------------------------------------------------------------------
    */

    public function test_teacher_has_a_user_relationship(): void
    {
        $user = $this->createUser('TEACHER');

        $teacher = $this->createTeacher();

        // Explicitly link the account for this test fixture.
        $teacher->user_id = $user->id;
        $teacher->save();

        $this->assertNotNull($teacher->user);
        $this->assertEquals($user->id, $teacher->user->id);
    }
    public function test_teacher_has_many_assignments(): void
    {
        $teacher = $this->createTeacher();

        $assignment = $this->createTeacherAssignment($teacher);

        $this->assertTrue(
            $teacher->assignments->contains('id', $assignment->id)
        );
    }
}
