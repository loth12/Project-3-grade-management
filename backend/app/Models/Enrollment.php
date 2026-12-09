<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    /**
     * Attributes that can be assigned through mass assignment.
     */
    protected $fillable = [
        'student_id',
        'class_id',
        'academic_year_id',
        'student_matricule',
        'enrollment_date',
        'ended_at',
        'enrollment_type',
        'status',
    ];

    /**
     * Define how specific attributes should be converted
     * when retrieved from or stored in the database.
     */
    protected function casts(): array
    {
        return [
            'enrollment_date' => 'date',
            'ended_at' => 'date',
        ];
    }

    /**
     * An enrollment belongs to one student.
     *
     * The foreign key student_id is stored in the enrollments table.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * An enrollment belongs to one school class.
     *
     * The foreign key class_id is stored in the enrollments table.
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * An enrollment belongs to one academic year.
     *
     * The foreign key academic_year_id is stored in the enrollments table.
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /**
     * An enrollment can have many grades.
     *
     * The foreign key enrollment_id is stored in the grades table.
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'enrollment_id');
    }

    /**
     * An enrollment can have many deliberation results.
     *
     * The foreign key enrollment_id is stored in the deliberation_results table.
     */
    public function deliberationResults(): HasMany
    {
        return $this->hasMany(DeliberationResult::class, 'enrollment_id');
    }

    /**
     * An enrollment can have many report cards.
     *
     * The foreign key enrollment_id is stored in the report_cards table.
     */
    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class, 'enrollment_id');
    }
}
