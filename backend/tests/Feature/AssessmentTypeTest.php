<?php

namespace Tests\Feature;

use App\Models\AssessmentType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\CreatesGradeFixtures;
use Tests\TestCase;

class AssessmentTypeTest extends TestCase
{
    use RefreshDatabase;
    use CreatesGradeFixtures;

    private function actingAsRole(string $role): User
    {
        $user = $this->createUserWithRole($role);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_un_utilisateur_non_connecte_recoit_401(): void
    {
        $this->getJson('/api/assessment-types')->assertStatus(401);
    }

    public function test_un_enseignant_peut_lister_les_types(): void
    {
        AssessmentType::create(['name' => 'Interrogation']);
        AssessmentType::create(['name' => 'Devoir']);
        $this->actingAsRole(User::ROLE_TEACHER);

        $this->getJson('/api/assessment-types')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Devoir');
    }

    public function test_un_eleve_recoit_403(): void
    {
        $this->actingAsRole(User::ROLE_STUDENT);

        $this->getJson('/api/assessment-types')->assertStatus(403);
    }

    public function test_l_administrateur_cree_un_type(): void
    {
        $this->actingAsRole(User::ROLE_ADMIN);

        $this->postJson('/api/assessment-types', ['name' => 'Examen', 'description' => 'Fin de trimestre'])
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'Examen');
    }

    public function test_un_enseignant_ne_peut_pas_creer_de_type(): void
    {
        $this->actingAsRole(User::ROLE_TEACHER);

        $this->postJson('/api/assessment-types', ['name' => 'Examen'])->assertStatus(403);
    }

    public function test_nom_en_double_refuse(): void
    {
        AssessmentType::create(['name' => 'Devoir']);
        $this->actingAsRole(User::ROLE_ADMIN);

        $this->postJson('/api/assessment-types', ['name' => 'Devoir'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_modifier_en_gardant_le_meme_nom_est_accepte(): void
    {
        $type = AssessmentType::create(['name' => 'Devoir']);
        $this->actingAsRole(User::ROLE_ADMIN);

        $this->putJson("/api/assessment-types/{$type->id}", ['name' => 'Devoir', 'description' => 'Devoir surveillé'])
            ->assertStatus(200)
            ->assertJsonPath('data.description', 'Devoir surveillé');
    }

    public function test_suppression_d_un_type_utilise_refusee(): void
    {
        $assessment = $this->createAssessment();
        $this->actingAsRole(User::ROLE_ADMIN);

        $this->deleteJson("/api/assessment-types/{$assessment->assessment_type_id}")->assertStatus(409);
    }

    public function test_suppression_d_un_type_inutilise(): void
    {
        $type = AssessmentType::create(['name' => 'Oral']);
        $this->actingAsRole(User::ROLE_ADMIN);

        $this->deleteJson("/api/assessment-types/{$type->id}")->assertStatus(200);
        $this->assertDatabaseMissing('assessment_types', ['id' => $type->id]);
    }
}
