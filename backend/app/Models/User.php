<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    // Account roles.
    public const ROLE_ADMIN = 'ADMIN';
    public const ROLE_TEACHER = 'TEACHER';
    public const ROLE_STUDENT = 'STUDENT';
    public const ROLE_GUARDIAN = 'GUARDIAN';

    // Account statuses.
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_REJECTED = 'REJECTED';

    /**
     * Attributes that can be assigned through mass assignment.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'role',
        'account_status',
    ];

    /**
     * Attributes hidden when the model is converted to JSON.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Attribute casting.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // --------------------------------------------------
    // Profile relationships
    // --------------------------------------------------

    /**
     * Get the teacher profile associated with this user.
     */
    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    /**
     * Get the student profile associated with this user.
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * Get the guardian profile associated with this user.
     */
    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    // --------------------------------------------------
    // User activity relationships
    // --------------------------------------------------

    /**
     * Get grade history records created by this user.
     */
    public function gradeHistories(): HasMany
    {
        return $this->hasMany(GradeHistory::class, 'changed_by');
    }

    /**
     * Get grade validation submissions made by this user.
     */
    public function submittedGradeValidations(): HasMany
    {
        return $this->hasMany(GradeValidation::class, 'submitted_by');
    }

    /**
     * Get grade validations reviewed by this user.
     */
    public function validatedGradeValidations(): HasMany
    {
        return $this->hasMany(GradeValidation::class, 'validated_by');
    }

    /**
     * Get deliberations conducted by this user.
     */
    public function conductedDeliberations(): HasMany
    {
        return $this->hasMany(Deliberation::class, 'conducted_by');
    }

    /**
     * Get report cards published by this user.
     */
    public function publishedReportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class, 'published_by');
    }
}
