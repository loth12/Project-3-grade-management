<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EducationLevel extends Model
{
    /**
     * Attributes that can be assigned through mass assignment.
     */
    protected $fillable = [
        'name',
        'code',
        'description',
        'display_order',
    ];

    /**
     * Define how specific attributes should be converted
     * when retrieved from or stored in the database.
     */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
        ];
    }

    /**
     * An education level can have many school classes.
     *
     * The foreign key education_level_id is stored in the classes table.
     */
    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'education_level_id');
    }
}
