<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Assessment extends Model
{
    /**
     * Rôles autorisés à gérer les évaluations et à soumettre leurs notes.
     */
    public const MANAGER_ROLES = [
        User::ROLE_ADMIN,
        User::ROLE_TEACHER,
    ];

    /**
     * L'utilisateur a-t-il le droit de gérer les évaluations ?
     */
    public static function canBeManagedBy(?User $user): bool
    {
        return $user !== null && in_array($user->role, self::MANAGER_ROLES, true);
    }

    /**
     * Retrouve la classe et l'année scolaire d'une matière de classe (class_subjects).
     * Renvoie un objet { class_id, academic_year_id }, ou null si la matière n'existe pas.
     * On lit les tables directement : le modèle ClassSubject (Dev 2) n'est pas encore complet.
     */
    public static function locateClassSubject(mixed $classSubjectId): ?object
    {
        if (! is_numeric($classSubjectId)) {
            return null;
        }

        return DB::table('class_subjects')
            ->join('classes', 'classes.id', '=', 'class_subjects.class_id')
            ->where('class_subjects.id', $classSubjectId)
            ->select('class_subjects.class_id', 'classes.academic_year_id')
            ->first();
    }

    protected $fillable = [
        'title',
        'assessment_type_id',
        'class_subject_id',
        // class_id et academic_year_id sont obligatoires en base (contraintes de cohérence)
        'class_id',
        'academic_year_id',
        'academic_period_id',
        'grading_scale_id',
        'max_score',
        'weight',
        'assessment_date',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'max_score' => 'decimal:2',
            'weight' => 'decimal:2',
            'assessment_date' => 'date',
        ];
    }

    public function assessmentType(): BelongsTo
    {
        return $this->belongsTo(AssessmentType::class, 'assessment_type_id');
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class, 'class_subject_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function gradingScale(): BelongsTo
    {
        return $this->belongsTo(GradingScale::class, 'grading_scale_id');
    }

    /**
     * Les notes des élèves pour cette évaluation.
     */
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'assessment_id');
    }

    /**
     * Les soumissions de validation de cette évaluation.
     */
    public function validations(): HasMany
    {
        return $this->hasMany(GradeValidation::class, 'assessment_id');
    }

    /**
     * Les notes sont-elles verrouillées ? (algorithme convenu avec le binôme)
     * Une validation APPROVED existe => verrouillé pour toujours, même si un rejet arrive après.
     * Une validation PENDING existe => gelé pendant la validation en cours.
     * Sinon (aucune validation, ou seulement des REJECTED) => modifiable.
     */
    public function isLocked(): bool
    {
        return $this->validations()
            ->whereIn('status', [GradeValidation::PENDING, GradeValidation::APPROVED])
            ->exists();
    }

    /**
     * Les notes de cette évaluation ont-elles été approuvées au moins une fois ?
     * Sert à choisir le message 409 (approuvé ou en attente).
     */
    public function isApproved(): bool
    {
        return $this->validations()->where('status', GradeValidation::APPROVED)->exists();
    }
}
