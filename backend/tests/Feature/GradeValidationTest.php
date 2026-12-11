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

class GradeValidationTest extends TestCase
{
    use RefreshDatabase;
    use CreatesGradeFixtures;

    /**
     * Une soumission PENDING faite par un enseignant, sur une évaluation dont tous les élèves sont notés.
     */
    private function pendingValidation(): GradeValidation
    {
        $assessment = $this->createAssessment();
        $this->gradeStudent($assessment, 12);
        $teacher = $this->createUserWithRole(User::ROLE_TEACHER);

        return GradeValidation::create([
            'assessment_id' => $assessment->id,
            'submitted_by' => $teacher->id,
            'status' => GradeValidation::PENDING,
        ]);
    }

    // ---------- Soumettre ----------

    public function test_un_enseignant_soumet_les_notes(): void
    {
        $assessment = $this->createAssessment();
        $this->gradeStudent($assessment);
        $teacher = $this->createUserWithRole(User::ROLE_TEACHER);
        Sanctum::actingAs($teacher);

        $this->postJson("/api/assessments/{$assessment->id}/validations")
            ->assertStatus(201)
            ->assertJsonPath('data.status', GradeValidation::PENDING)
            ->assertJsonPath('data.submitted_by.id', $teacher->id)
            ->assertJsonPath('data.validated_by', null);
    }

    public function test_un_eleve_ne_peut_pas_soumettre(): void
    {
        $assessment = $this->createAssessment();
        $this->gradeStudent($assessment);
        Sanctum::actingAs($this->createUserWithRole(User::ROLE_STUDENT));

        $this->postJson("/api/assessments/{$assessment->id}/validations")->assertStatus(403);
    }

    public function test_soumission_sans_aucune_note_refusee(): void
    {
        $assessment = $this->createAssessment();
        Sanctum::actingAs($this->createUserWithRole(User::ROLE_TEACHER));

        $this->postJson("/api/assessments/{$assessment->id}/validations")->assertStatus(409);
    }

    public function test_soumission_refusee_s_il_manque_la_note_d_un_eleve_actif(): void
    {
        $assessment = $this->createAssessment();
        $this->gradeStudent($assessment);
        $this->enrollStudent($assessment); // inscrit, mais pas encore noté
        Sanctum::actingAs($this->createUserWithRole(User::ROLE_TEACHER));

        $this->postJson("/api/assessments/{$assessment->id}/validations")
            ->assertStatus(409)
            ->assertJsonPath('message', fn ($m) => str_contains($m, '1 eleve'));
    }

    public function test_un_eleve_transfere_sans_note_ne_bloque_pas_la_soumission(): void
    {
        $assessment = $this->createAssessment();
        $this->gradeStudent($assessment);
        $this->endEnrollment($this->enrollStudent($assessment), 'TRANSFERRED');
        Sanctum::actingAs($this->createUserWithRole(User::ROLE_TEACHER));

        $this->postJson("/api/assessments/{$assessment->id}/validations")->assertStatus(201);
    }

    public function test_deuxieme_soumission_en_attente_refusee(): void
    {
        $validation = $this->pendingValidation();
        Sanctum::actingAs($this->createUserWithRole(User::ROLE_TEACHER));

        $this->postJson("/api/assessments/{$validation->assessment_id}/validations")->assertStatus(409);
    }

    public function test_soumission_d_une_evaluation_deja_approuvee_refusee(): void
    {
        $assessment = $this->createAssessment();
        $this->gradeStudent($assessment);
        $this->lockAssessment($assessment, GradeValidation::APPROVED);
        Sanctum::actingAs($this->createUserWithRole(User::ROLE_TEACHER));

        $this->postJson("/api/assessments/{$assessment->id}/validations")->assertStatus(409);
    }

    // ---------- Approuver ----------

    public function test_l_administrateur_approuve(): void
    {
        $validation = $this->pendingValidation();
        $admin = $this->createUserWithRole(User::ROLE_ADMIN);
        Sanctum::actingAs($admin);

        $this->postJson("/api/grade-validations/{$validation->id}/approve")
            ->assertStatus(200)
            ->assertJsonPath('data.status', GradeValidation::APPROVED)
            ->assertJsonPath('data.validated_by.id', $admin->id);

        $this->assertNotNull($validation->fresh()->validated_at);
    }

    public function test_un_enseignant_ne_peut_pas_approuver(): void
    {
        $validation = $this->pendingValidation();
        Sanctum::actingAs($this->createUserWithRole(User::ROLE_TEACHER));

        $this->postJson("/api/grade-validations/{$validation->id}/approve")->assertStatus(403);
    }

    public function test_on_ne_valide_pas_sa_propre_soumission(): void
    {
        $assessment = $this->createAssessment();
        $this->gradeStudent($assessment);
        $admin = $this->createUserWithRole(User::ROLE_ADMIN);
        $validation = GradeValidation::create([
            'assessment_id' => $assessment->id, 'submitted_by' => $admin->id, 'status' => GradeValidation::PENDING,
        ]);
        Sanctum::actingAs($admin);

        $this->postJson("/api/grade-validations/{$validation->id}/approve")->assertStatus(403);
        $this->assertSame(GradeValidation::PENDING, $validation->fresh()->status);
    }

    public function test_une_soumission_deja_traitee_ne_peut_plus_changer(): void
    {
        $validation = $this->pendingValidation();
        Sanctum::actingAs($this->createUserWithRole(User::ROLE_ADMIN));

        $this->postJson("/api/grade-validations/{$validation->id}/approve")->assertStatus(200);
        // APPROVED -> REJECTED et APPROVED -> APPROVED sont interdits.
        $this->postJson("/api/grade-validations/{$validation->id}/reject", ['comments' => 'Trop tard'])->assertStatus(409);
        $this->postJson("/api/grade-validations/{$validation->id}/approve")->assertStatus(409);
    }

    // ---------- Rejeter ----------

    public function test_rejet_sans_commentaire_refuse(): void
    {
        $validation = $this->pendingValidation();
        Sanctum::actingAs($this->createUserWithRole(User::ROLE_ADMIN));

        $this->postJson("/api/grade-validations/{$validation->id}/reject", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('comments');
    }

    public function test_rejet_avec_commentaire(): void
    {
        $validation = $this->pendingValidation();
        Sanctum::actingAs($this->createUserWithRole(User::ROLE_ADMIN));

        $this->postJson("/api/grade-validations/{$validation->id}/reject", ['comments' => 'Erreur de calcul'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', GradeValidation::REJECTED)
            ->assertJsonPath('data.comments', 'Erreur de calcul');
    }

    // ---------- Lire ----------

    public function test_liste_filtree_par_evaluation_et_affichage(): void
    {
        $validation = $this->pendingValidation();
        $this->pendingValidation();
        Sanctum::actingAs($this->createUserWithRole(User::ROLE_TEACHER));

        $this->getJson("/api/grade-validations?assessment_id={$validation->assessment_id}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
        $this->getJson("/api/grade-validations/{$validation->id}")->assertStatus(200);
        $this->getJson('/api/grade-validations/999999')->assertStatus(404);
    }

    // ---------- Scénario complet du sujet ----------

    /**
     * Créer une évaluation, saisir les notes, corriger, soumettre, rejeter, corriger,
     * soumettre, approuver, puis vérifier que plus rien ne peut changer.
     */
    public function test_scenario_complet_de_validation(): void
    {
        $context = $this->createAssessmentContext();
        $teacher = $this->createUserWithRole(User::ROLE_TEACHER);
        $admin = $this->createUserWithRole(User::ROLE_ADMIN);

        // 1. L'enseignant crée l'évaluation.
        Sanctum::actingAs($teacher);
        $assessmentId = $this->postJson('/api/assessments', [
            'title' => 'Devoir 1', 'assessment_type_id' => $context['assessment_type_id'],
            'class_subject_id' => $context['class_subject_id'], 'academic_period_id' => $context['academic_period_id'],
            'grading_scale_id' => $context['grading_scale_id'], 'max_score' => 20, 'weight' => 1,
            'assessment_date' => '2025-10-15',
        ])->assertStatus(201)->json('data.id');
        $assessment = \App\Models\Assessment::findOrFail($assessmentId);

        // 2. Il saisit les notes de la classe en lot.
        $ama = $this->enrollStudent($assessment);
        $koffi = $this->enrollStudent($assessment);
        $grades = $this->postJson("/api/assessments/{$assessmentId}/grades/bulk", ['grades' => [
            ['enrollment_id' => $ama, 'status' => Grade::STATUS_GRADED, 'score' => 15],
            ['enrollment_id' => $koffi, 'status' => Grade::STATUS_ABSENT],
        ]])->assertStatus(201)->json('data');
        $amaGradeId = collect($grades)->firstWhere('enrollment_id', $ama)['id'];

        // 3. Il corrige une note avant de soumettre.
        $this->putJson("/api/grades/{$amaGradeId}", ['status' => 'GRADED', 'score' => 16, 'reason' => 'Oubli d\'un point'])->assertStatus(200);

        // 4. Il soumet : les notes sont gelées.
        $first = $this->postJson("/api/assessments/{$assessmentId}/validations")->assertStatus(201)->json('data.id');
        $this->putJson("/api/grades/{$amaGradeId}", ['status' => 'GRADED', 'score' => 17, 'reason' => 'Essai'])
            ->assertStatus(409)
            ->assertJsonPath('message', GradeService::LOCKED_PENDING_MESSAGE);
        $this->getJson("/api/assessments/{$assessmentId}")->assertJsonPath('data.is_locked', true);

        // 5. L'administrateur rejette avec un commentaire.
        Sanctum::actingAs($admin);
        $this->postJson("/api/grade-validations/{$first}/reject", ['comments' => 'Erreur de calcul sur Ama'])->assertStatus(200);

        // 6. L'enseignant corrige (les notes sont de nouveau modifiables), puis soumet à nouveau.
        Sanctum::actingAs($teacher);
        $this->putJson("/api/grades/{$amaGradeId}", ['status' => 'GRADED', 'score' => 14, 'reason' => 'Erreur de calcul'])->assertStatus(200);
        $second = $this->postJson("/api/assessments/{$assessmentId}/validations")->assertStatus(201)->json('data.id');

        // 7. L'administrateur approuve.
        Sanctum::actingAs($admin);
        $this->postJson("/api/grade-validations/{$second}/approve", ['comments' => 'OK'])->assertStatus(200);

        // 8. Plus rien ne peut changer : note, suppression, évaluation, nouvelle soumission.
        Sanctum::actingAs($teacher);
        $this->putJson("/api/grades/{$amaGradeId}", ['status' => 'GRADED', 'score' => 20, 'reason' => 'Tentative'])
            ->assertStatus(409)
            ->assertJsonPath('message', GradeService::LOCKED_APPROVED_MESSAGE);
        $this->deleteJson("/api/grades/{$amaGradeId}")->assertStatus(409);
        $this->putJson("/api/assessments/{$assessmentId}", ['title' => 'Devoir 1 (modifié)'])->assertStatus(409);
        $this->postJson("/api/assessments/{$assessmentId}/validations")->assertStatus(409);

        // 9. L'historique garde les deux corrections (15 -> 16, puis 16 -> 14), la plus récente d'abord.
        $this->getJson("/api/grades/{$amaGradeId}/histories")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.old_score', 16)
            ->assertJsonPath('data.0.new_score', 14)
            ->assertJsonPath('data.1.old_score', 15);

        // 10. Les soumissions de l'évaluation : une REJECTED puis une APPROVED.
        $this->getJson("/api/grade-validations?assessment_id={$assessmentId}")
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', GradeValidation::APPROVED)
            ->assertJsonPath('data.1.status', GradeValidation::REJECTED)
            ->assertJsonPath('data.1.comments', 'Erreur de calcul sur Ama');
    }
}
