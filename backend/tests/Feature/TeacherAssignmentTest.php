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

class TeacherAssignmentTest extends TestCase
{
    use RefreshDatabase;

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
    private function createTeacherAssignment(array $attributes = []): TeacherAssignment
    {
        return TeacherAssignment::create(array_merge([
            'teacher_id' => $this->createTeacher()->id,
            'class_subject_id' => $this->createClassSubject()->id,
        ], $attributes));
    }



    public function test_unauthenticated_user_cannot_access_teacher_assignments(): void
    {
        $this->getJson('/api/teacher-assignments')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_manage_teacher_assignments(): void
    {
        foreach (['TEACHER', 'STUDENT', 'GUARDIAN'] as $role) {
            Sanctum::actingAs($this->createUser($role));

            $this->getJson('/api/teacher-assignments')
                ->assertForbidden();

            Sanctum::actingAs($this->createUser($role));

            $this->postJson('/api/teacher-assignments', [
                'teacher_id' => $this->createTeacher()->id,
                'class_subject_id' => $this->createClassSubject()->id,
            ])
                ->assertForbidden();
        }
    }

    public function test_admin_can_list_teacher_assignments(): void
    {
        Sanctum::actingAs($this->createUser());

        $assignment = $this->createTeacherAssignment();

        $this->getJson('/api/teacher-assignments')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $assignment->id,
                'teacher_id' => $assignment->teacher_id,
                'class_subject_id' => $assignment->class_subject_id,
            ]);
    }

    public function test_admin_can_view_a_teacher_assignment(): void
    {
        Sanctum::actingAs($this->createUser());

        $assignment = $this->createTeacherAssignment();

        $this->getJson("/api/teacher-assignments/{$assignment->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $assignment->id)
            ->assertJsonStructure([
                'data' => [
                    'teacher',
                    'class_subject' => [
                        'school_class',
                        'subject',
                    ],
                ],
            ]);
    }

    public function test_admin_can_create_a_teacher_assignment(): void
    {
        Sanctum::actingAs($this->createUser());

        $teacher = $this->createTeacher();
        $classSubject = $this->createClassSubject();

        $data = [
            'teacher_id' => $teacher->id,
            'class_subject_id' => $classSubject->id,
        ];

        $this->postJson('/api/teacher-assignments', $data)
            ->assertCreated()
            ->assertJsonPath('data.teacher_id', $teacher->id)
            ->assertJsonPath('data.class_subject_id', $classSubject->id);

        $this->assertDatabaseHas('teacher_assignments', $data);
    }

    public function test_teacher_id_is_required(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/teacher-assignments', [
            'class_subject_id' => $this->createClassSubject()->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('teacher_id');
    }

    public function test_class_subject_id_is_required(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/teacher-assignments', [
            'teacher_id' => $this->createTeacher()->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('class_subject_id');
    }

    public function test_teacher_and_class_subject_must_exist(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/teacher-assignments', [
            'teacher_id' => 999999,
            'class_subject_id' => 999999,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'teacher_id',
                'class_subject_id',
            ]);
    }

    public function test_duplicate_teacher_assignment_is_rejected(): void
    {
        Sanctum::actingAs($this->createUser());

        $assignment = $this->createTeacherAssignment();

        $this->postJson('/api/teacher-assignments', [
            'teacher_id' => $assignment->teacher_id,
            'class_subject_id' => $assignment->class_subject_id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('class_subject_id');
    }



    public function test_admin_can_update_a_teacher_assignment(): void
    {
        Sanctum::actingAs($this->createUser());

        $assignment = $this->createTeacherAssignment();
        $newTeacher = $this->createTeacher();

        $this->putJson("/api/teacher-assignments/{$assignment->id}", [
            'teacher_id' => $newTeacher->id,
            'class_subject_id' => $assignment->class_subject_id,
        ])
            ->assertOk()
            ->assertJsonPath('data.teacher_id', $newTeacher->id);

        $this->assertDatabaseHas('teacher_assignments', [
            'id' => $assignment->id,
            'teacher_id' => $newTeacher->id,
            'class_subject_id' => $assignment->class_subject_id,
        ]);
    }

    public function test_admin_can_partially_update_a_teacher_assignment(): void
    {
        Sanctum::actingAs($this->createUser());

        $assignment = $this->createTeacherAssignment();
        $newTeacher = $this->createTeacher();

        $this->patchJson("/api/teacher-assignments/{$assignment->id}", [
            'teacher_id' => $newTeacher->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.teacher_id', $newTeacher->id)
            ->assertJsonPath(
                'data.class_subject_id',
                $assignment->class_subject_id
            );
    }

    public function test_teacher_assignment_can_keep_its_existing_values_when_updated(): void
    {
        Sanctum::actingAs($this->createUser());

        $assignment = $this->createTeacherAssignment();

        $this->putJson("/api/teacher-assignments/{$assignment->id}", [
            'teacher_id' => $assignment->teacher_id,
            'class_subject_id' => $assignment->class_subject_id,
        ])
            ->assertOk()
            ->assertJsonPath('data.teacher_id', $assignment->teacher_id)
            ->assertJsonPath(
                'data.class_subject_id',
                $assignment->class_subject_id
            );
    }

    public function test_teacher_assignment_cannot_be_updated_to_a_duplicate_combination(): void
    {
        Sanctum::actingAs($this->createUser());

        $teacher = $this->createTeacher();
        $firstClassSubject = $this->createClassSubject();
        $secondClassSubject = $this->createClassSubject();

        $firstAssignment = $this->createTeacherAssignment([
            'teacher_id' => $teacher->id,
            'class_subject_id' => $firstClassSubject->id,
        ]);

        $this->createTeacherAssignment([
            'teacher_id' => $teacher->id,
            'class_subject_id' => $secondClassSubject->id,
        ]);

        // Change only class_subject_id to an existing combination.
        $this->patchJson("/api/teacher-assignments/{$firstAssignment->id}", [
            'class_subject_id' => $secondClassSubject->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('class_subject_id');
    }

    public function test_teacher_assignment_cannot_be_updated_to_a_duplicate_teacher(): void
    {
        Sanctum::actingAs($this->createUser());

        $firstTeacher = $this->createTeacher();
        $secondTeacher = $this->createTeacher();
        $classSubject = $this->createClassSubject();

        $firstAssignment = $this->createTeacherAssignment([
            'teacher_id' => $firstTeacher->id,
            'class_subject_id' => $classSubject->id,
        ]);

        $this->createTeacherAssignment([
            'teacher_id' => $secondTeacher->id,
            'class_subject_id' => $classSubject->id,
        ]);

        // Change only teacher_id to an existing combination.
        $this->patchJson("/api/teacher-assignments/{$firstAssignment->id}", [
            'teacher_id' => $secondTeacher->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('class_subject_id');
    }

    public function test_admin_can_delete_a_teacher_assignment(): void
    {
        Sanctum::actingAs($this->createUser());

        $assignment = $this->createTeacherAssignment();

        $this->deleteJson("/api/teacher-assignments/{$assignment->id}")
            ->assertOk()
            ->assertJsonFragment([
                'message' => 'Teacher assignment deleted successfully.',
            ]);

        $this->assertDatabaseMissing('teacher_assignments', [
            'id' => $assignment->id,
        ]);
    }

    public function test_teacher_assignment_has_a_teacher_and_class_subject(): void
    {
        $assignment = $this->createTeacherAssignment();

        $this->assertNotNull($assignment->teacher);
        $this->assertNotNull($assignment->classSubject);
        $this->assertNotNull($assignment->classSubject->schoolClass);
        $this->assertNotNull($assignment->classSubject->subject);
    }


}
