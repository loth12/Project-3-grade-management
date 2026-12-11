<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class UpdateReportCardItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $reportCardItem = $this->route('report_card_item');

        if (!$user || !$reportCardItem) {
            return false;
        }

        $reportCardItem->loadMissing('reportCard.enrollment');

        $reportCard = $reportCardItem->reportCard;

        // Comments can only be changed before publication.
        if (!$reportCard || $reportCard->status !== 'DRAFT') {
            return false;
        }

        // Administrators can update comments on draft report cards.
        if ($user->role === 'ADMIN') {
            return true;
        }

        // Teachers can only update comments for their assigned subjects.
        if ($user->role !== 'TEACHER') {
            return false;
        }

        return DB::table('teacher_assignments')
            ->join(
                'teachers',
                'teachers.id',
                '=',
                'teacher_assignments.teacher_id'
            )
            ->join(
                'class_subjects',
                'class_subjects.id',
                '=',
                'teacher_assignments.class_subject_id'
            )
            ->where('teachers.user_id', $user->id)
            ->where('teachers.is_active', true)
            ->where('class_subjects.class_id', $reportCard->enrollment->class_id)
            ->where('class_subjects.subject_id', $reportCardItem->subject_id)
            ->exists();
    }

    public function rules(): array
    {
        return [
            'teacher_comment' => [
                'present',
                'nullable',
                'string',
            ],
        ];
    }
}
