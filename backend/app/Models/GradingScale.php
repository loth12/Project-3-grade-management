<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingScale extends Model
{
    protected $fillable = [
        'name',
        'minimum_score',
        'maximum_score',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'minimum_score' => 'decimal:2',
            'maximum_score' => 'decimal:2',
        ];
    }

    /**
     * Assessments evaluated with this grading scale.
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'grading_scale_id');
    }
}
