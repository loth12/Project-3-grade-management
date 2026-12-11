<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeHistory extends Model
{
    /**
     * Grade history records are append-only.
     *
     * The migration defines only created_at, so Laravel must not
     * expect or attempt to manage a nonexistent updated_at column.
     */
    public const UPDATED_AT = null;

    /**
     * Attributes that can be mass assigned.
     *
     * These fields describe the grade, the user responsible for
     * the modification, the previous and new values, and the reason.
     */
    protected $fillable = [
        'grade_id',
        'changed_by',
        'old_score',
        'new_score',
        'old_status',
        'new_status',
        'reason',
    ];

    /**
     * Attribute casting.
     *
     * Keep historical scores formatted with two decimal places,
     * matching the database decimal(5, 2) columns.
     */
    protected function casts(): array
    {
        return [
            'old_score' => 'decimal:2',
            'new_score' => 'decimal:2',
        ];
    }

    /**
     * Get the grade associated with this history record.
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    /**
     * Get the user who performed the grade modification.
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
