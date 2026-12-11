<?php

namespace Tests\Feature;

use App\Models\ClassSubject;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClassSubjectTest extends TestCase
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

    public function test_unauthenticated_user_cannot_access_class_subjects(): void
    {
        $this->getJson('/api/class-subjects')
            ->assertUnauthorized();
    }

    public function test_non_admin_user_cannot_manage_class_subjects(): void
    {
        Sanctum::actingAs($this->createUser('TEACHER'));

        $this->getJson('/api/class-subjects')
            ->assertForbidden();
    }

    public function test_admin_can_list_class_subjects(): void
    {
        Sanctum::actingAs($this->createUser());

        $classSubject = $this->createClassSubject();

        $this->getJson('/api/class-subjects')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $classSubject->id,
                'coefficient' => 2,
            ]);
    }

    public function test_admin_can_view_a_class_subject(): void
    {
        Sanctum::actingAs($this->createUser());

        $classSubject = $this->createClassSubject();

        $this->getJson("/api/class-subjects/{$classSubject->id}")
            ->assertOk()
            ->assertJsonPath('class_subject.id', $classSubject->id)
            ->assertJsonPath('class_subject.coefficient', 2)
            ->assertJsonStructure([
                'class_subject' => [
                    'school_class',
                    'subject',
                    'teacher_assignments',
                    'assessments',
                ],
            ]);
    }

    public function test_admin_can_create_a_class_subject(): void
    {
        Sanctum::actingAs($this->createUser());

        $classId = $this->createSchoolClass();
        $subject = $this->createSubject();

        $data = [
            'class_id' => $classId,
            'subject_id' => $subject->id,
            'coefficient' => 3,
        ];

        $this->postJson('/api/class-subjects', $data)
            ->assertCreated()
            ->assertJsonPath('class_subject.class_id', $classId)
            ->assertJsonPath('class_subject.subject_id', $subject->id)
            ->assertJsonPath('class_subject.coefficient', 3);

        $this->assertDatabaseHas('class_subjects', $data);
    }

    public function test_class_id_is_required(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/class-subjects', [
            'subject_id' => $this->createSubject()->id,
            'coefficient' => 2,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('class_id');
    }

    public function test_subject_id_is_required(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/class-subjects', [
            'class_id' => $this->createSchoolClass(),
            'coefficient' => 2,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('subject_id');
    }

    public function test_class_and_subject_must_exist(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/class-subjects', [
            'class_id' => 999999,
            'subject_id' => 999999,
            'coefficient' => 2,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'class_id',
                'subject_id',
            ]);
    }

    public function test_coefficient_must_be_a_positive_integer(): void
    {
        Sanctum::actingAs($this->createUser());

        $classId = $this->createSchoolClass();
        $subject = $this->createSubject();

        $this->postJson('/api/class-subjects', [
            'class_id' => $classId,
            'subject_id' => $subject->id,
            'coefficient' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('coefficient');
    }

    public function test_duplicate_subject_cannot_be_assigned_to_the_same_class(): void
    {
        Sanctum::actingAs($this->createUser());

        $classSubject = $this->createClassSubject();

        $this->postJson('/api/class-subjects', [
            'class_id' => $classSubject->class_id,
            'subject_id' => $classSubject->subject_id,
            'coefficient' => 3,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('subject_id');
    }

    public function test_same_subject_can_be_assigned_to_different_classes(): void
    {
        Sanctum::actingAs($this->createUser());

        $subject = $this->createSubject();

        $firstClassId = $this->createSchoolClass();
        $secondClassId = $this->createSchoolClass();

        $this->postJson('/api/class-subjects', [
            'class_id' => $firstClassId,
            'subject_id' => $subject->id,
            'coefficient' => 2,
        ])->assertCreated();

        $this->postJson('/api/class-subjects', [
            'class_id' => $secondClassId,
            'subject_id' => $subject->id,
            'coefficient' => 3,
        ])->assertCreated();

        $this->assertDatabaseCount('class_subjects', 2);
    }

    public function test_admin_can_update_a_class_subject(): void
    {
        Sanctum::actingAs($this->createUser());

        $classSubject = $this->createClassSubject();
        $newSubject = $this->createSubject();

        $this->putJson("/api/class-subjects/{$classSubject->id}", [
            'class_id' => $classSubject->class_id,
            'subject_id' => $newSubject->id,
            'coefficient' => 4,
        ])
            ->assertOk()
            ->assertJsonPath('class_subject.subject_id', $newSubject->id)
            ->assertJsonPath('class_subject.coefficient', 4);

        $this->assertDatabaseHas('class_subjects', [
            'id' => $classSubject->id,
            'subject_id' => $newSubject->id,
            'coefficient' => 4,
        ]);
    }

    public function test_admin_can_partially_update_a_class_subject(): void
    {
        Sanctum::actingAs($this->createUser());

        $classSubject = $this->createClassSubject();

        $this->patchJson("/api/class-subjects/{$classSubject->id}", [
            'coefficient' => 5,
        ])
            ->assertOk()
            ->assertJsonPath('class_subject.coefficient', 5)
            ->assertJsonPath('class_subject.class_id', $classSubject->class_id)
            ->assertJsonPath('class_subject.subject_id', $classSubject->subject_id);
    }

    public function test_class_subject_can_keep_its_existing_subject_when_updated(): void
    {
        Sanctum::actingAs($this->createUser());

        $classSubject = $this->createClassSubject();

        $this->putJson("/api/class-subjects/{$classSubject->id}", [
            'class_id' => $classSubject->class_id,
            'subject_id' => $classSubject->subject_id,
            'coefficient' => 3,
        ])
            ->assertOk();
    }

    public function test_class_subject_cannot_be_updated_to_a_duplicate_combination(): void
    {
        Sanctum::actingAs($this->createUser());

        $firstClassId = $this->createSchoolClass();
        $secondClassId = $this->createSchoolClass();
        $subject = $this->createSubject();

        $first = $this->createClassSubject([
            'class_id' => $firstClassId,
            'subject_id' => $subject->id,
        ]);

        $this->createClassSubject([
            'class_id' => $secondClassId,
            'subject_id' => $subject->id,
        ]);

        // Change only class_id: the existing subject must still be checked.
        $this->patchJson("/api/class-subjects/{$first->id}", [
            'class_id' => $secondClassId,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('subject_id');
    }

    public function test_class_subject_cannot_be_updated_to_an_existing_subject_in_its_class(): void
    {
        Sanctum::actingAs($this->createUser());

        $classId = $this->createSchoolClass();

        $first = $this->createClassSubject([
            'class_id' => $classId,
        ]);

        $second = $this->createClassSubject([
            'class_id' => $classId,
        ]);

        $this->patchJson("/api/class-subjects/{$first->id}", [
            'subject_id' => $second->subject_id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('subject_id');
    }

    public function test_admin_can_delete_an_unused_class_subject(): void
    {
        Sanctum::actingAs($this->createUser());

        $classSubject = $this->createClassSubject();

        $this->deleteJson("/api/class-subjects/{$classSubject->id}")
            ->assertOk();

        $this->assertDatabaseMissing('class_subjects', [
            'id' => $classSubject->id,
        ]);
    }

    public function test_class_subject_has_a_school_class_and_a_subject(): void
    {
        $classSubject = $this->createClassSubject();

        $this->assertNotNull($classSubject->schoolClass);
        $this->assertNotNull($classSubject->subject);
    }

    public function test_class_subject_has_many_deliberation_results_relationship(): void
    {
        $classSubject = $this->createClassSubject();

        $this->assertTrue(
            $classSubject->deliberationResults()->exists() === false
        );
    }
}
