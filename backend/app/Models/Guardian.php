<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Guardian extends Model
{
    /**
     * Attributes that can be assigned through mass assignment.
     */
    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'phone_number',
        'email',
        'address',
    ];

    /**
     * A guardian can optionally be linked to one user account.
     *
     * The foreign key user_id is stored in the guardians table.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * A guardian can have many student-guardian association records.
     *
     * The foreign key guardian_id is stored in the student_guardians table.
     */
    public function studentGuardians(): HasMany
    {
        return $this->hasMany(StudentGuardian::class, 'guardian_id');
    }

    /**
     * A guardian can be associated with many students.
     *
     * This is a many-to-many relationship handled through
     * the student_guardians pivot table.
     *
     * The pivot table also stores additional information about
     * the relationship, including the relationship type
     * and whether the guardian is the primary contact.
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(
            Student::class,
            'student_guardians',
            'guardian_id',
            'student_id'
        )
            ->withPivot('id', 'relationship', 'is_primary_contact')
            ->withTimestamps();
    }
}
