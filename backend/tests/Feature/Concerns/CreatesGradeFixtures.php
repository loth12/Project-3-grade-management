<?php

namespace Tests\Feature\Concerns;

use App\Models\Assessment;
use App\Models\Grade;
use App\Models\GradeValidation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Crée les données minimales dont les notes ont besoin :
 * année, période, classe, matière, barème, type, évaluation et élèves inscrits.
 * On passe par DB::table pour ne pas dépendre des modèles des autres devs.
 */
trait CreatesGradeFixtures
{
    private function now(): string
    {
        return now()->toDateTimeString();
    }

    /**
     * Crée un compte approuvé avec le rôle demandé (TEACHER par défaut).
     * La base exige qu'un compte APPROVED ait un rôle : la factory seule ne suffit plus.
     */
    protected function createUserWithRole(string $role = User::ROLE_TEACHER): User
    {
        return User::factory()->create([
            'role' => $role,
            'account_status' => User::STATUS_APPROVED,
        ]);
    }

    /**
     * Crée tout ce qu'il faut pour une évaluation (année, période, classe, matière, barème sur 20, type),
     * sans l'évaluation elle-même. Renvoie les ids, prêts à envoyer à POST /api/assessments.
     */
    protected function createAssessmentContext(): array
    {
        $assessment = $this->createAssessment();
        $context = [
            'class_subject_id' => $assessment->class_subject_id,
            'class_id' => $assessment->class_id,
            'academic_year_id' => $assessment->academic_year_id,
            'academic_period_id' => $assessment->academic_period_id,
            'grading_scale_id' => $assessment->grading_scale_id,
            'assessment_type_id' => $assessment->assessment_type_id,
        ];
        $assessment->delete();

        return $context;
    }

    /**
     * Crée une évaluation notée sur $maxScore dans une nouvelle classe.
     */
    protected function createAssessment(float $maxScore = 20): Assessment
    {
        $t = ['created_at' => $this->now(), 'updated_at' => $this->now()];
        $suffix = uniqid();

        $yearId = DB::table('academic_years')->insertGetId([
            'name' => '2025-2026-'.$suffix, 'start_date' => '2025-09-01', 'end_date' => '2026-07-31', 'is_active' => false,
        ] + $t);

        $periodId = DB::table('academic_periods')->insertGetId([
            'academic_year_id' => $yearId, 'name' => 'Trimestre 1', 'start_date' => '2025-09-01', 'end_date' => '2025-12-20',
        ] + $t);

        $levelId = DB::table('education_levels')->insertGetId(['name' => 'Seconde', 'code' => 'L'.$suffix] + $t);
        $programId = DB::table('education_programs')->insertGetId(['name' => 'Général', 'code' => 'P'.$suffix] + $t);

        $classId = DB::table('classes')->insertGetId([
            'education_level_id' => $levelId, 'education_program_id' => $programId, 'academic_year_id' => $yearId, 'section' => 'A',
        ] + $t);

        $subjectId = DB::table('subjects')->insertGetId(['name' => 'Mathématiques', 'code' => 'M'.$suffix] + $t);
        $classSubjectId = DB::table('class_subjects')->insertGetId([
            'class_id' => $classId, 'subject_id' => $subjectId, 'coefficient' => 4,
        ] + $t);

        $scaleId = DB::table('grading_scales')->insertGetId([
            'name' => 'Sur 20 '.$suffix, 'minimum_score' => 0, 'maximum_score' => 20,
        ] + $t);
        $typeId = DB::table('assessment_types')->insertGetId(['name' => 'Devoir '.$suffix] + $t);

        return Assessment::create([
            'title' => 'Devoir 1',
            'class_subject_id' => $classSubjectId,
            'class_id' => $classId,
            'academic_year_id' => $yearId,
            'academic_period_id' => $periodId,
            'grading_scale_id' => $scaleId,
            'assessment_type_id' => $typeId,
            'assessment_date' => '2025-10-15',
            'max_score' => $maxScore,
            'weight' => 1,
        ]);
    }

    /**
     * Inscrit un nouvel élève dans la classe de l'évaluation et renvoie l'id de l'inscription.
     */
    protected function enrollStudent(Assessment $assessment): int
    {
        $t = ['created_at' => $this->now(), 'updated_at' => $this->now()];

        $studentId = DB::table('students')->insertGetId([
            'first_name' => 'Ama', 'last_name' => 'Kossi', 'date_of_birth' => '2010-01-01',
            'gender' => 'Female', 'place_of_birth' => 'Cotonou', 'address' => 'Cotonou',
        ] + $t);

        return DB::table('enrollments')->insertGetId([
            'student_id' => $studentId,
            'class_id' => $assessment->class_id,
            'academic_year_id' => $assessment->academic_year_id,
            'student_matricule' => 'MAT-'.uniqid(),
            'enrollment_date' => '2025-09-01',
        ] + $t);
    }

    /**
     * Termine une inscription (transfert, abandon...).
     * La base exige une date de fin dès que le statut n'est plus ACTIVE.
     */
    protected function endEnrollment(int $enrollmentId, string $status = 'TRANSFERRED'): void
    {
        DB::table('enrollments')->where('id', $enrollmentId)->update([
            'status' => $status,
            'ended_at' => '2025-11-30',
        ]);
    }

    /**
     * Inscrit un élève dans la classe de l'évaluation et lui donne une note (GRADED).
     */
    protected function gradeStudent(Assessment $assessment, float $score = 10): Grade
    {
        return Grade::create([
            'assessment_id' => $assessment->id,
            'class_id' => $assessment->class_id,
            'enrollment_id' => $this->enrollStudent($assessment),
            'status' => Grade::STATUS_GRADED,
            'score' => $score,
        ]);
    }

    /**
     * Simule une validation des notes de l'évaluation, pour tester le verrouillage.
     */
    protected function lockAssessment(Assessment $assessment, string $status = GradeValidation::PENDING): void
    {
        $submitter = User::factory()->create();
        $validator = $status === GradeValidation::PENDING ? null : User::factory()->create();

        GradeValidation::create([
            'assessment_id' => $assessment->id,
            'submitted_by' => $submitter->id,
            'validated_by' => $validator?->id,
            'status' => $status,
            'validated_at' => $validator ? now() : null,
        ]);
    }
}
