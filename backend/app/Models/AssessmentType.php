<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentType extends Model
{
    /**
     * Champs remplissables en masse (ex : name = "Devoir", "Interrogation", "Examen").
     */
    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * Rôles autorisés à créer, modifier ou supprimer un type.
     * C'est une liste de référence commune à toute l'école : seul l'administrateur la gère.
     */
    public const WRITER_ROLES = [
        User::ROLE_ADMIN,
    ];

    /**
     * Les évaluations de ce type.
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'assessment_type_id');
    }

    /**
     * L'utilisateur peut-il lire les types ? (les mêmes rôles que pour les évaluations)
     */
    public static function canBeReadBy(?User $user): bool
    {
        return Assessment::canBeManagedBy($user);
    }

    /**
     * L'utilisateur peut-il créer, modifier ou supprimer un type ?
     */
    public static function canBeWrittenBy(?User $user): bool
    {
        return $user !== null && in_array($user->role, self::WRITER_ROLES, true);
    }
}
