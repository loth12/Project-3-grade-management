<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


use Illuminate\Database\Eloquent\Model;

class SchoolClass extends Model
{
    protected $table = 'classes';
    protected $fillable = [
        'education_level_id',
        'education_program_id',
        'specialization_id',
        'academic_year_id',
        'section',
    ];

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    public function educationProgram():BelongsTo
    {
        return $this->belongsTo(EducationProgram::class);
    }

    public function specialization():BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function academicYear():BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'class_id');
    }

    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'class_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'class_id');
    }

    public function deliberations(): HasMany
    {
        return $this->hasMany(Deliberation::class, 'class_id');
    }

}
