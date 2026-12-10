<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grade extends Model
{
    /**
     * Statuts possibles d'une note.
     * On les écrit une seule fois ici pour ne jamais taper 'GRADED' à la main ailleurs.
     */
    public const STATUS_GRADED = 'GRADED';     // note chiffrée
    public const STATUS_ABSENT = 'ABSENT';     // élève absent
    public const STATUS_EXCUSED = 'EXCUSED';   // absence justifiée
    public const STATUS_EXEMPTED = 'EXEMPTED'; // élève dispensé

    public const STATUSES = [
        self::STATUS_GRADED,
        self::STATUS_ABSENT,
        self::STATUS_EXCUSED,
        self::STATUS_EXEMPTED,
    ];

    /**
     * Rôles autorisés à lire et écrire les notes.
     * Un élève ou un parent ne doit pas pouvoir saisir ni modifier une note.
     */
    public const MANAGER_ROLES = [
        User::ROLE_ADMIN,
        User::ROLE_TEACHER,
    ];

    /**
     * L'utilisateur a-t-il le droit de gérer les notes ?
     * Utilisé par le contrôleur et par les Form Requests : la règle n'est écrite qu'ici.
     */
    public static function canBeManagedBy(?User $user): bool
    {
        return $user !== null && in_array($user->role, self::MANAGER_ROLES, true);
    }

    /**
     * Champs remplissables en masse.
     * class_id n'est jamais envoyé par le frontend : le service le recopie depuis l'évaluation.
     */
    protected $fillable = [
        'enrollment_id',
        'assessment_id',
        'class_id',
        'score',
        'status',
        'comments',
    ];

    /**
     * Conversion automatique des colonnes.
     */
    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
        ];
    }

    /**
     * La note appartient à une inscription (l'élève dans sa classe).
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    /**
     * La note est donnée pour une évaluation.
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    /**
     * Classe commune à l'inscription et à l'évaluation.
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * Toutes les modifications de cette note, de la plus récente à la plus ancienne.
     */
    public function histories(): HasMany
    {
        return $this->hasMany(GradeHistory::class, 'grade_id')->latest('created_at')->latest('id');
    }
}
