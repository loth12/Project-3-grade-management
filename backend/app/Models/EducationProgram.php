<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EducationProgram extends Model
{
    /**
     * Attributes that can be assigned through mass assignment.
     */
    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
    ];

    /**
     * Define how specific attributes should be converted
     * when retrieved from or stored in the database.
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * An education program can have many specializations.
     *
     * The foreign key education_program_id is stored in the
     * specializations table.
     */
    public function specializations(): HasMany
    {
        return $this->hasMany(Specialization::class, 'education_program_id');
    }

    /**
     * An education program can be associated with many school classes.
     *
     * The foreign key education_program_id is stored in the classes table.
     */
    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'education_program_id');
    }
}
