<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeValidation extends Model
{
    protected $fillable=[
        'assessment_id',
        'submitted_by',
        'validation_by',
        'status',
        'comments',
        'validated_at',
    ];

    protected function casts():array{
        return[
            'validation_at'=>'datetime',
        ];
    }

    public const PENDING='PENDING';
    public const APPROVED='APPROVED';
    public const REJECTED='REJECRED';

    public function assessment():BelongTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function submitter():BelongTo
    {
        return $this->belongsTo(User::class,'Validation_by');
    }

    public function isPending():bool
    {
        return $this->status===self::PENDING;
    }

    public function isApproved():bool
    {
        return $this->status===self::APPROVED;
    }
}
