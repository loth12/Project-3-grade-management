<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'phone_number',
        'email',
        'address',
        'specialization',
        'hire_date',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Optional authentication account linked to this teacher.
     * The user_id column is unique, so a user belongs to at most one teacher.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Every subject taught by this teacher in a class.
     */
    public function teacherAssignments(): HasMany
    {
        return $this->hasMany(TeacherAssignment::class, 'teacher_id');
    }

    /**
     * The class-subject combinations this teacher is responsible for.
     *
     * The relationship goes through the teacher_assignments pivot table,
     * which links one teacher to one class-subject combination.
     */
    public function classSubjects(): BelongsToMany
    {
        return $this->belongsToMany(
            ClassSubject::class,
            'teacher_assignments',
            'teacher_id',
            'class_subject_id'
        );
    }
}
