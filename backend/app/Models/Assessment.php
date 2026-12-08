<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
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

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
            'max_score' => 'decimal:2',
            'weight' => 'decimal:2',
        ];
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class, 'class_subject_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function gradingScale(): BelongsTo
    {
        return $this->belongsTo(GradingScale::class, 'grading_scale_id');
    }

    public function assessmentType(): BelongsTo
    {
        return $this->belongsTo(AssessmentType::class, 'assessment_type_id');
    }

    /**
     * Les notes des élèves pour cette évaluation.
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'assessment_id');
    }

    /**
     * Les soumissions de validation de cette évaluation.
     */
    public function gradeValidations(): HasMany
    {
        return $this->hasMany(GradeValidation::class, 'assessment_id');
    }

    /**
     * Les notes sont-elles verrouillées ?
     * Oui dès qu'une validation est en attente (PENDING) ou approuvée (APPROVED).
     * Après un rejet (REJECTED), les notes redeviennent modifiables.
     */
    public function isLocked(): bool
    {
        return $this->gradeValidations()
            ->whereIn('status', GradeValidation::LOCKING_STATUSES)
            ->exists();
    }
}
