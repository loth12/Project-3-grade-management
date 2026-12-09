<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentType extends Model
{
    protected $fillable=[
        'name',
         'code',
         'description',
    ];

    public functon assessments()
    { 
        return $this->hasMany(Assessment::class)
    }
}
