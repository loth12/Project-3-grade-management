<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliberationResult extends Model
{
    // Deliberation result statuses.
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_ACCEPTED = 'ACCEPTED';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_REJECTED = 'REJECTED';

    /**
     * Attributes that can be assigned through mass assignment.
     */
    protected $fillable = [
        'deliberation_id',
        'enrollment_id',
        'class_subject_id',
        'average',
        'decision',
        'comments',
        'submitted_by',
        'status',
        'validated_by',
        'validated_at',
    ];

    /**
     * Define attribute conversions.
     */
    protected function casts(): array
    {
        return [
            'average' => 'decimal:2',
            'validated_at' => 'datetime',
        ];
    }

    /**
     * The result belongs to one deliberation.
     */
    public function deliberation(): BelongsTo
    {
        return $this->belongsTo(Deliberation::class);
    }

    /**
     * The result belongs to one student enrollment.
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * The teacher proposal belongs to one class subject.
     */
    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    /**
     * The result was submitted by one user (teacher).
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * The result was reviewed by one user (administrator).
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
