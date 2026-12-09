<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeHistory extends Model
{
    /**
     * L'historique ne fait qu'ajouter des lignes : pas de colonne updated_at.
     */
    public const UPDATED_AT = null;

    protected $fillable = [
        'grade_id',
        'changed_by',
        'old_score',
        'new_score',
        'old_status',
        'new_status',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'old_score' => 'decimal:2',
            'new_score' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    /**
     * La note qui a été modifiée.
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    /**
     * L'utilisateur qui a fait la modification.
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
