<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentType extends Model
{
    /**
     * Attributes that can be mass assigned.
     *
     * name: Unique name of the assessment type.
     * description: Optional description of the assessment type.
     */
    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * Get all assessments belonging to this assessment type.
     *
     * One assessment type can be associated with multiple assessments.
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'assessment_type_id');
    }
}