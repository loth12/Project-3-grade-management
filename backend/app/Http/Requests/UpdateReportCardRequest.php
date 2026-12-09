<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReportCardRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Retrieve the report card being updated from the route.
        $reportCard = $this->route('report_card');

        // Use submitted values when provided; otherwise, preserve existing values.
        $enrollmentId = $this->input('enrollment_id', $reportCard->enrollment_id);
        $status = $this->input('status', $reportCard->status);
        $publishedAt = $this->input('published_at', $reportCard->published_at);
        $publishedBy = $this->input('published_by', $reportCard->published_by);

        return [
            // The report card must reference an existing student enrollment.
            'enrollment_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:enrollments,id',
            ],

            // The report card must reference an existing academic period.
            // An enrollment can have only one report card per academic period.
            // Ignore the current report card when checking uniqueness.
            'academic_period_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:academic_periods,id',
                Rule::unique('report_cards', 'academic_period_id')
                    ->where('enrollment_id', $enrollmentId)
                    ->ignore($reportCard),
            ],

            // A published report card must have a valid publishing user.
            // An existing value can be preserved during a partial update.
            // A draft must not have a publishing user.
            'published_by' => [
                Rule::requiredIf(
                    $status === 'PUBLISHED' && $publishedBy === null
                ),
                Rule::prohibitedIf($status === 'DRAFT'),
                'nullable',
                'integer',
                'exists:users,id',
            ],

            // The report card status must be DRAFT or PUBLISHED.
            // If omitted, the existing status is preserved.
            'status' => [
                'sometimes',
                'required',
                'string',
                Rule::in(['DRAFT', 'PUBLISHED']),
            ],

            // A published report card must have a publication timestamp.
            // An existing value can be preserved during a partial update.
            // A draft must not have a publication timestamp.
            'published_at' => [
                Rule::requiredIf(
                    $status === 'PUBLISHED' && $publishedAt === null
                ),
                Rule::prohibitedIf($status === 'DRAFT'),
                'nullable',
                'date',
            ],

            // The overall average is optional.
            // When provided, it must be a numeric value between 0 and 999.99.
            'overall_average' => [
                'sometimes',
                'nullable',
                'numeric',
                'between:0,999.99',
            ],

            // The class rank is optional.
            // When provided, it must be a positive integer.
            'class_rank' => [
                'sometimes',
                'nullable',
                'integer',
                'min:1',
            ],
        ];
    }
}
