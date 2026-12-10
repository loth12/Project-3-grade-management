<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\EducationLevel;
use App\Models\Enrollment;
use App\Models\ReportCard;
use App\Models\ReportCardItem;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportCardItemTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_users_cannot_update_report_card_items(): void
    {
        $item = $this->createReportCardItem();

        $this->patchJson("/api/report-card-items/{$item->id}", [
            'teacher_comment' => 'Good work.',
        ])->assertUnauthorized();
    }

    public function test_students_cannot_update_report_card_items(): void
    {
        $item = $this->createReportCardItem();

        Sanctum::actingAs($this->createUser('STUDENT'));

        $this->patchJson("/api/report-card-items/{$item->id}", [
            'teacher_comment' => 'Good work.',
        ])->assertForbidden();
    }

    public function test_guardians_cannot_update_report_card_items(): void
    {
        $item = $this->createReportCardItem();

        Sanctum::actingAs($this->createUser('GUARDIAN'));

        $this->patchJson("/api/report-card-items/{$item->id}", [
            'teacher_comment' => 'Good work.',
        ])->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Administrator updates
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_update_a_draft_report_card_item_comment(): void
    {
        $item = $this->createReportCardItem();

        Sanctum::actingAs($this->createUser());

        $this->patchJson("/api/report-card-items/{$item->id}", [
            'teacher_comment' => 'Excellent progress.',
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $item->id)
            ->assertJsonPath(
                'data.teacher_comment',
                'Excellent progress.'
            );

        $this->assertDatabaseHas('report_card_items', [
            'id' => $item->id,
            'teacher_comment' => 'Excellent progress.',
        ]);
    }

    public function test_admin_can_clear_a_draft_report_card_item_comment(): void
    {
        $item = $this->createReportCardItem();

        $item->update([
            'teacher_comment' => 'Previous comment.',
        ]);

        Sanctum::actingAs($this->createUser());

        $this->patchJson("/api/report-card-items/{$item->id}", [
            'teacher_comment' => null,
        ])
            ->assertOk()
            ->assertJsonPath('data.teacher_comment', null);

        $this->assertDatabaseHas('report_card_items', [
            'id' => $item->id,
            'teacher_comment' => null,
        ]);
    }

    public function test_admin_must_provide_teacher_comment_when_updating(): void
    {
        $item = $this->createReportCardItem();

        Sanctum::actingAs($this->createUser());

        $this->patchJson("/api/report-card-items/{$item->id}", [])
            ->assertUnprocessable();
    }

    public function test_admin_cannot_submit_an_invalid_teacher_comment(): void
    {
        $item = $this->createReportCardItem();

        Sanctum::actingAs($this->createUser());

        $this->patchJson("/api/report-card-items/{$item->id}", [
            'teacher_comment' => ['invalid'],
        ])->assertUnprocessable();
    }

    /*
    |--------------------------------------------------------------------------
    | Teacher updates
    |--------------------------------------------------------------------------
    */

    public function test_assigned_teacher_can_update_a_draft_report_card_item_comment(): void
    {
        $fixture = $this->createReportCardItemFixture();

        $teacherUser = $this->createUser('TEACHER');

        $this->assignTeacher(
            $teacherUser,
            $fixture['class_subject_id']
        );

        Sanctum::actingAs($teacherUser);

        $this->patchJson(
            "/api/report-card-items/{$fixture['item']->id}",
            ['teacher_comment' => 'Keep improving.']
        )
            ->assertOk()
            ->assertJsonPath(
                'data.teacher_comment',
                'Keep improving.'
            );

        $this->assertDatabaseHas('report_card_items', [
            'id' => $fixture['item']->id,
            'teacher_comment' => 'Keep improving.',
        ]);
    }

    public function test_teacher_cannot_update_a_subject_they_are_not_assigned_to(): void
    {
        $fixture = $this->createReportCardItemFixture();

        $teacherUser = $this->createUser('TEACHER');

        Sanctum::actingAs($teacherUser);

        $this->patchJson(
            "/api/report-card-items/{$fixture['item']->id}",
            ['teacher_comment' => 'Good work.']
        )->assertForbidden();
    }

    public function test_teacher_cannot_update_a_subject_assigned_to_another_class(): void
    {
        $fixture = $this->createReportCardItemFixture();

        $otherFixture = $this->createReportCardItemFixture();

        $teacherUser = $this->createUser('TEACHER');

        // The teacher is assigned to the first class only.
        $this->assignTeacher(
            $teacherUser,
            $fixture['class_subject_id']
        );

        Sanctum::actingAs($teacherUser);

        $this->patchJson(
            "/api/report-card-items/{$otherFixture['item']->id}",
            ['teacher_comment' => 'Good work.']
        )->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Published report cards
    |--------------------------------------------------------------------------
    */

    public function test_admin_cannot_update_a_published_report_card_item(): void
    {
        $item = $this->createReportCardItem(published: true);

        Sanctum::actingAs($this->createUser());

        $this->patchJson("/api/report-card-items/{$item->id}", [
            'teacher_comment' => 'Updated comment.',
        ])->assertForbidden();
    }

    public function test_teacher_cannot_update_a_published_report_card_item(): void
    {
        $fixture = $this->createReportCardItemFixture(published: true);

        $teacherUser = $this->createUser('TEACHER');

        $this->assignTeacher(
            $teacherUser,
            $fixture['class_subject_id']
        );

        Sanctum::actingAs($teacherUser);

        $this->patchJson(
            "/api/report-card-items/{$fixture['item']->id}",
            ['teacher_comment' => 'Updated comment.']
        )->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Model relationships
    |--------------------------------------------------------------------------
    */

    public function test_report_card_item_belongs_to_a_report_card(): void
    {
        $item = $this->createReportCardItem();

        $this->assertInstanceOf(
            ReportCard::class,
            $item->reportCard
        );

        $this->assertEquals(
            $item->report_card_id,
            $item->reportCard->id
        );
    }

    public function test_report_card_item_belongs_to_a_subject(): void
    {
        $item = $this->createReportCardItem();

        $this->assertEquals(
            $item->subject_id,
            $item->subject->id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Test helpers
    |--------------------------------------------------------------------------
    */

    private function createUser(string $role = 'ADMIN'): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => Str::uuid() . '@example.com',
            'password' => 'Password123!',
            'role' => $role,
            'account_status' => 'APPROVED',
            'is_active' => true,
        ]);
    }

    private function createReportCardItem(
        bool $published = false
    ): ReportCardItem {
        return $this->createReportCardItemFixture($published)['item'];
    }

    private function createReportCardItemFixture(
        bool $published = false
    ): array {
        $year = AcademicYear::create([
            'name' => 'Year ' . Str::random(8),
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_active' => false,
        ]);

        $period = AcademicPeriod::create([
            'academic_year_id' => $year->id,
            'name' => 'First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-20',
        ]);

        $level = EducationLevel::create([
            'name' => 'Secondary ' . Str::random(5),
            'code' => Str::upper(Str::random(8)),
            'description' => 'Test education level.',
            'display_order' => 1,
        ]);

        $schoolClass = SchoolClass::create([
            'education_level_id' => $level->id,
            'education_program_id' => null,
            'specialization_id' => null,
            'academic_year_id' => $year->id,
            'section' => Str::upper(Str::random(4)),
        ]);

        $student = Student::create([
            'first_name' => 'Test',
            'last_name' => 'Student',
            'date_of_birth' => '2010-05-15',
            'gender' => 'Male',
            'place_of_birth' => 'Porto-Novo',
            'address' => 'Test address',
            'phone_number' => '90000000',
        ]);

        $enrollment = Enrollment::create([
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $year->id,
            'student_matricule' => 'MAT-' . Str::upper(Str::random(8)),
            'enrollment_date' => '2026-09-15',
            'enrollment_type' => 'NEW',
            'status' => 'ACTIVE',
        ])->refresh();

        $subjectName = 'Subject ' . Str::random(5);

        $subjectId = DB::table('subjects')->insertGetId([
            'name' => $subjectName,
            'code' => Str::upper(Str::random(8)),
            'description' => 'Test subject.',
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

        $publisher = $published
            ? $this->createUser()
            : null;

        $reportCard = ReportCard::create([
            'enrollment_id' => $enrollment->id,
            'academic_period_id' => $period->id,
            'published_by' => $publisher?->id,
            'status' => $published ? 'PUBLISHED' : 'DRAFT',
            'published_at' => $published ? now() : null,
            'overall_average' => 14.50,
            'class_rank' => 1,
        ]);

        $item = ReportCardItem::create([
            'report_card_id' => $reportCard->id,
            'subject_id' => $subjectId,
            'subject_name' => $subjectName,
            'coefficient' => 2,
            'average' => 14.50,
            'teacher_comment' => null,
        ]);

        return [
            'item' => $item,
            'reportCard' => $reportCard,
            'schoolClass' => $schoolClass,
            'class_subject_id' => $classSubjectId,
            'subject_id' => $subjectId,
        ];
    }

    private function assignTeacher(
        User $teacherUser,
        int $classSubjectId
    ): void {
        $teacherId = DB::table('teachers')->insertGetId([
            'user_id' => $teacherUser->id,
            'first_name' => 'Test',
            'last_name' => 'Teacher',
            'phone_number' => '90000001',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('teacher_assignments')->insert([
            'teacher_id' => $teacherId,
            'class_subject_id' => $classSubjectId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}