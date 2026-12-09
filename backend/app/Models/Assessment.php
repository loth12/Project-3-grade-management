<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assessment extends Model
{
    protected  $fillable=[
        'title',
        'assessment_type_id',
        'class_subject_id',
        'academic_period_id',
        'grading_scale_id',
        'max_score',
        'weight',
        'assement_date',
        'description',
    ];
    
    protected function casts():array
    {
        return[
            'max_score'=>'decimal:2',
            'weight'=>'decimal:2',
            'assessment_date'=>'date',
        ];
    }

    public function assesmentType():
    BelongTo
    {
        return $this->belongsTo(AsssessmentType::class);
    }

    public function grades():HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function validations():HasMany
    {
        return $this->hasMany(GradeValidation::class);
    }

    public function isLocked():bool
    {
        $last=$this->validation()->latest()->first();
    

        if(! $last){
             return false;
         }
         return in_array($last->status,['PENDING ,APPROVED']);
    }
}
