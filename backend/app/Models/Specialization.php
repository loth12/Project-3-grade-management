<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Specialization extends Model
{
    /**
     * Attributes that can be assigned through mass assignment.
     */
    protected $fillable = [
        'education_program_id',
        'name',
        'code',
        'description',
        'is_active',
        'display_order',
    ];

    /**
     * Define how specific attributes should be converted
     * when retrieved from or stored in the database.
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    /**
     * A specialization belongs to one education program.
     *
     * The foreign key education_program_id is stored
     * in the specializations table.
     */
    public function educationProgram(): BelongsTo
    {
        return $this->belongsTo(EducationProgram::class, 'education_program_id');
    }

    /**
     * A specialization can be associated with many school classes.
     *
     * The foreign key specialization_id is stored in the classes table.
     */
    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'specialization_id');
    }
}
