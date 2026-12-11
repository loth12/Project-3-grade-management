<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\GradeValidation;
use App\Models\User;
use App\Rules\ActiveEnrollment;
use Illuminate\Support\Facades\DB;

/**
 * Le circuit de validation des notes d'une évaluation (recommandé par la note du chef).
 *
 *   soumettre  : aucune / REJECTED  -> PENDING   (les notes sont gelées)
 *   approuver  : PENDING            -> APPROVED  (verrouillées pour toujours)
 *   rejeter    : PENDING            -> REJECTED  (de nouveau modifiables, commentaire obligatoire)
 */
class GradeValidationService
{
    /**
     * Soumettre les notes d'une évaluation au validateur.
     */
    public function submit(Assessment $assessment, User $submitter): GradeValidation
    {
        return DB::transaction(function () use ($assessment, $submitter) {
            // On verrouille la ligne de l'évaluation le temps de la transaction :
            // deux soumissions simultanées passent l'une après l'autre, jamais en même temps.
            $assessment = Assessment::whereKey($assessment->id)->lockForUpdate()->firstOrFail();

            if ($assessment->isApproved()) {
                abort(409, 'Notes deja validees : impossible de les soumettre a nouveau.');
            }

            if ($assessment->validations()->where('status', GradeValidation::PENDING)->exists()) {
                abort(409, 'Une soumission est deja en attente de validation pour cette evaluation.');
            }

            $this->ensureAllActiveStudentsAreGraded($assessment);

            return GradeValidation::create([
                'assessment_id' => $assessment->id,
                'submitted_by' => $submitter->id,
                'status' => GradeValidation::PENDING,
            ]);
        });
    }

    /**
     * Approuver une soumission : les notes sont verrouillées pour toujours.
     */
    public function approve(GradeValidation $validation, User $validator, ?string $comments): GradeValidation
    {
        return $this->decide($validation, $validator, GradeValidation::APPROVED, $comments);
    }

    /**
     * Rejeter une soumission : les notes redeviennent modifiables. Le commentaire explique quoi corriger.
     */
    public function reject(GradeValidation $validation, User $validator, string $comments): GradeValidation
    {
        return $this->decide($validation, $validator, GradeValidation::REJECTED, $comments);
    }

    /**
     * Enregistre la décision du validateur sur une soumission en attente.
     */
    private function decide(GradeValidation $validation, User $validator, string $status, ?string $comments): GradeValidation
    {
        return DB::transaction(function () use ($validation, $validator, $status, $comments) {
            // Relire la soumission en la verrouillant : deux validateurs ne peuvent pas décider en même temps.
            $validation = GradeValidation::whereKey($validation->id)->lockForUpdate()->firstOrFail();

            if (! $validation->isPending()) {
                abort(409, "Cette soumission a deja ete traitee ({$validation->status}).");
            }

            // La base l'interdit aussi (contrainte grade_validations_different_users_check).
            if ((int) $validation->submitted_by === (int) $validator->id) {
                abort(403, 'Vous ne pouvez pas valider votre propre soumission.');
            }

            $validation->update([
                'status' => $status,
                'validated_by' => $validator->id,
                'validated_at' => now(),
                'comments' => $comments,
            ]);

            return $validation->fresh(['submitter', 'validator']);
        });
    }

    /**
     * On ne soumet que des notes complètes : chaque élève encore inscrit (ACTIVE) dans la classe
     * doit avoir une note (ou un statut ABSENT, EXCUSED, EXEMPTED). Sinon le calcul des moyennes échouera.
     */
    private function ensureAllActiveStudentsAreGraded(Assessment $assessment): void
    {
        if (! $assessment->grades()->exists()) {
            abort(409, 'Aucune note a soumettre pour cette evaluation.');
        }

        $missing = DB::table('enrollments')
            ->where('class_id', $assessment->class_id)
            ->where('status', ActiveEnrollment::ACTIVE)
            ->whereNotExists(function ($query) use ($assessment) {
                $query->from('grades')
                    ->whereColumn('grades.enrollment_id', 'enrollments.id')
                    ->where('grades.assessment_id', $assessment->id);
            })
            ->count();

        if ($missing > 0) {
            abort(409, "Il manque la note de $missing eleve(s) inscrit(s) : saisissez toutes les notes avant de soumettre.");
        }
    }
}
