<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingScale extends Model
{
    /**
     * Attributes that can be mass assigned.
     *
     * name: Unique name of the grading scale.
     * minimum_score: Minimum score allowed by this grading scale.
     * maximum_score: Maximum score allowed by this grading scale.
     */
    protected $fillable = [
        'name',
        'minimum_score',
        'maximum_score',
    ];

    /**
     * Cast attributes to their appropriate data types.
     *
     * Both score values are stored as decimals with two decimal places.
     */
    protected function casts(): array
    {
        return [
            'minimum_score' => 'decimal:2',
            'maximum_score' => 'decimal:2',
        ];
    }

    /**
     * Get all assessments using this grading scale.
     *
     * One grading scale can be associated with multiple assessments.
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'grading_scale_id');
    }
}
