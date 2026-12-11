<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Règle de validation : on ne peut noter qu'un élève dont l'inscription est ACTIVE.
 * Un élève transféré (TRANSFERRED), sorti (WITHDRAWN) ou ayant terminé (COMPLETED) ne reçoit plus de nouvelle note.
 * Utilisée à la création d'une note, seule ou en lot (pas à la modification d'une note existante).
 */
class ActiveEnrollment implements ValidationRule
{
    /**
     * Statut d'une inscription en cours (valeur imposée par la base, table enrollments).
     */
    public const ACTIVE = 'ACTIVE';

    /**
     * Refuse l'inscription si elle existe mais n'est plus ACTIVE.
     * Si elle n'existe pas, on ne dit rien : la règle "exists" s'en charge déjà.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $status = DB::table('enrollments')->where('id', $value)->value('status');

        if ($status !== null && $status !== self::ACTIVE) {
            $fail("L'inscription de cet élève n'est plus active ($status) : impossible de le noter.");
        }
    }
}
