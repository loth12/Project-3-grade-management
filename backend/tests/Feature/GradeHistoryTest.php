<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Grade;
use App\Models\GradeHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GradeHistoryTest extends TestCase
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

    private function createGradeContext(): array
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

        $classId = DB::table('classes')->insertGetId([
            'education_level_id' => $educationLevelId,
            'education_program_id' => null,
            'specialization_id' => null,
            'academic_year_id' => $academicYearId,
            'section' => 'A',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $subjectId = DB::table('subjects')->insertGetId([
            'name' => 'Subject ' . $suffix,
            'code' => 'SUB-' . Str::upper(Str::random(8)),
            'description' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classSubjectId = DB::table('class_subjects')->insertGetId([
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'coefficient' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $academicPeriodId = DB::table('academic_periods')->insertGetId([
            'academic_year_id' => $academicYearId,
            'name' => 'First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-31',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $gradingScaleId = DB::table('grading_scales')->insertGetId([
            'name' => 'Scale ' . $suffix,
            'minimum_score' => 0,
            'maximum_score' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assessmentTypeId = DB::table('assessment_types')->insertGetId([
            'name' => 'Type ' . $suffix,
            'description' => 'Test assessment type.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'classId' => $classId,
            'classSubjectId' => $classSubjectId,
            'academicYearId' => $academicYearId,
            'academicPeriodId' => $academicPeriodId,
            'gradingScaleId' => $gradingScaleId,
            'assessmentTypeId' => $assessmentTypeId,
        ];
    }

    private function createGrade(array $context): Grade
    {
        $assessment = Assessment::create([
            'title' => 'Test Assessment',
            'class_subject_id' => $context['classSubjectId'],
            'class_id' => $context['classId'],
            'academic_year_id' => $context['academicYearId'],
            'academic_period_id' => $context['academicPeriodId'],
            'grading_scale_id' => $context['gradingScaleId'],
            'assessment_type_id' => $context['assessmentTypeId'],
            'description' => 'Test assessment.',
            'assessment_date' => '2026-10-15',
            'max_score' => 20,
            'weight' => 1,
        ]);

        $studentId = DB::table('students')->insertGetId([
            'first_name' => 'Test',
            'last_name' => 'Student',
            'date_of_birth' => '2010-01-01',
            'place_of_birth' => 'Porto-Novo',
            'gender' => 'Male',
            'address' => 'Test Street',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $enrollmentId = DB::table('enrollments')->insertGetId([
            'student_id' => $studentId,
            'class_id' => $context['classId'],
            'academic_year_id' => $context['academicYearId'],
            'student_matricule' => 'MAT-' . Str::uuid(),
            'enrollment_date' => '2026-09-01',
            'ended_at' => null,
            'enrollment_type' => 'NEW',
            'status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Grade::create([
            'enrollment_id' => $enrollmentId,
            'assessment_id' => $assessment->id,
            'class_id' => $context['classId'],
            'score' => 15,
            'status' => 'GRADED',
            'comments' => null,
        ]);
    }

    private function createGradeHistory(Grade $grade, User $admin): GradeHistory
    {
        return GradeHistory::create([
            'grade_id' => $grade->id,
            'changed_by' => $admin->id,
            'old_score' => 15,
            'new_score' => 18,
            'old_status' => 'GRADED',
            'new_status' => 'GRADED',
            'reason' => 'Correction after review.',
        ]);
    }



    public function test_unauthenticated_user_cannot_access_grade_histories(): void
    {
        $this->getJson('/api/grade-histories')
            ->assertUnauthorized();
    }

    public function test_non_admin_user_cannot_access_grade_histories(): void
    {
        Sanctum::actingAs($this->createUser('TEACHER'));

        $this->getJson('/api/grade-histories')
            ->assertForbidden();
    }

    public function test_admin_can_list_grade_histories(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        $context = $this->createGradeContext();
        $grade = $this->createGrade($context);
        $history = $this->createGradeHistory($grade, $admin);

        $this->getJson('/api/grade-histories')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $history->id,
                'reason' => 'Correction after review.',
            ]);
    }

    public function test_admin_can_view_a_grade_history_record(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        $context = $this->createGradeContext();
        $grade = $this->createGrade($context);
        $history = $this->createGradeHistory($grade, $admin);

        $this->getJson("/api/grade-histories/{$history->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $history->id)
            ->assertJsonPath('data.reason', 'Correction after review.')
            ->assertJsonPath('data.grade.id', $grade->id);
    }


    public function test_grade_history_cannot_be_created_through_its_api(): void
    {
        Sanctum::actingAs($this->createUser());

        $response = $this->postJson('/api/grade-histories', [
            'reason' => 'Manual history entry.',
        ]);

       $response->assertMethodNotAllowed();
    }

    public function test_grade_history_cannot_be_updated_through_its_api(): void
    {
        $admin = $this->createUser();
        Sanctum::actingAs($admin);

        $context = $this->createGradeContext();
        $grade = $this->createGrade($context);
        $history = $this->createGradeHistory($grade, $admin);

        $this->putJson("/api/grade-histories/{$history->id}", [
            'reason' => 'Modified history.',
        ])->assertMethodNotAllowed();
    }


}
