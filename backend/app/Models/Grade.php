<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grade extends Model
{
    /**
     * Attributes that can be mass assigned.
     *
     * enrollment_id: Student enrollment associated with this grade.
     * assessment_id: Assessment for which the grade is recorded.
     * class_id: Class shared by the enrollment and assessment.
     * score: Numerical score obtained by the student (nullable).
     * status: Grade status (GRADED, ABSENT, EXCUSED or EXEMPTED).
     * comments: Optional remarks concerning the grade.
     */
    protected $fillable = [
        'enrollment_id',
        'assessment_id',
        'class_id',
        'score',
        'status',
        'comments',
    ];

    /**
     * Cast attributes to their appropriate data types.
     *
     * score: Decimal value with two decimal places.
     */
    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
        ];
    }

    /**
     * Get the student enrollment associated with this grade.
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    /**
     * Get the assessment for which this grade was recorded.
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    /**
     * Get the class associated with this grade.
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * Get the history of modifications made to this grade.
     */
    public function gradeHistories(): HasMany
    {
        return $this->hasMany(GradeHistory::class, 'grade_id');
    }
}
