<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\EducationLevel;
use App\Models\EducationProgram;
use App\Models\SchoolClass;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SchoolClassTest extends TestCase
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

    private function createEducationLevel(
        array $attributes = []
    ): EducationLevel {
        $suffix = Str::upper(Str::random(6));

        return EducationLevel::create(array_merge([
            'name' => "Upper Secondary {$suffix}",
            'code' => "UPPER_{$suffix}",
            'description' => 'Upper secondary education',
            'display_order' => 1,
        ], $attributes));
    }

    private function createAcademicYear(
        array $attributes = []
    ): AcademicYear {
        $suffix = Str::upper(Str::random(6));

        return AcademicYear::create(array_merge([
            'name' => "2026-2027 {$suffix}",
            'start_date' => '2026-09-01',
            'end_date' => '2027-06-30',
            'is_active' => false,
        ], $attributes));
    }

    private function createEducationProgram(
        array $attributes = []
    ): EducationProgram {
        $suffix = Str::upper(Str::random(6));

        return EducationProgram::create(array_merge([
            'name' => "General Education {$suffix}",
            'code' => "GEN_{$suffix}",
            'description' => 'General education program',
            'is_active' => true,
        ], $attributes));
    }

    private function createSpecialization(
        EducationProgram $program,
        array $attributes = []
    ): Specialization {
        $suffix = Str::upper(Str::random(6));

        return Specialization::create(array_merge([
            'education_program_id' => $program->id,
            'name' => "Computer Science {$suffix}",
            'code' => "CS_{$suffix}",
            'description' => 'Computer science specialization',
            'is_active' => true,
            'display_order' => 0,
        ], $attributes));
    }

    private function createSchoolClass(
        array $attributes = []
    ): SchoolClass {
        $level = $this->createEducationLevel();
        $year = $this->createAcademicYear();

        return SchoolClass::create(array_merge([
            'education_level_id' => $level->id,
            'education_program_id' => null,
            'specialization_id' => null,
            'academic_year_id' => $year->id,
            'section' => 'A',
        ], $attributes));
    }

    public function test_unauthenticated_users_cannot_access_school_classes(): void
    {
        $this->getJson('/api/school-classes')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_manage_school_classes(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_TEACHER));

        $this->getJson('/api/school-classes')
            ->assertForbidden();
    }

   public function test_admin_can_list_school_classes(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->createSchoolClass();
        $this->createSchoolClass();

        $this->getJson('/api/school-classes')
            ->assertOk()
            ->assertJsonStructure([
                'school_classes' => [
                    'data',
                    'links',
                    'current_page',
                    'last_page',
                    'total',
                ],
            ])
            ->assertJsonCount(2, 'school_classes.data');
    }

    public function test_admin_can_create_a_school_class(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $level = $this->createEducationLevel();
        $year = $this->createAcademicYear();
        $program = $this->createEducationProgram();
        $specialization = $this->createSpecialization($program);

        $this->postJson('/api/school-classes', [
            'education_level_id' => $level->id,
            'education_program_id' => $program->id,
            'specialization_id' => $specialization->id,
            'academic_year_id' => $year->id,
            'section' => 'A',
        ])
            ->assertCreated();

        $this->assertDatabaseHas('classes', [
            'education_level_id' => $level->id,
            'education_program_id' => $program->id,
            'specialization_id' => $specialization->id,
            'academic_year_id' => $year->id,
            'section' => 'A',
        ]);
    }

    public function test_school_class_requires_education_level_and_academic_year(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/school-classes', [
            'section' => 'A',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'education_level_id',
                'academic_year_id',
            ]);
    }

    public function test_school_class_requires_existing_education_level_and_academic_year(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $this->postJson('/api/school-classes', [
            'education_level_id' => 999999,
            'academic_year_id' => 999999,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'education_level_id',
                'academic_year_id',
            ]);
    }

    public function test_school_class_can_be_created_without_program_or_specialization(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $level = $this->createEducationLevel();
        $year = $this->createAcademicYear();

        $this->postJson('/api/school-classes', [
            'education_level_id' => $level->id,
            'academic_year_id' => $year->id,
            'section' => 'A',
        ])
            ->assertCreated();

        $this->assertDatabaseHas('classes', [
            'education_level_id' => $level->id,
            'education_program_id' => null,
            'specialization_id' => null,
            'academic_year_id' => $year->id,
            'section' => 'A',
        ]);
    }

    public function test_specialization_requires_an_education_program(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $level = $this->createEducationLevel();
        $year = $this->createAcademicYear();

        $program = $this->createEducationProgram();
        $specialization = $this->createSpecialization($program);

        $this->postJson('/api/school-classes', [
            'education_level_id' => $level->id,
            'academic_year_id' => $year->id,
            'specialization_id' => $specialization->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'specialization_id',
            ]);
    }

    public function test_specialization_must_belong_to_the_selected_program(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $level = $this->createEducationLevel();
        $year = $this->createAcademicYear();

        $firstProgram = $this->createEducationProgram();
        $secondProgram = $this->createEducationProgram();

        $specialization = $this->createSpecialization($firstProgram);

        $this->postJson('/api/school-classes', [
            'education_level_id' => $level->id,
            'education_program_id' => $secondProgram->id,
            'specialization_id' => $specialization->id,
            'academic_year_id' => $year->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'specialization_id',
            ]);
    }

    public function test_duplicate_school_class_configuration_is_rejected(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $schoolClass = $this->createSchoolClass();

        $this->postJson('/api/school-classes', [
            'education_level_id' => $schoolClass->education_level_id,
            'education_program_id' => $schoolClass->education_program_id,
            'specialization_id' => $schoolClass->specialization_id,
            'academic_year_id' => $schoolClass->academic_year_id,
            'section' => $schoolClass->section,
        ])
            ->assertUnprocessable();
    }

    public function test_same_class_configuration_is_allowed_in_another_academic_year(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $level = $this->createEducationLevel();

        $firstYear = $this->createAcademicYear();
        $secondYear = $this->createAcademicYear();

        $this->createSchoolClass([
            'education_level_id' => $level->id,
            'academic_year_id' => $firstYear->id,
        ]);

        $this->postJson('/api/school-classes', [
            'education_level_id' => $level->id,
            'academic_year_id' => $secondYear->id,
            'section' => 'A',
        ])
            ->assertCreated();
    }

    public function test_admin_can_update_a_school_class(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $schoolClass = $this->createSchoolClass();

        $this->putJson(
            "/api/school-classes/{$schoolClass->id}",
            ['section' => 'B']
        )
            ->assertOk();

        $this->assertDatabaseHas('classes', [
            'id' => $schoolClass->id,
            'section' => 'B',
        ]);
    }

    public function test_partial_update_preserves_omitted_fields(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $schoolClass = $this->createSchoolClass();

        $this->patchJson(
            "/api/school-classes/{$schoolClass->id}",
            ['section' => 'B']
        )->assertOk();

        $this->assertDatabaseHas('classes', [
            'id' => $schoolClass->id,
            'education_level_id' => $schoolClass->education_level_id,
            'education_program_id' => null,
            'specialization_id' => null,
            'academic_year_id' => $schoolClass->academic_year_id,
            'section' => 'B',
        ]);
    }

    public function test_update_rejects_a_duplicate_school_class_configuration(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $level = $this->createEducationLevel();
        $year = $this->createAcademicYear();

        $firstClass = $this->createSchoolClass([
            'education_level_id' => $level->id,
            'academic_year_id' => $year->id,
            'section' => 'A',
        ]);

        $secondClass = $this->createSchoolClass([
            'education_level_id' => $level->id,
            'academic_year_id' => $year->id,
            'section' => 'B',
        ]);

        $this->patchJson(
            "/api/school-classes/{$secondClass->id}",
            ['section' => 'A']
        )
            ->assertUnprocessable();
    }

    public function test_admin_can_delete_a_school_class_without_dependencies(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $schoolClass = $this->createSchoolClass();

        $this->deleteJson(
            "/api/school-classes/{$schoolClass->id}"
        )->assertOk();

        $this->assertDatabaseMissing('classes', [
            'id' => $schoolClass->id,
        ]);
    }

    public function test_school_class_with_enrollments_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $schoolClass = $this->createSchoolClass();

        $studentId = DB::table('students')->insertGetId([
            'first_name' => 'Test',
            'last_name' => 'Student',
            'date_of_birth' => '2008-05-10',
            'gender' => 'Male',
            'place_of_birth' => 'Cotonou',
            'address' => 'Test address',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('enrollments')->insert([
            'student_id' => $studentId,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $schoolClass->academic_year_id,
            'student_matricule' => 'TEST-001',
            'enrollment_date' => '2026-09-01',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deleteJson(
            "/api/school-classes/{$schoolClass->id}"
        )->assertStatus(409);

        $this->assertDatabaseHas('classes', [
            'id' => $schoolClass->id,
        ]);
    }

    public function test_school_class_with_class_subjects_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $schoolClass = $this->createSchoolClass();

        $subjectId = DB::table('subjects')->insertGetId([
            'name' => 'Mathematics',
            'code' => 'MATH-' . Str::upper(Str::random(6)),
            'description' => 'Mathematics',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('class_subjects')->insert([
            'class_id' => $schoolClass->id,
            'subject_id' => $subjectId,
            'coefficient' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deleteJson(
            "/api/school-classes/{$schoolClass->id}"
        )->assertStatus(409);

        $this->assertDatabaseHas('classes', [
            'id' => $schoolClass->id,
        ]);
    }


    public function test_school_class_with_assessments_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $schoolClass = $this->createSchoolClass();

        $program = $this->createEducationProgram();

        $subjectId = DB::table('subjects')->insertGetId([
            'name' => 'Mathematics',
            'code' => 'MATH-' . Str::upper(Str::random(6)),
            'description' => 'Mathematics',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classSubjectId = DB::table('class_subjects')->insertGetId([
            'class_id' => $schoolClass->id,
            'subject_id' => $subjectId,
            'coefficient' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $academicYear = AcademicYear::findOrFail(
            $schoolClass->academic_year_id
        );

        $academicPeriodId = DB::table('academic_periods')->insertGetId([
            'academic_year_id' => $academicYear->id,
            'name' => 'First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-31',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $gradingScaleId = DB::table('grading_scales')->insertGetId([
            'name' => 'Test Scale ' . Str::upper(Str::random(6)),
            'minimum_score' => 0,
            'maximum_score' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assessmentTypeId = DB::table('assessment_types')->insertGetId([
            'name' => 'Test Assessment ' . Str::upper(Str::random(6)),
            'description' => 'Test assessment type',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('assessments')->insert([
            'title' => 'Mathematics Test',
            'class_subject_id' => $classSubjectId,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $academicYear->id,
            'academic_period_id' => $academicPeriodId,
            'grading_scale_id' => $gradingScaleId,
            'assessment_type_id' => $assessmentTypeId,
            'description' => 'Test assessment',
            'assessment_date' => '2026-10-15',
            'max_score' => 20,
            'weight' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deleteJson(
            "/api/school-classes/{$schoolClass->id}"
        )->assertStatus(409);

        $this->assertDatabaseHas('classes', [
            'id' => $schoolClass->id,
        ]);
    }


    public function test_school_class_with_deliberations_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->createUser(User::ROLE_ADMIN));

        $schoolClass = $this->createSchoolClass();

        $academicYear = AcademicYear::findOrFail(
            $schoolClass->academic_year_id
        );

        $academicPeriodId = DB::table('academic_periods')->insertGetId([
            'academic_year_id' => $academicYear->id,
            'name' => 'First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-31',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = $this->createUser(User::ROLE_ADMIN);

        DB::table('deliberations')->insert([
            'academic_period_id' => $academicPeriodId,
            'class_id' => $schoolClass->id,
            'conducted_by' => $user->id,
            'deliberation_date' => '2026-12-15',
            'status' => 'DRAFT',
            'comments' => 'Test deliberation',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deleteJson(
            "/api/school-classes/{$schoolClass->id}"
        )->assertStatus(409);

        $this->assertDatabaseHas('classes', [
            'id' => $schoolClass->id,
        ]);
    }



    public function test_school_class_belongs_to_its_education_level(): void
    {
        $schoolClass = $this->createSchoolClass();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $schoolClass->educationLevel()
        );
    }

    public function test_school_class_belongs_to_its_education_program(): void
    {
        $schoolClass = $this->createSchoolClass();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $schoolClass->educationProgram()
        );
    }

    public function test_school_class_belongs_to_its_specialization(): void
    {
        $schoolClass = $this->createSchoolClass();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $schoolClass->specialization()
        );
    }

    public function test_school_class_belongs_to_its_academic_year(): void
    {
        $schoolClass = $this->createSchoolClass();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $schoolClass->academicYear()
        );
    }

    public function test_school_class_has_many_enrollments(): void
    {
        $schoolClass = $this->createSchoolClass();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $schoolClass->enrollments()
        );
    }

    public function test_school_class_has_many_class_subjects(): void
    {
        $schoolClass = $this->createSchoolClass();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $schoolClass->classSubjects()
        );
    }

    public function test_school_class_has_many_assessments(): void
    {
        $schoolClass = $this->createSchoolClass();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $schoolClass->assessments()
        );
    }

    public function test_school_class_has_many_deliberations(): void
    {
        $schoolClass = $this->createSchoolClass();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $schoolClass->deliberations()
        );
    }
}
