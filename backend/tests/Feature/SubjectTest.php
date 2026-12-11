<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\EducationLevel;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SubjectTest extends TestCase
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

    private function createSubject(array $attributes = []): Subject
    {
        $suffix = Str::upper(Str::random(8));

        return Subject::create(array_merge([
            'name' => "Mathematics {$suffix}",
            'code' => "MATH_{$suffix}",
            'description' => 'Mathematics subject',
        ], $attributes));
    }

    private function createSchoolClass(): SchoolClass
    {
        $suffix = Str::upper(Str::random(8));

        $year = AcademicYear::create([
            'name' => "Academic Year {$suffix}",
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_active' => false,
        ]);

        $level = EducationLevel::create([
            'name' => "Secondary {$suffix}",
            'code' => "SEC_{$suffix}",
            'description' => 'Test education level',
            'display_order' => 1,
        ]);

        return SchoolClass::create([
            'education_level_id' => $level->id,
            'education_program_id' => null,
            'specialization_id' => null,
            'academic_year_id' => $year->id,
            'section' => 'A',
        ]);
    }

    private function createClassSubject(Subject $subject): void
    {
        $schoolClass = $this->createSchoolClass();

        DB::table('class_subjects')->insert([
            'class_id' => $schoolClass->id,
            'subject_id' => $subject->id,
            'coefficient' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createReportCardItem(Subject $subject): void
    {
        $suffix = Str::upper(Str::random(8));

        $year = AcademicYear::create([
            'name' => "Report Year {$suffix}",
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_active' => false,
        ]);

        $period = DB::table('academic_periods')->insertGetId([
            'academic_year_id' => $year->id,
            'name' => 'First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-20',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $level = EducationLevel::create([
            'name' => "Report Level {$suffix}",
            'code' => "RL_{$suffix}",
            'description' => 'Test education level',
            'display_order' => 1,
        ]);

        $schoolClass = SchoolClass::create([
            'education_level_id' => $level->id,
            'education_program_id' => null,
            'specialization_id' => null,
            'academic_year_id' => $year->id,
            'section' => 'A',
        ]);

        $studentId = DB::table('students')->insertGetId([
            'first_name' => 'Test',
            'last_name' => 'Student',
            'date_of_birth' => '2010-05-15',
            'gender' => 'Male',
            'place_of_birth' => 'Porto-Novo',
            'address' => 'Test address',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $enrollmentId = DB::table('enrollments')->insertGetId([
            'student_id' => $studentId,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $year->id,
            'student_matricule' => "MAT_{$suffix}",
            'enrollment_date' => '2026-09-15',
            'enrollment_type' => 'NEW',
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $reportCardId = DB::table('report_cards')->insertGetId([
            'enrollment_id' => $enrollmentId,
            'academic_period_id' => $period,
            'published_by' => null,
            'status' => 'DRAFT',
            'published_at' => null,
            'overall_average' => 14.50,
            'class_rank' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('report_card_items')->insert([
            'report_card_id' => $reportCardId,
            'subject_id' => $subject->id,
            'subject_name' => $subject->name,
            'coefficient' => 2,
            'average' => 14.50,
            'teacher_comment' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_unauthenticated_users_cannot_access_subjects(): void
    {
        $this->getJson('/api/subjects')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_manage_subjects(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_TEACHER));

        $this->getJson('/api/subjects')
            ->assertForbidden();
    }

    public function test_admin_can_list_subjects(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $first = $this->createSubject(['name' => 'Physics']);
        $second = $this->createSubject(['name' => 'Biology']);

        $this->getJson('/api/subjects')
            ->assertOk()
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.1.id', $first->id);
    }

    public function test_admin_can_view_a_subject(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $subject = $this->createSubject();

        $this->getJson("/api/subjects/{$subject->id}")
            ->assertOk()
            ->assertJsonPath('subject.id', $subject->id);
    }

    public function test_admin_can_create_a_subject(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/subjects', [
            'name' => 'Physics',
            'code' => 'PHY',
            'description' => 'Study of matter and energy',
        ])
            ->assertCreated()
            ->assertJsonPath('subject.code', 'PHY');

        $this->assertDatabaseHas('subjects', [
            'name' => 'Physics',
            'code' => 'PHY',
        ]);
    }

    public function test_subject_requires_name_and_code(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/subjects', [
            'description' => 'Missing required fields',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'code']);
    }

    public function test_subject_code_must_be_unique(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->createSubject(['code' => 'MATH']);

        $this->postJson('/api/subjects', [
            'name' => 'Advanced Mathematics',
            'code' => 'MATH',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_admin_can_update_a_subject(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $subject = $this->createSubject();

        $this->putJson("/api/subjects/{$subject->id}", [
            'name' => 'Advanced Mathematics',
        ])
            ->assertOk()
            ->assertJsonPath('subject.name', 'Advanced Mathematics');

        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
            'name' => 'Advanced Mathematics',
        ]);
    }

    public function test_partial_update_preserves_omitted_fields(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $subject = $this->createSubject();

        $this->patchJson("/api/subjects/{$subject->id}", [
            'name' => 'Advanced Mathematics',
        ])->assertOk();

        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
            'name' => 'Advanced Mathematics',
            'code' => $subject->code,
            'description' => $subject->description,
        ]);
    }

    public function test_subject_can_keep_its_existing_code_when_updated(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $subject = $this->createSubject(['code' => 'MATH']);

        $this->patchJson("/api/subjects/{$subject->id}", [
            'code' => 'MATH',
        ])->assertOk();
    }

    public function test_subject_code_cannot_duplicate_another_subject_during_update(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->createSubject(['code' => 'MATH']);
        $subject = $this->createSubject(['code' => 'PHY']);

        $this->patchJson("/api/subjects/{$subject->id}", [
            'code' => 'MATH',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_admin_can_delete_an_unused_subject(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $subject = $this->createSubject();

        $this->deleteJson("/api/subjects/{$subject->id}")
            ->assertOk();

        $this->assertDatabaseMissing('subjects', [
            'id' => $subject->id,
        ]);
    }

    public function test_subject_with_class_associations_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $subject = $this->createSubject();

        $this->createClassSubject($subject);

        $this->deleteJson("/api/subjects/{$subject->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
        ]);
    }

    public function test_subject_with_report_card_items_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $subject = $this->createSubject();

        $this->createReportCardItem($subject);

        $this->deleteJson("/api/subjects/{$subject->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
        ]);
    }

    public function test_subject_has_many_class_subjects(): void
    {
        $subject = $this->createSubject();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $subject->classSubjects()
        );
    }

    public function test_subject_has_many_report_card_items(): void
    {
        $subject = $this->createSubject();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $subject->reportCardItems()
        );
    }
}
