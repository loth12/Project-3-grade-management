<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une soumission des notes d'une évaluation, puis la décision du validateur.
 * Cycle : PENDING (soumise) -> APPROVED (verrouillée pour toujours) ou REJECTED (à corriger, puis nouvelle soumission).
 */
class GradeValidation extends Model
{
    public const PENDING = 'PENDING';
    public const APPROVED = 'APPROVED';
    public const REJECTED = 'REJECTED';

    public const STATUSES = [
        self::PENDING,
        self::APPROVED,
        self::REJECTED,
    ];

    /**
     * Rôles autorisés à approuver ou rejeter une soumission (comme pour les délibérations du chef).
     */
    public const VALIDATOR_ROLES = [
        User::ROLE_ADMIN,
    ];

    protected $fillable = [
        'assessment_id',
        'submitted_by',
        'validated_by',
        'status',
        'comments',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'validated_at' => 'datetime',
        ];
    }

    /**
     * L'utilisateur a-t-il le droit d'approuver ou de rejeter ?
     */
    public static function canBeValidatedBy(?User $user): bool
    {
        return $user !== null && in_array($user->role, self::VALIDATOR_ROLES, true);
    }

    /**
     * L'évaluation dont les notes sont soumises.
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    /**
     * L'utilisateur qui a soumis les notes.
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * L'utilisateur qui a approuvé ou rejeté.
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    /**
     * La soumission attend-elle encore la décision du validateur ?
     */
    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    /**
     * La soumission a-t-elle été approuvée ?
     */
    public function isApproved(): bool
    {
        return $this->status === self::APPROVED;
    }

    /**
     * La soumission a-t-elle été rejetée ?
     */
    public function isRejected(): bool
    {
        return $this->status === self::REJECTED;
    }
}
