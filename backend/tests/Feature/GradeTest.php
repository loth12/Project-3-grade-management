<?php

namespace Tests\Feature;

use App\Models\Grade;
use App\Models\GradeValidation;
use App\Models\User;
use App\Services\GradeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\CreatesGradeFixtures;
use Tests\TestCase;

class GradeTest extends TestCase
{
    use RefreshDatabase;
    use CreatesGradeFixtures;

    /**
     * Connecte un utilisateur du rôle demandé (enseignant par défaut).
     */
    private function authenticate(string $role = User::ROLE_TEACHER): User
    {
        $user = $this->createUserWithRole($role);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_un_utilisateur_non_connecte_recoit_401(): void
    {
        $this->getJson('/api/grades')->assertStatus(401);
        $this->postJson('/api/grades', [])->assertStatus(401);
    }

    public function test_saisie_d_une_note_chiffree(): void
    {
        $this->authenticate();
        $assessment = $this->createAssessment();
        $enrollmentId = $this->enrollStudent($assessment);

        $this->postJson('/api/grades', [
            'assessment_id' => $assessment->id,
            'enrollment_id' => $enrollmentId,
            'status' => Grade::STATUS_GRADED,
            'score' => 15.5,
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.score', 15.5)
            ->assertJsonPath('data.class_id', $assessment->class_id);

        $this->assertDatabaseCount('grades', 1);
    }

    public function test_saisie_d_un_absent_sans_note(): void
    {
        $this->authenticate();
        $assessment = $this->createAssessment();

        $this->postJson('/api/grades', [
            'assessment_id' => $assessment->id,
            'enrollment_id' => $this->enrollStudent($assessment),
            'status' => Grade::STATUS_ABSENT,
        ])->assertStatus(201)->assertJsonPath('data.score', null);
    }

    public function test_note_superieure_au_maximum_refusee(): void
    {
        $this->authenticate();
        $assessment = $this->createAssessment(20);

        $this->postJson('/api/grades', [
            'assessment_id' => $assessment->id,
            'enrollment_id' => $this->enrollStudent($assessment),
            'status' => Grade::STATUS_GRADED,
            'score' => 21,
        ])->assertStatus(422)->assertJsonValidationErrors('score');
    }

    public function test_statut_et_note_incoherents_refuses(): void
    {
        $this->authenticate();
        $assessment = $this->createAssessment();
        $enrollmentId = $this->enrollStudent($assessment);

        // GRADED sans note
        $this->postJson('/api/grades', [
            'assessment_id' => $assessment->id, 'enrollment_id' => $enrollmentId, 'status' => Grade::STATUS_GRADED,
        ])->assertStatus(422)->assertJsonValidationErrors('score');

        // ABSENT avec une note
        $this->postJson('/api/grades', [
            'assessment_id' => $assessment->id, 'enrollment_id' => $enrollmentId, 'status' => Grade::STATUS_ABSENT, 'score' => 10,
        ])->assertStatus(422)->assertJsonValidationErrors('score');
    }

    public function test_eleve_d_une_autre_classe_refuse(): void
    {
        $this->authenticate();
        $assessment = $this->createAssessment();
        $otherAssessment = $this->createAssessment();

        $this->postJson('/api/grades', [
            'assessment_id' => $assessment->id,
            'enrollment_id' => $this->enrollStudent($otherAssessment),
            'status' => Grade::STATUS_GRADED,
            'score' => 10,
        ])->assertStatus(422)->assertJsonValidationErrors('enrollment_id');
    }

    public function test_deuxieme_note_pour_le_meme_eleve_refusee(): void
    {
        $this->authenticate();
        $assessment = $this->createAssessment();
        $payload = [
            'assessment_id' => $assessment->id,
            'enrollment_id' => $this->enrollStudent($assessment),
            'status' => Grade::STATUS_GRADED,
            'score' => 10,
        ];

        $this->postJson('/api/grades', $payload)->assertStatus(201);
        $this->postJson('/api/grades', $payload)->assertStatus(422)->assertJsonValidationErrors('enrollment_id');
    }

    public function test_saisie_en_lot(): void
    {
        $this->authenticate();
        $assessment = $this->createAssessment();

        $this->postJson("/api/assessments/{$assessment->id}/grades/bulk", [
            'grades' => [
                ['enrollment_id' => $this->enrollStudent($assessment), 'status' => Grade::STATUS_GRADED, 'score' => 12],
                ['enrollment_id' => $this->enrollStudent($assessment), 'status' => Grade::STATUS_EXCUSED],
                ['enrollment_id' => $this->enrollStudent($assessment), 'status' => Grade::STATUS_GRADED, 'score' => 18.25],
            ],
        ])->assertStatus(201)->assertJsonCount(3, 'data');

        $this->assertDatabaseCount('grades', 3);
    }

    public function test_saisie_en_lot_tout_ou_rien(): void
    {
        $this->authenticate();
        $assessment = $this->createAssessment(20);

        // Une seule ligne invalide (25 > 20) : aucune note ne doit être enregistrée.
        $this->postJson("/api/assessments/{$assessment->id}/grades/bulk", [
            'grades' => [
                ['enrollment_id' => $this->enrollStudent($assessment), 'status' => Grade::STATUS_GRADED, 'score' => 12],
                ['enrollment_id' => $this->enrollStudent($assessment), 'status' => Grade::STATUS_GRADED, 'score' => 25],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors('grades.1.score');

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_modification_sans_motif_refusee(): void
    {
        $this->authenticate();
        $grade = $this->createGrade();

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => Grade::STATUS_GRADED,
            'score' => 14,
        ])->assertStatus(422)->assertJsonValidationErrors('reason');
    }

    public function test_modification_avec_motif(): void
    {
        $this->authenticate();
        $grade = $this->createGrade();

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => Grade::STATUS_GRADED,
            'score' => 14,
            'reason' => 'Erreur de report',
        ])->assertStatus(200)->assertJsonPath('data.score', 14);
    }

    public function test_note_verrouillee_ne_peut_plus_etre_modifiee(): void
    {
        $this->authenticate();
        $grade = $this->createGrade();
        $this->lockAssessment($grade->assessment, GradeValidation::APPROVED);

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => Grade::STATUS_GRADED, 'score' => 14, 'reason' => 'Correction',
        ])->assertStatus(409)->assertJsonPath('message', GradeService::LOCKED_APPROVED_MESSAGE);

        $this->deleteJson("/api/grades/{$grade->id}")->assertStatus(409);

        $this->postJson('/api/grades', [
            'assessment_id' => $grade->assessment_id,
            'enrollment_id' => $this->enrollStudent($grade->assessment),
            'status' => Grade::STATUS_ABSENT,
        ])->assertStatus(409);
    }

    public function test_note_en_attente_de_validation_est_gelee(): void
    {
        $this->authenticate();
        $grade = $this->createGrade();
        $this->lockAssessment($grade->assessment, GradeValidation::PENDING);

        $this->postJson("/api/assessments/{$grade->assessment_id}/grades/bulk", [
            'grades' => [['enrollment_id' => $this->enrollStudent($grade->assessment), 'status' => Grade::STATUS_ABSENT]],
        ])->assertStatus(409)->assertJsonPath('message', GradeService::LOCKED_PENDING_MESSAGE);
    }

    public function test_apres_un_rejet_les_notes_redeviennent_modifiables(): void
    {
        $this->authenticate();
        $grade = $this->createGrade();
        $this->lockAssessment($grade->assessment, GradeValidation::REJECTED);

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => Grade::STATUS_GRADED, 'score' => 9, 'reason' => 'Demande du validateur',
        ])->assertStatus(200);
    }

    /**
     * Une évaluation approuvée reste verrouillée pour toujours,
     * même si une soumission rejetée arrive après (par erreur ou par un bug ailleurs).
     */
    public function test_une_evaluation_approuvee_reste_verrouillee_meme_apres_un_rejet(): void
    {
        $this->authenticate();
        $grade = $this->createGrade();
        $this->lockAssessment($grade->assessment, GradeValidation::APPROVED);
        $this->lockAssessment($grade->assessment, GradeValidation::REJECTED);

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => Grade::STATUS_GRADED, 'score' => 9, 'reason' => 'Tentative après approbation',
        ])->assertStatus(409)->assertJsonPath('message', GradeService::LOCKED_APPROVED_MESSAGE);

        $this->deleteJson("/api/grades/{$grade->id}")->assertStatus(409);
    }

    public function test_eleve_dont_l_inscription_n_est_plus_active_ne_peut_pas_etre_note(): void
    {
        $this->authenticate();
        $assessment = $this->createAssessment();
        $enrollmentId = $this->enrollStudent($assessment);
        $this->endEnrollment($enrollmentId, 'TRANSFERRED');

        $this->postJson('/api/grades', [
            'assessment_id' => $assessment->id,
            'enrollment_id' => $enrollmentId,
            'status' => Grade::STATUS_GRADED,
            'score' => 12,
        ])->assertStatus(422)->assertJsonValidationErrors('enrollment_id');

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_saisie_en_lot_refusee_si_une_inscription_n_est_plus_active(): void
    {
        $this->authenticate();
        $assessment = $this->createAssessment();
        $active = $this->enrollStudent($assessment);
        $withdrawn = $this->enrollStudent($assessment);
        $this->endEnrollment($withdrawn, 'WITHDRAWN');

        $this->postJson("/api/assessments/{$assessment->id}/grades/bulk", [
            'grades' => [
                ['enrollment_id' => $active, 'status' => Grade::STATUS_GRADED, 'score' => 15],
                ['enrollment_id' => $withdrawn, 'status' => Grade::STATUS_GRADED, 'score' => 11],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors('grades.1.enrollment_id');

        // Tout ou rien : la note de l'élève actif n'est pas créée non plus.
        $this->assertDatabaseCount('grades', 0);
    }

    /**
     * Choix assumé : une note saisie quand l'élève était inscrit peut encore être corrigée
     * après son départ (par exemple après un rejet du validateur).
     */
    public function test_une_note_existante_reste_corrigeable_apres_la_fin_de_l_inscription(): void
    {
        $this->authenticate();
        $grade = $this->createGrade();
        $this->endEnrollment($grade->enrollment_id, 'TRANSFERRED');

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => Grade::STATUS_GRADED, 'score' => 12, 'reason' => 'Erreur de calcul',
        ])->assertStatus(200)->assertJsonPath('data.score', 12);
    }

    public function test_suppression_d_une_note_sans_historique(): void
    {
        $this->authenticate();
        $grade = $this->createGrade();

        $this->deleteJson("/api/grades/{$grade->id}")->assertStatus(200);
        $this->assertDatabaseCount('grades', 0);
    }

    public function test_suppression_refusee_si_historique(): void
    {
        $this->authenticate();
        $grade = $this->createGrade();

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => Grade::STATUS_ABSENT, 'reason' => 'Élève absent en réalité',
        ])->assertStatus(200);

        $this->deleteJson("/api/grades/{$grade->id}")->assertStatus(409);
    }

    public function test_liste_filtree_par_evaluation(): void
    {
        $this->authenticate();
        $grade = $this->createGrade();
        $this->createGrade(); // note d'une autre évaluation

        $this->getJson("/api/grades?assessment_id={$grade->assessment_id}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $grade->id);
    }

    public function test_note_introuvable_renvoie_404(): void
    {
        $this->authenticate();

        $this->getJson('/api/grades/999999')->assertStatus(404);
    }

    public function test_un_eleve_recoit_403_sur_toutes_les_routes_des_notes(): void
    {
        $grade = $this->createGrade();
        $this->authenticate(User::ROLE_STUDENT);

        // Données valides : on vérifie que le refus vient du rôle, pas de la validation (sinon 422).
        $this->getJson('/api/grades')->assertStatus(403);
        $this->getJson("/api/grades/{$grade->id}")->assertStatus(403);
        $this->getJson("/api/grades/{$grade->id}/histories")->assertStatus(403);
        $this->postJson('/api/grades', [
            'assessment_id' => $grade->assessment_id,
            'enrollment_id' => $this->enrollStudent($grade->assessment),
            'status' => Grade::STATUS_ABSENT,
        ])->assertStatus(403);
        $this->postJson("/api/assessments/{$grade->assessment_id}/grades/bulk", [
            'grades' => [['enrollment_id' => $this->enrollStudent($grade->assessment), 'status' => Grade::STATUS_ABSENT]],
        ])->assertStatus(403);
        $this->putJson("/api/grades/{$grade->id}", [
            'status' => Grade::STATUS_GRADED, 'score' => 20, 'reason' => 'Je me mets 20',
        ])->assertStatus(403);
        $this->deleteJson("/api/grades/{$grade->id}")->assertStatus(403);

        // Rien n'a changé en base.
        $this->assertDatabaseCount('grades', 1);
        $this->assertDatabaseHas('grades', ['id' => $grade->id, 'score' => 10]);
        $this->assertDatabaseCount('grade_histories', 0);
    }

    public function test_un_parent_recoit_403(): void
    {
        $this->authenticate(User::ROLE_GUARDIAN);

        $this->getJson('/api/grades')->assertStatus(403);
    }

    public function test_un_administrateur_peut_saisir_une_note(): void
    {
        $this->authenticate(User::ROLE_ADMIN);
        $assessment = $this->createAssessment();

        $this->postJson('/api/grades', [
            'assessment_id' => $assessment->id,
            'enrollment_id' => $this->enrollStudent($assessment),
            'status' => Grade::STATUS_GRADED,
            'score' => 12,
        ])->assertStatus(201);
    }

    /**
     * Crée directement en base une note de 10/20.
     */
    private function createGrade(): Grade
    {
        $assessment = $this->createAssessment();

        return Grade::create([
            'assessment_id' => $assessment->id,
            'class_id' => $assessment->class_id,
            'enrollment_id' => $this->enrollStudent($assessment),
            'status' => Grade::STATUS_GRADED,
            'score' => 10,
        ]);
    }
}
