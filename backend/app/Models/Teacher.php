<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    /**
     * The attributes that can be mass assigned.
     *
     * These fields contain the teacher's personal information,
     * optional user account association, and employment details.
     */
    protected $fillable = [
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
     * hire_date is cast to a date object for easier date handling.
     * is_active is cast to a boolean to ensure consistent true/false values.
     */
    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the user account associated with the teacher.
     *
     * A teacher may optionally have a user account for authentication.
     * The user_id foreign key is nullable in the database.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get all assignments associated with the teacher.
     *
     * A teacher can be assigned to multiple class-subject combinations.
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(TeacherAssignment::class, 'teacher_id');
    }
}
