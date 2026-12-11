<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    /**
     * The attributes that can be mass assigned.
     *
     * These fields contain the subject's name, unique code,
     * and optional description.
     */
    protected $fillable = [
        'name',
        'code',
        'description',
    ];

    /**
     * Get all class associations for this subject.
     *
     * A subject can be associated with multiple classes
     * through the class_subjects table.
     */
    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'subject_id');
    }

    /**
     * Get all report card entries associated with this subject.
     *
     * A subject can appear in multiple report cards
     * through the report_card_items table.
     */
    public function reportCardItems(): HasMany
    {
        return $this->hasMany(ReportCardItem::class, 'subject_id');
    }
}
