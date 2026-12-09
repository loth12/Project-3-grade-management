<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliberationResult extends Model
{
    /**
     * Attributes that can be assigned through mass assignment.
     */
    protected $fillable = [
        'deliberation_id',
        'enrollment_id',
        'average',
        'decision',
        'comments',
    ];

    /**
     * Define how specific attributes should be converted
     * when retrieved from or stored in the database.
     */
    protected function casts(): array
    {
        return [
            'average' => 'decimal:2',
        ];
    }

    /**
     * A deliberation result belongs to one deliberation.
     *
     * The foreign key deliberation_id is stored
     * in the deliberation_results table.
     */
    public function deliberation(): BelongsTo
    {
        return $this->belongsTo(Deliberation::class, 'deliberation_id');
    }

    /**
     * A deliberation result belongs to one student enrollment.
     *
     * The foreign key enrollment_id is stored
     * in the deliberation_results table.
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }
}
