<?php

namespace Tests\Feature;

use App\Models\Grade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\CreatesGradeFixtures;
use Tests\TestCase;

class GradeHistoryTest extends TestCase
{
    use RefreshDatabase;
    use CreatesGradeFixtures;

    public function test_historique_non_accessible_sans_connexion(): void
    {
        $grade = $this->createGrade();

        $this->getJson("/api/grades/{$grade->id}/histories")->assertStatus(401);
    }

    public function test_une_ligne_d_historique_par_modification(): void
    {
        $user = $this->createUserWithRole();
        Sanctum::actingAs($user);
        $grade = $this->createGrade();

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => Grade::STATUS_GRADED, 'score' => 14, 'reason' => 'Erreur de report',
        ])->assertStatus(200);

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => Grade::STATUS_ABSENT, 'reason' => 'Élève absent en réalité',
        ])->assertStatus(200);

        $this->assertDatabaseCount('grade_histories', 2);

        // La première modification garde bien l'ancienne valeur (10) et l'auteur.
        $this->assertDatabaseHas('grade_histories', [
            'grade_id' => $grade->id,
            'old_status' => Grade::STATUS_GRADED,
            'old_score' => 10,
            'new_status' => Grade::STATUS_GRADED,
            'new_score' => 14,
            'changed_by' => $user->id,
            'reason' => 'Erreur de report',
        ]);
    }

    public function test_pas_d_historique_si_rien_ne_change(): void
    {
        Sanctum::actingAs($this->createUserWithRole());
        $grade = $this->createGrade();

        $this->putJson("/api/grades/{$grade->id}", [
            'status' => Grade::STATUS_GRADED, 'score' => 10, 'comments' => 'Bon travail', 'reason' => 'Ajout commentaire',
        ])->assertStatus(200);

        $this->assertDatabaseCount('grade_histories', 0);
    }

    public function test_historique_du_plus_recent_au_plus_ancien(): void
    {
        Sanctum::actingAs($this->createUserWithRole());
        $grade = $this->createGrade();

        $this->putJson("/api/grades/{$grade->id}", ['status' => Grade::STATUS_GRADED, 'score' => 12, 'reason' => 'Première correction']);
        $this->putJson("/api/grades/{$grade->id}", ['status' => Grade::STATUS_GRADED, 'score' => 13, 'reason' => 'Deuxième correction']);

        $this->getJson("/api/grades/{$grade->id}/histories")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.reason', 'Deuxième correction')
            ->assertJsonPath('data.0.old_score', 12)
            ->assertJsonPath('data.0.new_score', 13)
            ->assertJsonPath('data.1.reason', 'Première correction');
    }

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
