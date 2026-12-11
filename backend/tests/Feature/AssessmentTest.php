<?php

namespace Tests\Feature;

use App\Models\GradeValidation;
use App\Models\User;
use App\Services\AssessmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\CreatesGradeFixtures;
use Tests\TestCase;

class AssessmentTest extends TestCase
{
    use RefreshDatabase;
    use CreatesGradeFixtures;

    private function actingAsRole(string $role = User::ROLE_TEACHER): User
    {
        $user = $this->createUserWithRole($role);
        Sanctum::actingAs($user);

        return $user;
    }

    /**
     * Corps d'une requête de création valide, à partir d'un contexte (classe, matière, période...).
     */
    private function payload(array $context, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Devoir 1',
            'assessment_type_id' => $context['assessment_type_id'],
            'class_subject_id' => $context['class_subject_id'],
            'academic_period_id' => $context['academic_period_id'],
            'grading_scale_id' => $context['grading_scale_id'],
            'max_score' => 20,
            'weight' => 2,
            'assessment_date' => '2025-10-15',
        ], $overrides);
    }

    public function test_un_utilisateur_non_connecte_recoit_401(): void
    {
        $this->getJson('/api/assessments')->assertStatus(401);
    }

    public function test_creation_deduit_la_classe_et_l_annee(): void
    {
        $context = $this->createAssessmentContext();
        $this->actingAsRole();

        $this->postJson('/api/assessments', $this->payload($context))
            ->assertStatus(201)
            ->assertJsonPath('data.class_id', $context['class_id'])
            ->assertJsonPath('data.academic_year_id', $context['academic_year_id'])
            ->assertJsonPath('data.is_locked', false)
            ->assertJsonPath('data.assessment_date', '2025-10-15');
    }

    public function test_un_eleve_ne_peut_pas_creer_d_evaluation(): void
    {
        $context = $this->createAssessmentContext();
        $this->actingAsRole(User::ROLE_STUDENT);

        $this->postJson('/api/assessments', $this->payload($context))->assertStatus(403);
    }

    public function test_max_score_au_dessus_du_bareme_refuse(): void
    {
        $context = $this->createAssessmentContext();
        $this->actingAsRole();

        $this->postJson('/api/assessments', $this->payload($context, ['max_score' => 25]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('max_score');
    }

    public function test_periode_d_une_autre_annee_refusee(): void
    {
        $context = $this->createAssessmentContext();
        $otherYear = $this->createAssessmentContext();
        $this->actingAsRole();

        $this->postJson('/api/assessments', $this->payload($context, ['academic_period_id' => $otherYear['academic_period_id']]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('academic_period_id');
    }

    public function test_liste_filtree_par_classe(): void
    {
        $assessment = $this->createAssessment();
        $this->createAssessment();
        $this->actingAsRole();

        $this->getJson("/api/assessments?class_id={$assessment->class_id}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $assessment->id);
    }

    public function test_modification_simple(): void
    {
        $assessment = $this->createAssessment();
        $this->actingAsRole();

        $this->putJson("/api/assessments/{$assessment->id}", ['title' => 'Devoir surveillé', 'weight' => 3])
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'Devoir surveillé')
            ->assertJsonPath('data.weight', 3);
    }

    public function test_baisser_max_score_sous_une_note_existante_refuse(): void
    {
        $assessment = $this->createAssessment();
        $this->gradeStudent($assessment, 16);
        $this->actingAsRole();

        $this->putJson("/api/assessments/{$assessment->id}", ['max_score' => 15])->assertStatus(409);
    }

    public function test_changer_de_classe_avec_des_notes_refuse(): void
    {
        $assessment = $this->createAssessment();
        $this->gradeStudent($assessment);

        // Une matière d'une autre classe de la même année.
        $t = ['created_at' => now(), 'updated_at' => now()];
        $otherClassId = DB::table('classes')->insertGetId([
            'education_level_id' => DB::table('classes')->where('id', $assessment->class_id)->value('education_level_id'),
            'education_program_id' => DB::table('classes')->where('id', $assessment->class_id)->value('education_program_id'),
            'academic_year_id' => $assessment->academic_year_id,
            'section' => 'B',
        ] + $t);
        $otherClassSubjectId = DB::table('class_subjects')->insertGetId([
            'class_id' => $otherClassId,
            'subject_id' => DB::table('class_subjects')->where('id', $assessment->class_subject_id)->value('subject_id'),
            'coefficient' => 2,
        ] + $t);
        $this->actingAsRole();

        $this->putJson("/api/assessments/{$assessment->id}", ['class_subject_id' => $otherClassSubjectId])->assertStatus(409);
    }

    public function test_evaluation_verrouillee_non_modifiable_ni_supprimable(): void
    {
        $assessment = $this->createAssessment();
        $this->lockAssessment($assessment, GradeValidation::APPROVED);
        $this->actingAsRole();

        $this->putJson("/api/assessments/{$assessment->id}", ['title' => 'Nouveau titre'])
            ->assertStatus(409)
            ->assertJsonPath('message', AssessmentService::LOCKED_MESSAGE);
        $this->deleteJson("/api/assessments/{$assessment->id}")->assertStatus(409);
    }

    public function test_suppression_refusee_si_des_notes_existent(): void
    {
        $assessment = $this->createAssessment();
        $this->gradeStudent($assessment);
        $this->actingAsRole();

        $this->deleteJson("/api/assessments/{$assessment->id}")->assertStatus(409);
    }

    public function test_suppression_d_une_evaluation_vide(): void
    {
        $assessment = $this->createAssessment();
        $this->actingAsRole();

        $this->deleteJson("/api/assessments/{$assessment->id}")->assertStatus(200);
        $this->assertDatabaseMissing('assessments', ['id' => $assessment->id]);
    }

    public function test_evaluation_introuvable_renvoie_404(): void
    {
        $this->actingAsRole();

        $this->getJson('/api/assessments/999999')->assertStatus(404);
    }
}
