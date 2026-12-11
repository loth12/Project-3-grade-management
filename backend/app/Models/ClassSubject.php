<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassSubject extends Model
{
    /**
     * The attributes that can be mass assigned.
     *
     * These fields identify the class and subject being associated,
     * along with the coefficient assigned to that subject.
     */
    protected $fillable = [
        'class_id',
        'subject_id',
        'coefficient',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * The coefficient represents a positive whole-number
     * weighting factor for the subject.
     */
    protected function casts(): array
    {
        return [
            'coefficient' => 'integer',
        ];
    }

    /**
     * Get the school class associated with this class-subject record.
     *
     * The class_id foreign key references the classes table.
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * Get the subject associated with this class-subject record.
     *
     * The subject_id foreign key references the subjects table.
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    /**
     * Get all teacher assignments associated with this class-subject.
     *
     * A class-subject combination can have multiple teacher assignments.
     */
    public function teacherAssignments(): HasMany
    {
        return $this->hasMany(TeacherAssignment::class, 'class_subject_id');
    }

    /**
     * Get all assessments created for this class-subject combination.
     *
     * Each assessment references a specific class-subject record.
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'class_subject_id');
    }

    /**
     * Get all deliberation results associated with this class-subject.
     *
     * Teacher proposals reference a specific class-subject association.
     * Official overall results have a NULL class_subject_id.
     */
    public function deliberationResults(): HasMany
    {
        return $this->hasMany(DeliberationResult::class, 'class_subject_id');
    }
}