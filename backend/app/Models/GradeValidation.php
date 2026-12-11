<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeValidation extends Model
{
    /**
     * Attributes that can be mass assigned.
     *
     * These fields identify the assessment, the user who submitted
     * the grades, the reviewer, and the validation details.
     */
    protected $fillable = [
        'assessment_id',
        'submitted_by',
        'validated_by',
        'status',
        'comments',
        'validated_at',
    ];

    /**
     * Attribute casting.
     *
     * Convert validated_at into a Carbon date-time instance
     * so it can be conveniently formatted and manipulated.
     */
    protected function casts(): array
    {
        return [
            'validated_at' => 'datetime',
        ];
    }

    /**
     * Get the assessment whose grades are being validated.
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    /**
     * Get the user who submitted the grades for validation.
     */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * Get the user who approved or rejected the submission.
     *
     * Returns null while the validation is still pending.
     */
    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
