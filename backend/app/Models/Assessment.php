<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    /**
     * Attributes that can be mass assigned.
     *
     * title: Title or name of the assessment.
     * class_subject_id: Associated class-subject combination.
     * class_id: Class for which the assessment is created.
     * academic_year_id: Academic year associated with the assessment.
     * academic_period_id: Academic period during which it takes place.
     * grading_scale_id: Grading scale used for evaluation.
     * assessment_type_id: Category of the assessment.
     * description: Optional additional information.
     * assessment_date: Scheduled date of the assessment.
     * max_score: Maximum score a student can obtain.
     * weight: Relative weighting factor of the assessment.
     */
    protected $fillable = [
        'title',
        'class_subject_id',
        'class_id',
        'academic_year_id',
        'academic_period_id',
        'grading_scale_id',
        'assessment_type_id',
        'description',
        'assessment_date',
        'max_score',
        'weight',
    ];

    /**
     * Cast attributes to their appropriate data types.
     *
     * assessment_date: Date only, without a time component.
     * max_score: Decimal value with two decimal places.
     * weight: Decimal value with two decimal places.
     */
    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
            'max_score' => 'decimal:2',
            'weight' => 'decimal:2',
        ];
    }

    /**
     * Get the class associated with this assessment.
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * Get the class-subject combination associated with this assessment.
     */
    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class, 'class_subject_id');
    }

    /**
     * Get the academic year associated with this assessment.
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /**
     * Get the academic period associated with this assessment.
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /**
     * Get the grading scale used for this assessment.
     */
    public function gradingScale(): BelongsTo
    {
        return $this->belongsTo(GradingScale::class, 'grading_scale_id');
    }

    /**
     * Get the assessment type.
     */
    public function assessmentType(): BelongsTo
    {
        return $this->belongsTo(AssessmentType::class, 'assessment_type_id');
    }

    /**
     * Get all grades recorded for this assessment.
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'assessment_id');
    }

    /**
     * Get all grade validations associated with this assessment.
     */
    public function gradeValidations(): HasMany
    {
        return $this->hasMany(GradeValidation::class, 'assessment_id');
    }
}
