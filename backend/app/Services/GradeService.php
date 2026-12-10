<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\Grade;
use App\Models\GradeValidation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Logique métier des notes.
 * Le contrôleur reste court : il valide la requête, appelle ce service, puis renvoie la réponse.
 */
class GradeService
{
    /**
     * Message 409 convenu avec le binôme quand les notes sont approuvées.
     */
    public const LOCKED_APPROVED_MESSAGE = 'Note deja validee, verrouillee, modification impossible.';

    /**
     * Message 409 quand les notes sont soumises et attendent la décision du validateur.
     */
    public const LOCKED_PENDING_MESSAGE = 'Note en attente de validation, verrouillee, modification impossible.';

    /**
     * Saisir la note d'un élève pour une évaluation.
     * class_id est recopié depuis l'évaluation : le frontend ne l'envoie jamais.
     */
    public function create(Assessment $assessment, array $data): Grade
    {
        $this->ensureNotLocked($assessment);

        return Grade::create($this->buildAttributes($assessment, $data));
    }

    /**
     * Saisir en une seule fois les notes de plusieurs élèves.
     * Tout se fait dans une transaction : si une seule ligne échoue, rien n'est enregistré.
     */
    public function createMany(Assessment $assessment, array $rows): Collection
    {
        $this->ensureNotLocked($assessment);

        return DB::transaction(function () use ($assessment, $rows) {
            return collect($rows)->map(
                fn (array $row) => Grade::create($this->buildAttributes($assessment, $row))
            );
        });
    }

    /**
     * Modifier une note avec un motif obligatoire.
     * On écrit d'abord l'historique (ancienne valeur), puis on met à jour la note.
     */
    public function update(Grade $grade, array $data, User $user): Grade
    {
        $this->ensureNotLocked($grade->assessment);

        return DB::transaction(function () use ($grade, $data, $user) {
            $newStatus = $data['status'];
            $newScore = $newStatus === Grade::STATUS_GRADED ? $data['score'] : null;

            // On compare les valeurs numériques (ex : "12.50" et 12.5 sont la même note).
            $scoreChanged = $grade->score === null || $newScore === null
                ? $grade->score !== $newScore
                : (float) $grade->score !== (float) $newScore;

            // Une ligne d'historique seulement si le statut ou la note change vraiment.
            if ($grade->status !== $newStatus || $scoreChanged) {
                $grade->histories()->create([
                    'changed_by' => $user->id,
                    'old_status' => $grade->status,
                    'old_score' => $grade->score,
                    'new_status' => $newStatus,
                    'new_score' => $newScore,
                    'reason' => $data['reason'],
                ]);
            }

            $grade->update([
                'status' => $newStatus,
                'score' => $newScore,
                'comments' => array_key_exists('comments', $data) ? $data['comments'] : $grade->comments,
            ]);

            return $grade->fresh();
        });
    }

    /**
     * Supprimer une note.
     * Refusé si elle est verrouillée, ou si elle a déjà été modifiée (on ne perd pas la trace).
     */
    public function delete(Grade $grade): void
    {
        $this->ensureNotLocked($grade->assessment);

        if ($grade->histories()->exists()) {
            abort(409, 'Impossible de supprimer une note qui possède un historique de modifications.');
        }

        $grade->delete();
    }

    /**
     * Bloque toute écriture si les notes de l'évaluation sont soumises (PENDING) ou approuvées (APPROVED).
     * Le message dit lequel des deux cas bloque, pour que l'enseignant sache quoi faire.
     */
    private function ensureNotLocked(Assessment $assessment): void
    {
        if (! $assessment->isLocked()) {
            return;
        }

        $lastStatus = $assessment->validations()->latest()->latest('id')->value('status');

        abort(409, $lastStatus === GradeValidation::APPROVED
            ? self::LOCKED_APPROVED_MESSAGE
            : self::LOCKED_PENDING_MESSAGE);
    }

    /**
     * Prépare les colonnes d'une note à partir des données validées.
     * Si le statut n'est pas GRADED, la note chiffrée est forcément vide.
     */
    private function buildAttributes(Assessment $assessment, array $data): array
    {
        return [
            'assessment_id' => $assessment->id,
            'class_id' => $assessment->class_id,
            'enrollment_id' => $data['enrollment_id'],
            'status' => $data['status'],
            'score' => $data['status'] === Grade::STATUS_GRADED ? $data['score'] : null,
            'comments' => $data['comments'] ?? null,
        ];
    }
}
