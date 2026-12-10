<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\Deliberation;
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

class ReportCardTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_users_cannot_list_report_cards(): void
    {
        $this->getJson('/api/report-cards')
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_list_report_cards(): void
    {
        Sanctum::actingAs($this->createUser('STUDENT'));

        $this->getJson('/api/report-cards')
            ->assertForbidden();
    }

    public function test_admin_can_list_report_cards(): void
    {
        $context = $this->createGenerationContext();

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ])->assertCreated();

        $this->getJson('/api/report-cards')
            ->assertOk();
    }

    /*
    |--------------------------------------------------------------------------
    | Creating report cards
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_users_cannot_create_report_cards(): void
    {
        $this->postJson('/api/report-cards', [])
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_create_report_cards(): void
    {
        $context = $this->createGenerationContext();

        Sanctum::actingAs($this->createUser('TEACHER'));

        $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ])->assertForbidden();
    }

    public function test_admin_can_generate_a_report_card(): void
    {
        $context = $this->createGenerationContext();

        Sanctum::actingAs($this->createUser());

        $response = $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.status', 'DRAFT')
            ->assertJsonPath('data.overall_average', '14.67')
            ->assertJsonPath('data.class_rank', 2);

        $this->assertDatabaseHas('report_cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
            'status' => 'DRAFT',
            'published_by' => null,
            'class_rank' => 2,
        ]);

        $this->assertDatabaseCount('report_card_items', 2);
    }

    public function test_generated_report_card_contains_subject_snapshots(): void
    {
        $context = $this->createGenerationContext();

        Sanctum::actingAs($this->createUser());

        $response = $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ])->assertCreated();

        $items = $response->json('data.report_card_items');

        $this->assertCount(2, $items);

        $this->assertDatabaseHas('report_card_items', [
            'report_card_id' => $response->json('data.id'),
            'subject_id' => $context['subjects'][0]['subjectId'],
            'subject_name' => $context['subjects'][0]['name'],
            'coefficient' => 2,
            'average' => 14,
            'teacher_comment' => null,
        ]);

        $this->assertDatabaseHas('report_card_items', [
            'report_card_id' => $response->json('data.id'),
            'subject_id' => $context['subjects'][1]['subjectId'],
            'subject_name' => $context['subjects'][1]['name'],
            'coefficient' => 1,
            'average' => 16,
            'teacher_comment' => null,
        ]);
    }

    public function test_admin_cannot_create_a_report_card_without_enrollment(): void
    {
        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/report-cards', [
            'academic_period_id' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['enrollment_id']);
    }

    public function test_admin_cannot_create_a_report_card_without_academic_period(): void
    {
        $context = $this->createGenerationContext();

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['academic_period_id']);
    }

    public function test_admin_cannot_use_a_nonexistent_enrollment(): void
    {
        $context = $this->createGenerationContext();

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/report-cards', [
            'enrollment_id' => 999999,
            'academic_period_id' => $context['period']->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['enrollment_id']);
    }

    public function test_admin_cannot_use_a_nonexistent_academic_period(): void
    {
        $context = $this->createGenerationContext();

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => 999999,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['academic_period_id']);
    }

    public function test_admin_cannot_supply_generated_report_card_fields(): void
    {
        $context = $this->createGenerationContext();

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
            'status' => 'PUBLISHED',
            'overall_average' => 18,
            'class_rank' => 1,
            'published_by' => 1,
            'published_at' => now()->toISOString(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'status',
                'overall_average',
                'class_rank',
                'published_by',
                'published_at',
            ]);
    }

    public function test_report_card_cannot_be_generated_for_another_academic_year(): void
    {
        $context = $this->createGenerationContext();

        $otherYear = $this->createAcademicYear('2027-2028');
        $otherPeriod = $this->createAcademicPeriod($otherYear);

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $otherPeriod->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['report_card']);
    }

    public function test_report_card_requires_a_completed_deliberation(): void
    {
        $context = $this->createGenerationContext();

        $context['deliberation']->update([
            'status' => 'DRAFT',
        ]);

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['report_card']);
    }

    public function test_report_card_requires_an_approved_official_result(): void
    {
        $context = $this->createGenerationContext(
            createOfficialResult: false
        );

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['report_card']);
    }

    public function test_report_card_requires_accepted_subject_proposals(): void
    {
        $context = $this->createGenerationContext(
            createProposals: false
        );

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['report_card']);
    }

    public function test_report_card_requires_an_accepted_proposal_for_every_assessed_subject(): void
    {
        $context = $this->createGenerationContext(
            createProposals: false
        );

        $this->insertAcceptedProposal(
            $context['deliberation']->id,
            $context['enrollment']->id,
            $context['subjects'][0]['classSubjectId'],
            14
        );

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['report_card']);
    }

    public function test_report_card_requires_assessed_subjects(): void
    {
        $context = $this->createGenerationContext(
            createAssessments: false
        );

        Sanctum::actingAs($this->createUser());

        $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['report_card']);
    }

    public function test_admin_cannot_generate_duplicate_report_cards(): void
    {
        $context = $this->createGenerationContext();

        Sanctum::actingAs($this->createUser());

        $payload = [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ];

        $this->postJson('/api/report-cards', $payload)
            ->assertCreated();

        $this->postJson('/api/report-cards', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['report_card']);

        $this->assertDatabaseCount('report_cards', 1);
    }

    /*
    |--------------------------------------------------------------------------
    | Showing report cards
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_users_cannot_show_a_report_card(): void
    {
        $reportCard = $this->createDraftReportCard();

        $this->getJson("/api/report-cards/{$reportCard->id}")
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_show_a_report_card(): void
    {
        $reportCard = $this->createDraftReportCard();

        Sanctum::actingAs($this->createUser('STUDENT'));

        $this->getJson("/api/report-cards/{$reportCard->id}")
            ->assertForbidden();
    }

    public function test_admin_can_show_a_report_card_with_its_relationships(): void
    {
        $context = $this->createGenerationContext();

        Sanctum::actingAs($this->createUser());

        $created = $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ])->assertCreated();

        $reportCardId = $created->json('data.id');

        $this->getJson("/api/report-cards/{$reportCardId}")
            ->assertOk()
            ->assertJsonPath('data.id', $reportCardId)
            ->assertJsonStructure([
                'data' => [
                    'enrollment',
                    'academic_period',
                    'publisher',
                    'report_card_items',
                ],
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Updating report cards
    |--------------------------------------------------------------------------
    */

    public function test_admin_cannot_update_a_report_card_through_the_update_endpoint(): void
    {
        $reportCard = $this->createDraftReportCard();

        Sanctum::actingAs($this->createUser());

        $this->putJson("/api/report-cards/{$reportCard->id}", [
            'status' => 'PUBLISHED',
        ])
            ->assertStatus(405);
    }

    /*
    |--------------------------------------------------------------------------
    | Publishing report cards
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_users_cannot_publish_report_cards(): void
    {
        $reportCard = $this->createDraftReportCard();

        $this->postJson("/api/report-cards/{$reportCard->id}/publish")
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_publish_report_cards(): void
    {
        $reportCard = $this->createDraftReportCard();

        Sanctum::actingAs($this->createUser('TEACHER'));

        $this->postJson("/api/report-cards/{$reportCard->id}/publish")
            ->assertForbidden();
    }

    public function test_admin_can_publish_a_draft_report_card(): void
    {
        $context = $this->createGenerationContext();

        $admin = $this->createUser();

        Sanctum::actingAs($admin);

        $created = $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ])->assertCreated();

        $reportCardId = $created->json('data.id');

        $this->postJson("/api/report-cards/{$reportCardId}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'PUBLISHED')
            ->assertJsonPath('data.published_by', $admin->id);

        $this->assertDatabaseHas('report_cards', [
            'id' => $reportCardId,
            'status' => 'PUBLISHED',
            'published_by' => $admin->id,
        ]);

        $this->assertNotNull(
            ReportCard::findOrFail($reportCardId)->published_at
        );
    }

    public function test_admin_cannot_publish_a_report_card_twice(): void
    {
        $context = $this->createGenerationContext();

        Sanctum::actingAs($this->createUser());

        $created = $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ])->assertCreated();

        $reportCardId = $created->json('data.id');

        $this->postJson("/api/report-cards/{$reportCardId}/publish")
            ->assertOk();

        $this->postJson("/api/report-cards/{$reportCardId}/publish")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['report_card']);
    }

    public function test_report_card_cannot_be_published_without_items(): void
    {
        $reportCard = $this->createBareDraftReportCard();

        Sanctum::actingAs($this->createUser());

        $this->postJson("/api/report-cards/{$reportCard->id}/publish")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['report_card']);
    }

    /*
    |--------------------------------------------------------------------------
    | Deleting report cards
    |--------------------------------------------------------------------------
    */

    public function test_unauthenticated_users_cannot_delete_report_cards(): void
    {
        $reportCard = $this->createDraftReportCard();

        $this->deleteJson("/api/report-cards/{$reportCard->id}")
            ->assertUnauthorized();
    }

    public function test_non_admin_users_cannot_delete_report_cards(): void
    {
        $reportCard = $this->createDraftReportCard();

        Sanctum::actingAs($this->createUser('STUDENT'));

        $this->deleteJson("/api/report-cards/{$reportCard->id}")
            ->assertForbidden();
    }

    public function test_admin_can_delete_a_draft_report_card(): void
    {
        $reportCard = $this->createDraftReportCard();

        Sanctum::actingAs($this->createUser());

        $this->deleteJson("/api/report-cards/{$reportCard->id}")
            ->assertOk();

        $this->assertDatabaseMissing('report_cards', [
            'id' => $reportCard->id,
        ]);
    }

    public function test_admin_cannot_delete_a_published_report_card(): void
    {
        $reportCard = $this->createPublishedReportCard();

        Sanctum::actingAs($this->createUser());

        $this->deleteJson("/api/report-cards/{$reportCard->id}")
            ->assertUnprocessable();

        $this->assertDatabaseHas('report_cards', [
            'id' => $reportCard->id,
            'status' => 'PUBLISHED',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Model relationships
    |--------------------------------------------------------------------------
    */

    public function test_report_card_belongs_to_an_enrollment(): void
    {
        $reportCard = $this->createDraftReportCard();

        $this->assertInstanceOf(
            Enrollment::class,
            $reportCard->enrollment
        );
    }

    public function test_report_card_belongs_to_an_academic_period(): void
    {
        $reportCard = $this->createDraftReportCard();

        $this->assertInstanceOf(
            AcademicPeriod::class,
            $reportCard->academicPeriod
        );
    }

    public function test_report_card_belongs_to_its_publisher(): void
    {
        $reportCard = $this->createPublishedReportCard();

        $this->assertInstanceOf(
            User::class,
            $reportCard->publisher
        );
    }

    public function test_report_card_has_many_report_card_items(): void
    {
        $reportCard = $this->createDraftReportCard();

        $this->assertInstanceOf(
            ReportCardItem::class,
            $reportCard->reportCardItems()->first()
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

    private function createStudent(): Student
    {
        return Student::create([
            'first_name' => 'Test',
            'last_name' => 'Student',
            'date_of_birth' => '2010-05-15',
            'gender' => 'Male',
            'place_of_birth' => 'Porto-Novo',
            'address' => 'Test address',
            'phone_number' => '90000000',
        ]);
    }

    private function createAcademicYear(
        string $name = '2026-2027'
    ): AcademicYear {
        return AcademicYear::create([
            'name' => $name . '-' . Str::random(5),
            'start_date' => '2026-09-01',
            'end_date' => '2027-07-31',
            'is_active' => false,
        ]);
    }

    private function createAcademicPeriod(
        AcademicYear $year
    ): AcademicPeriod {
        return AcademicPeriod::create([
            'academic_year_id' => $year->id,
            'name' => 'First Term',
            'start_date' => '2026-09-01',
            'end_date' => '2026-12-20',
        ]);
    }

    private function createSchoolClass(
        AcademicYear $year
    ): SchoolClass {
        $level = EducationLevel::create([
            'name' => 'Secondary ' . Str::random(5),
            'code' => Str::upper(Str::random(8)),
            'description' => 'Test education level.',
            'display_order' => 1,
        ]);

        return SchoolClass::create([
            'education_level_id' => $level->id,
            'education_program_id' => null,
            'specialization_id' => null,
            'academic_year_id' => $year->id,
            'section' => Str::upper(Str::random(4)),
        ]);
    }

    private function createEnrollment(
        Student $student,
        AcademicYear $year,
        SchoolClass $schoolClass
    ): Enrollment {
        return Enrollment::create([
            'student_id' => $student->id,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $year->id,
            'student_matricule' => 'MAT-' . Str::upper(Str::random(8)),
            'enrollment_date' => '2026-09-15',
            'enrollment_type' => 'NEW',
            'status' => 'ACTIVE',
        ])->refresh();
    }

    private function createClassSubject(
        int $classId,
        int $coefficient = 1
    ): array {
        $name = 'Subject ' . Str::random(5);

        $subjectId = DB::table('subjects')->insertGetId([
            'name' => $name,
            'code' => Str::upper(Str::random(8)),
            'description' => 'Test subject.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classSubjectId = DB::table('class_subjects')->insertGetId([
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'coefficient' => $coefficient,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'subjectId' => $subjectId,
            'classSubjectId' => $classSubjectId,
            'name' => $name,
            'coefficient' => $coefficient,
        ];
    }

    private function createAssessmentAndGrade(
        int $classSubjectId,
        SchoolClass $schoolClass,
        AcademicYear $year,
        AcademicPeriod $period,
        Enrollment $enrollment
    ): void {
        $gradingScaleId = DB::table('grading_scales')->insertGetId([
            'name' => 'Test Scale ' . Str::random(8),
            'minimum_score' => 0,
            'maximum_score' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assessmentTypeId = DB::table('assessment_types')->insertGetId([
            'name' => 'Test Type ' . Str::random(8),
            'description' => 'Test assessment type.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assessmentId = DB::table('assessments')->insertGetId([
            'title' => 'Test Assessment',
            'class_subject_id' => $classSubjectId,
            'class_id' => $schoolClass->id,
            'academic_year_id' => $year->id,
            'academic_period_id' => $period->id,
            'grading_scale_id' => $gradingScaleId,
            'assessment_type_id' => $assessmentTypeId,
            'description' => null,
            'assessment_date' => '2026-10-15',
            'max_score' => 100,
            'weight' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('grades')->insert([
            'enrollment_id' => $enrollment->id,
            'assessment_id' => $assessmentId,
            'class_id' => $schoolClass->id,
            'score' => 75,
            'status' => 'GRADED',
            'comments' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertAcceptedProposal(
        int $deliberationId,
        int $enrollmentId,
        int $classSubjectId,
        float $average
    ): void {
        $teacher = $this->createUser('TEACHER');
        $reviewer = $this->createUser();

        DB::table('deliberation_results')->insert([
            'deliberation_id' => $deliberationId,
            'enrollment_id' => $enrollmentId,
            'class_subject_id' => $classSubjectId,
            'average' => $average,
            'decision' => null,
            'comments' => null,
            'submitted_by' => $teacher->id,
            'status' => 'ACCEPTED',
            'validated_by' => $reviewer->id,
            'validated_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertOfficialResult(
        int $deliberationId,
        int $enrollmentId,
        float $average
    ): void {
        $reviewer = $this->createUser();

        DB::table('deliberation_results')->insert([
            'deliberation_id' => $deliberationId,
            'enrollment_id' => $enrollmentId,
            'class_subject_id' => null,
            'average' => $average,
            'decision' => 'PASSED',
            'comments' => null,
            'submitted_by' => null,
            'status' => 'APPROVED',
            'validated_by' => $reviewer->id,
            'validated_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createGenerationContext(
        bool $createOfficialResult = true,
        bool $createProposals = true,
        bool $createAssessments = true
    ): array {
        $year = $this->createAcademicYear();
        $period = $this->createAcademicPeriod($year);
        $schoolClass = $this->createSchoolClass($year);

        $enrollment = $this->createEnrollment(
            $this->createStudent(),
            $year,
            $schoolClass
        );

        $admin = $this->createUser();

        $deliberation = Deliberation::create([
            'academic_period_id' => $period->id,
            'class_id' => $schoolClass->id,
            'conducted_by' => $admin->id,
            'deliberation_date' => '2026-10-15',
            'status' => 'COMPLETED',
            'comments' => null,
        ]);

        $subjects = [
            $this->createClassSubject($schoolClass->id, 2),
            $this->createClassSubject($schoolClass->id, 1),
        ];

        if ($createAssessments) {
            foreach ($subjects as $subject) {
                $this->createAssessmentAndGrade(
                    $subject['classSubjectId'],
                    $schoolClass,
                    $year,
                    $period,
                    $enrollment
                );
            }
        }

        if ($createProposals) {
            $this->insertAcceptedProposal(
                $deliberation->id,
                $enrollment->id,
                $subjects[0]['classSubjectId'],
                14
            );

            $this->insertAcceptedProposal(
                $deliberation->id,
                $enrollment->id,
                $subjects[1]['classSubjectId'],
                16
            );
        }

        if ($createOfficialResult) {
            $this->insertOfficialResult(
                $deliberation->id,
                $enrollment->id,
                14.67
            );

            // This student's official average is higher, so the target
            // student's expected class rank is 2.
            $otherEnrollment = $this->createEnrollment(
                $this->createStudent(),
                $year,
                $schoolClass
            );

            $this->insertOfficialResult(
                $deliberation->id,
                $otherEnrollment->id,
                18
            );
        }

        return [
            'year' => $year,
            'period' => $period,
            'schoolClass' => $schoolClass,
            'enrollment' => $enrollment,
            'deliberation' => $deliberation,
            'subjects' => $subjects,
        ];
    }

    private function createDraftReportCard(): ReportCard
    {
        $context = $this->createGenerationContext();

        Sanctum::actingAs($this->createUser());

        $response = $this->postJson('/api/report-cards', [
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
        ])->assertCreated();

        $reportCard = ReportCard::findOrFail(
            $response->json('data.id')
        );

        // Clear the admin authentication used to generate the report card.
        $this->app['auth']->forgetGuards();

        return $reportCard;
    }

    private function createBareDraftReportCard(): ReportCard
    {
        $context = $this->createGenerationContext();

        return ReportCard::create([
            'enrollment_id' => $context['enrollment']->id,
            'academic_period_id' => $context['period']->id,
            'published_by' => null,
            'status' => 'DRAFT',
            'published_at' => null,
            'overall_average' => 14.67,
            'class_rank' => 1,
        ]);
    }

    private function createPublishedReportCard(): ReportCard
    {
        $reportCard = $this->createBareDraftReportCard();

        $admin = $this->createUser();

        $reportCard->update([
            'status' => 'PUBLISHED',
            'published_by' => $admin->id,
            'published_at' => now(),
        ]);

        return $reportCard->fresh();
    }
}