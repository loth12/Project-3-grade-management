<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportCard extends Model
{
    /**
     * Attributes that can be mass assigned.
     *
     * These fields contain the enrollment, academic period,
     * publication information, and calculated report card results.
     */
    protected $fillable = [
        'enrollment_id',
        'academic_period_id',
        'published_by',
        'status',
        'published_at',
        'overall_average',
        'class_rank',
    ];

    /**
     * Cast attributes to their appropriate data types.
     */
    protected function casts(): array
    {
        return [
            // Publication timestamp
            'published_at' => 'datetime',

            // Preserve two decimal places for the overall average
            'overall_average' => 'decimal:2',

            // Class ranking as an integer
            'class_rank' => 'integer',
        ];
    }

    /**
     * Get the enrollment associated with this report card.
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * Get the academic period covered by this report card.
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class);
    }

    /**
     * Get the user who published this report card.
     *
     * The foreign key is explicitly specified because
     * the column is named 'published_by', not 'user_id'.
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * Get all subject results and other items belonging
     * to this report card.
     */
    public function reportCardItems(): HasMany
    {
        return $this->hasMany(ReportCardItem::class);
    }
}
