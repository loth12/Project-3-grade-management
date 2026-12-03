<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentGuardian extends Model
{
    /**
     * Attributes that can be assigned through mass assignment.
     */
    protected $fillable = [
        'student_id',
        'guardian_id',
        'relationship',
        'is_primary_contact',
    ];

    /**
     * Define how specific attributes should be converted
     * when retrieved from or stored in the database.
     */
    protected function casts(): array
    {
        return [
            'is_primary_contact' => 'boolean',
        ];
    }

    /**
     * A student-guardian association belongs to one student.
     *
     * The foreign key student_id is stored in the
     * student_guardians table.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * A student-guardian association belongs to one guardian.
     *
     * The foreign key guardian_id is stored in the
     * student_guardians table.
     */
    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'guardian_id');
    }
}
