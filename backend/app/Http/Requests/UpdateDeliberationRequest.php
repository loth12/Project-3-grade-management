<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeliberationRequest extends FormRequest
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
        // Retrieve the deliberation being updated from the route.
        $deliberation = $this->route('deliberation');

        // Use the submitted academic period when provided;
        // otherwise, retain the deliberation's current academic period.
        $academicPeriodId = $this->input(
            'academic_period_id',
            $deliberation->academic_period_id
        );

        return [
            // The academic period must exist.
            'academic_period_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:academic_periods,id',
            ],

            // The class must exist and must not already have
            // another deliberation in the selected academic period.
            'class_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:classes,id',
                Rule::unique('deliberations', 'class_id')
                    ->where('academic_period_id', $academicPeriodId)
                    ->ignore($deliberation),
            ],

            // The user responsible for conducting the deliberation must exist.
            'conducted_by' => [
                'sometimes',
                'required',
                'integer',
                'exists:users,id',
            ],

            // The deliberation date must be valid.
            'deliberation_date' => [
                'sometimes',
                'required',
                'date',
            ],

            // The status must be one of the values allowed by the database.
            'status' => [
                'sometimes',
                'required',
                'string',
                Rule::in(['DRAFT', 'COMPLETED']),
            ],

            // Comments can be omitted or explicitly set to null.
            'comments' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }
}

