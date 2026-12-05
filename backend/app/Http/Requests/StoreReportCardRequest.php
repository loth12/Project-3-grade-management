<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportCardRequest extends FormRequest
{
    /**
     * Determine if the authenticated user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Use the submitted status when provided.
        // Otherwise, use DRAFT, which matches the database default.
        $status = $this->input('status', 'DRAFT');

        return [
            // The report card must reference an existing student enrollment.
            'enrollment_id' => [
                'required',
                'integer',
                'exists:enrollments,id',
            ],

            // The report card must reference an existing academic period.
            // An enrollment can have only one report card per academic period.
            'academic_period_id' => [
                'required',
                'integer',
                'exists:academic_periods,id',
                Rule::unique('report_cards', 'academic_period_id')
                    ->where('enrollment_id', $this->input('enrollment_id')),
            ],

            // The publishing user is required when the report card is published.
            // For a draft, this field must be absent or null.
            'published_by' => [
                Rule::requiredIf($status === 'PUBLISHED'),
                Rule::prohibitedIf($status === 'DRAFT'),
                'nullable',
                'integer',
                'exists:users,id',
            ],

            // The report card status must be DRAFT or PUBLISHED.
            // If omitted, the database default DRAFT is used.
            'status' => [
                'sometimes',
                'required',
                'string',
                Rule::in(['DRAFT', 'PUBLISHED']),
            ],

            // The publication timestamp is required when published.
            // It must be absent or null while the report card is a draft.
            'published_at' => [
                Rule::requiredIf($status === 'PUBLISHED'),
                Rule::prohibitedIf($status === 'DRAFT'),
                'nullable',
                'date',
            ],

            // The overall average is optional because it may not
            // have been calculated when the report card is created.
            // When provided, it must be between 0 and 999.99.
            'overall_average' => [
                'nullable',
                'numeric',
                'between:0,999.99',
            ],

            // The class rank is optional.
            // When provided, it must be a positive integer.
            'class_rank' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }
}
