<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\Grade;
use App\Models\GradeValidation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Données de démonstration pour tester les notes dans Postman.
 *
 * Lancement : php artisan db:seed --class=GradeDemoSeeder
 *
 * Crée une évaluation ouverte avec 3 élèves inscrits (sans note) et 1 élève transféré (inscription inactive),
 * et une évaluation déjà APPROVED (donc verrouillée) avec une note, pour tester le 409.
 * Chaque lancement crée un nouveau jeu de données : on recopie les ids affichés
 * dans l'environnement Postman.
 * On passe par DB::table pour les tables des autres devs, dont certains modèles sont encore vides.
 */
class GradeDemoSeeder extends Seeder
{
    /** Mot de passe des comptes de démonstration (base locale uniquement). */
    public const DEMO_PASSWORD = 'Demo1234!';

    /**
     * Crée les comptes, l'évaluation ouverte, l'évaluation verrouillée et affiche les ids.
     */
    public function run(): void
    {
        $teacher = $this->demoUser('enseignant.demo@sgms.test', 'Enseignant Démo', User::ROLE_TEACHER);
        $student = $this->demoUser('eleve.demo@sgms.test', 'Élève Démo', User::ROLE_STUDENT);
        // La base interdit de valider sa propre soumission : il faut un deuxième compte.
        $validator = $this->demoUser('validateur.demo@sgms.test', 'Validateur Démo', User::ROLE_ADMIN);

        $now = now()->toDateTimeString();
        $t = ['created_at' => $now, 'updated_at' => $now];
        $suffix = uniqid();

        // is_active = false : une seule année peut être active, on ne touche pas à celle de l'équipe.
        $yearId = DB::table('academic_years')->insertGetId([
            'name' => 'Démo '.$suffix, 'start_date' => '2025-09-01', 'end_date' => '2026-07-31', 'is_active' => false,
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

        $common = [
            'class_subject_id' => $classSubjectId, 'class_id' => $classId, 'academic_year_id' => $yearId,
            'academic_period_id' => $periodId, 'grading_scale_id' => $scaleId, 'assessment_type_id' => $typeId,
            'max_score' => 20, 'weight' => 1,
        ];
        $open = Assessment::create(['title' => 'Devoir 1 (ouvert)', 'assessment_date' => '2025-10-15'] + $common);
        $locked = Assessment::create(['title' => 'Devoir 2 (approuvé)', 'assessment_date' => '2025-11-15'] + $common);

        $enrollments = [];
        foreach (['Ama', 'Koffi', 'Sena'] as $i => $firstName) {
            $studentId = DB::table('students')->insertGetId([
                'first_name' => $firstName, 'last_name' => 'Démo', 'date_of_birth' => '2010-01-0'.($i + 1),
                'gender' => $i === 1 ? 'Male' : 'Female', 'place_of_birth' => 'Cotonou', 'address' => 'Cotonou',
            ] + $t);
            $enrollments[] = DB::table('enrollments')->insertGetId([
                'student_id' => $studentId, 'class_id' => $classId, 'academic_year_id' => $yearId,
                'student_matricule' => 'DEMO-'.$suffix.'-'.($i + 1), 'enrollment_date' => '2025-09-01',
            ] + $t);
        }

        // Un 4e élève transféré : son inscription n'est plus ACTIVE, on ne doit plus pouvoir le noter.
        // La base exige une date de fin (ended_at) dès que le statut n'est plus ACTIVE.
        $transferredStudentId = DB::table('students')->insertGetId([
            'first_name' => 'Yao', 'last_name' => 'Démo', 'date_of_birth' => '2010-01-04',
            'gender' => 'Male', 'place_of_birth' => 'Cotonou', 'address' => 'Cotonou',
        ] + $t);
        $inactiveEnrollment = DB::table('enrollments')->insertGetId([
            'student_id' => $transferredStudentId, 'class_id' => $classId, 'academic_year_id' => $yearId,
            'student_matricule' => 'DEMO-'.$suffix.'-4', 'enrollment_date' => '2025-09-01',
            'status' => 'TRANSFERRED', 'ended_at' => '2025-11-30',
        ] + $t);

        // Une note dans l'évaluation verrouillée, puis la validation APPROVED qui la verrouille.
        $lockedGrade = Grade::create([
            'enrollment_id' => $enrollments[0], 'assessment_id' => $locked->id, 'class_id' => $classId,
            'score' => 10, 'status' => Grade::STATUS_GRADED,
        ]);
        GradeValidation::create([
            'assessment_id' => $locked->id, 'submitted_by' => $teacher->id, 'validated_by' => $validator->id,
            'status' => GradeValidation::APPROVED, 'validated_at' => now(),
        ]);

        $this->command?->info('Données de démonstration créées. À recopier dans l\'environnement Postman :');
        $this->command?->line(json_encode([
            'assessment_id' => $open->id,
            'enrollment_1' => $enrollments[0],
            'enrollment_2' => $enrollments[1],
            'enrollment_3' => $enrollments[2],
            'inactive_enrollment' => $inactiveEnrollment,
            'locked_assessment_id' => $locked->id,
            'locked_grade_id' => $lockedGrade->id,
            // Pour la collection des évaluations et de la validation (créer une évaluation par l'API).
            'class_id' => $classId,
            'class_subject_id' => $classSubjectId,
            'academic_period_id' => $periodId,
            'grading_scale_id' => $scaleId,
            'assessment_type_id' => $typeId,
        ], JSON_PRETTY_PRINT));
        $this->command?->line('Comptes : enseignant.demo@sgms.test (TEACHER), validateur.demo@sgms.test (ADMIN), '
            .'eleve.demo@sgms.test (STUDENT), mot de passe '.self::DEMO_PASSWORD);
    }

    /**
     * Crée (ou remet à jour) un compte approuvé et actif avec le rôle donné.
     */
    private function demoUser(string $email, string $name, string $role): User
    {
        return User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => self::DEMO_PASSWORD,
            'role' => $role,
            'account_status' => User::STATUS_APPROVED,
            'is_active' => true,
        ]);
    }
}
