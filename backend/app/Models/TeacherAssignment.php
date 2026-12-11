<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherAssignment extends Model
{
    /**
     * Attributes that can be mass assigned.
     *
     * teacher_id: The teacher assigned to the class-subject combination.
     * class_subject_id: The class-subject combination assigned to the teacher.
     */
    protected $fillable = [
        'teacher_id',
        'class_subject_id',
    ];

    /**
     * Get the teacher associated with this assignment.
     *
     * Each teacher assignment belongs to one teacher.
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    /**
     * Get the class-subject combination associated with this assignment.
     *
     * Each teacher assignment belongs to one class-subject combination.
     */
    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class, 'class_subject_id');
    }
}