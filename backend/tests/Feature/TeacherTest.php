<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\EducationLevel;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Authenticate the current request as a regular API user.
     */
    private function authenticate(): void
    {
        Sanctum::actingAs(User::factory()->create());
    }

    /**
     * Build a valid payload for creating a teacher.
     *
     * @return array<string, mixed>
     */
    private function validPayload(): array
    {
        return [
            'first_name' => 'Awa',
            'last_name' => 'Diallo',
            'phone_number' => '+229 97 00 00 00',
            'email' => 'awa.diallo@example.com',
            'address' => 'Cotonou',
            'specialization' => 'Mathematics',
            'hire_date' => '2024-09-01',
            'is_active' => true,
        ];
    }

    /**
     * Create a teacher directly in the database.
     */
    private function createTeacher(): Teacher
    {
        return Teacher::create([
            'first_name' => 'Kofi',
            'last_name' => 'Mensah',
            'phone_number' => '+229 95 11 22 33',
        ]);
    }

    /**
     * Build a class-subject combination that can receive assignments.
     *
     * Subject and ClassSubject belong to the other developer and their
     * mass assignment is not final yet, so forceCreate() is used to keep
     * this test independent from the progress made on those models.
     */
    private function createClassSubject(): ClassSubject
    {
        $educationLevel = EducationLevel::create([
            'name' => 'Seconde',
            'code' => 'SEC',
        ]);

        $academicYear = AcademicYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $schoolClass = SchoolClass::create([
            'education_level_id' => $educationLevel->id,
            'academic_year_id' => $academicYear->id,
        ]);

        $subject = Subject::forceCreate([
            'name' => 'Mathematics',
            'code' => 'MATH',
        ]);

        return ClassSubject::forceCreate([
            'class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'coefficient' => 4,
        ]);
    }

    public function test_teachers_index_requires_authentication(): void
    {
        $this->getJson('/api/teachers')->assertStatus(401);
    }

    public function test_teachers_can_be_listed(): void
    {
        $this->authenticate();
        $this->createTeacher();

        $this->getJson('/api/teachers')
            ->assertStatus(200)
            ->assertJsonStructure([
                'teachers' => ['data'],
            ]);
    }

    public function test_teacher_can_be_created(): void
    {
        $this->authenticate();

        $this->postJson('/api/teachers', $this->validPayload())
            ->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'teacher' => ['id', 'first_name', 'last_name'],
            ]);

        $this->assertDatabaseHas('teachers', [
            'first_name' => 'Awa',
            'last_name' => 'Diallo',
            'email' => 'awa.diallo@example.com',
        ]);
    }

    public function test_teacher_creation_requires_the_mandatory_fields(): void
    {
        $this->authenticate();

        $this->postJson('/api/teachers', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'first_name',
                'last_name',
                'phone_number',
            ]);

        $this->assertDatabaseCount('teachers', 0);
    }

    public function test_teacher_creation_rejects_a_malformed_email(): void
    {
        $this->authenticate();

        $payload = array_merge($this->validPayload(), [
            'email' => 'not-an-email',
        ]);

        $this->postJson('/api/teachers', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_teacher_creation_rejects_an_unknown_user_account(): void
    {
        $this->authenticate();

        $payload = array_merge($this->validPayload(), [
            'user_id' => 999999,
        ]);

        $this->postJson('/api/teachers', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('user_id');
    }

    public function test_teacher_creation_rejects_a_user_already_linked_to_a_teacher(): void
    {
        $this->authenticate();

        $user = User::factory()->create();

        Teacher::create([
            'user_id' => $user->id,
            'first_name' => 'Kofi',
            'last_name' => 'Mensah',
            'phone_number' => '+229 95 11 22 33',
        ]);

        $payload = array_merge($this->validPayload(), [
            'user_id' => $user->id,
        ]);

        $this->postJson('/api/teachers', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('user_id');
    }

    public function test_teacher_can_be_shown(): void
    {
        $this->authenticate();
        $teacher = $this->createTeacher();

        $this->getJson("/api/teachers/{$teacher->id}")
            ->assertStatus(200)
            ->assertJsonStructure([
                'teacher' => ['id', 'first_name', 'last_name'],
            ]);
    }

    public function test_showing_an_unknown_teacher_returns_404(): void
    {
        $this->authenticate();

        $this->getJson('/api/teachers/999999')->assertStatus(404);
    }

    public function test_teacher_can_be_updated(): void
    {
        $this->authenticate();
        $teacher = $this->createTeacher();

        $this->putJson("/api/teachers/{$teacher->id}", [
            'first_name' => 'Awa',
            'last_name' => 'Diallo',
            'phone_number' => '+229 97 00 00 00',
            'is_active' => false,
        ])
            ->assertStatus(200)
            ->assertJsonPath('teacher.first_name', 'Awa');

        $this->assertDatabaseHas('teachers', [
            'id' => $teacher->id,
            'first_name' => 'Awa',
            'is_active' => 0,
        ]);
    }

    public function test_teacher_update_rejects_invalid_data(): void
    {
        $this->authenticate();
        $teacher = $this->createTeacher();

        $this->putJson("/api/teachers/{$teacher->id}", [
            'first_name' => '',
            'last_name' => '',
            'phone_number' => '',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'first_name',
                'last_name',
                'phone_number',
            ]);
    }

    public function test_teacher_without_assignments_can_be_deleted(): void
    {
        $this->authenticate();
        $teacher = $this->createTeacher();

        $this->deleteJson("/api/teachers/{$teacher->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('teachers', [
            'id' => $teacher->id,
        ]);
    }

    public function test_teacher_with_assignments_cannot_be_deleted(): void
    {
        $this->authenticate();
        $teacher = $this->createTeacher();

        TeacherAssignment::create([
            'teacher_id' => $teacher->id,
            'class_subject_id' => $this->createClassSubject()->id,
        ]);

        $this->deleteJson("/api/teachers/{$teacher->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('teachers', [
            'id' => $teacher->id,
        ]);
    }
}
