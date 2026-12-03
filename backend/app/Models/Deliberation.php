<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Deliberation extends Model
{
    /**
     * Attributes that can be assigned through mass assignment.
     */
    protected $fillable = [
        'academic_period_id',
        'class_id',
        'conducted_by',
        'deliberation_date',
        'status',
        'comments',
    ];

    /**
     * Define how specific attributes should be converted
     * when retrieved from or stored in the database.
     */
    protected function casts(): array
    {
        return [
            'deliberation_date' => 'date',
        ];
    }

    /**
     * A deliberation belongs to one academic period.
     *
     * The foreign key academic_period_id is stored
     * in the deliberations table.
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /**
     * A deliberation belongs to one school class.
     *
     * The foreign key class_id is stored in the deliberations table.
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * A deliberation is conducted by one user.
     *
     * The foreign key conducted_by is stored in the deliberations table.
     */
    public function conductor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'conducted_by');
    }

    /**
     * A deliberation can have many deliberation results.
     *
     * The foreign key deliberation_id is stored
     * in the deliberation_results table.
     */
    public function deliberationResults(): HasMany
    {
        return $this->hasMany(DeliberationResult::class, 'deliberation_id');
    }
}
