<?php

namespace App\Services;

use App\Models\Assessment;
use Illuminate\Support\Facades\DB;

/**
 * Logique métier des évaluations (recommandée par la note du chef, serviceProjet.txt).
 */
class AssessmentService
{
    /**
     * Message 409 quand les notes de l'évaluation sont soumises ou approuvées.
     */
    public const LOCKED_MESSAGE = 'Evaluation verrouillee (notes soumises ou validees), modification impossible.';

    /**
     * Créer une évaluation.
     * class_id et academic_year_id sont déduits de la matière de la classe : le frontend ne les envoie pas,
     * donc il ne peut pas envoyer une classe incohérente.
     */
    public function create(array $data): Assessment
    {
        return Assessment::create($data + $this->classAndYear($data['class_subject_id']));
    }

    /**
     * Modifier une évaluation.
     * Refusé (409) si elle est verrouillée, si on change de classe alors qu'il y a des notes,
     * ou si la nouvelle note maximale est plus petite qu'une note déjà saisie.
     */
    public function update(Assessment $assessment, array $data): Assessment
    {
        $this->ensureNotLocked($assessment);

        if (array_key_exists('class_subject_id', $data)) {
            $location = $this->classAndYear($data['class_subject_id']);

            // Les notes gardent la classe de l'évaluation : changer de classe les rendrait incohérentes.
            if ($location['class_id'] !== (int) $assessment->class_id && $assessment->grades()->exists()) {
                abort(409, "Cette evaluation a deja des notes : impossible de changer de classe.");
            }

            $data += $location;
        }

        if (array_key_exists('max_score', $data)) {
            $highestScore = $assessment->grades()->max('score');

            if ($highestScore !== null && (float) $data['max_score'] < (float) $highestScore) {
                abort(409, "Impossible de baisser le max_score en dessous d'une note deja enregistree ($highestScore).");
            }
        }

        $assessment->update($data);

        return $assessment->fresh(['assessmentType']);
    }

    /**
     * Supprimer une évaluation.
     * Refusé (409) si elle est verrouillée, si elle a des notes ou un historique de soumissions.
     */
    public function delete(Assessment $assessment): void
    {
        $this->ensureNotLocked($assessment);

        if ($assessment->grades()->exists()) {
            abort(409, 'Cette evaluation a deja des notes, suppression impossible.');
        }

        if ($assessment->validations()->exists()) {
            abort(409, 'Cette evaluation a un historique de validation, suppression impossible.');
        }

        $assessment->delete();
    }

    /**
     * Bloque toute modification d'une évaluation dont les notes sont soumises ou approuvées.
     */
    private function ensureNotLocked(Assessment $assessment): void
    {
        if ($assessment->isLocked()) {
            abort(409, self::LOCKED_MESSAGE);
        }
    }

    /**
     * Classe et année scolaire d'une matière de classe.
     */
    private function classAndYear(mixed $classSubjectId): array
    {
        $location = Assessment::locateClassSubject($classSubjectId);

        return [
            'class_id' => (int) $location->class_id,
            'academic_year_id' => (int) $location->academic_year_id,
        ];
    }
}
