<?php

namespace Tests\Feature;

use App\Models\Grade;
use App\Models\GradeValidation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\CreatesGradeFixtures;
use Tests\TestCase;

class GradeTest extends TestCase
{
    use RefreshDatabase;
    use CreatesGradeFixtures;

    private function authenticate(): User
    {
        $user = User::factory()->create();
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
        $this->lockAssessment($grade->assessment, GradeValidation::STATUS_APPROVED);

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => Grade::STATUS_GRADED, 'score' => 14, 'reason' => 'Correction',
        ])->assertStatus(409);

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
        $this->lockAssessment($grade->assessment, GradeValidation::STATUS_PENDING);

        $this->postJson("/api/assessments/{$grade->assessment_id}/grades/bulk", [
            'grades' => [['enrollment_id' => $this->enrollStudent($grade->assessment), 'status' => Grade::STATUS_ABSENT]],
        ])->assertStatus(409);
    }

    public function test_apres_un_rejet_les_notes_redeviennent_modifiables(): void
    {
        $this->authenticate();
        $grade = $this->createGrade();
        $this->lockAssessment($grade->assessment, GradeValidation::STATUS_REJECTED);

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => Grade::STATUS_GRADED, 'score' => 9, 'reason' => 'Demande du validateur',
        ])->assertStatus(200);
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
