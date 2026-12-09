<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCardItem extends Model
{
    /**
     * Attributes that can be mass assigned.
     *
     * These fields store the report card, subject,
     * historical subject name, coefficient, average,
     * and optional teacher comment.
     */
    protected $fillable = [
        'report_card_id',
        'subject_id',
        'subject_name',
        'coefficient',
        'average',
        'teacher_comment',
    ];

    /**
     * Cast attributes to their appropriate data types.
     */
    protected function casts(): array
    {
        return [
            // Subject coefficient as an integer
            'coefficient' => 'integer',

            // Preserve two decimal places for the subject average
            'average' => 'decimal:2',
        ];
    }

    /**
     * Get the report card to which this item belongs.
     */
    public function reportCard(): BelongsTo
    {
        return $this->belongsTo(ReportCard::class);
    }

    /**
     * Get the subject associated with this report card item.
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
