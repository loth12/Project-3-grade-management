<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDeliberationRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized to make this request.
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
        return [
            // The deliberation must reference an existing academic period.
            'academic_period_id' => [
                'required',
                'integer',
                'exists:academic_periods,id',
            ],

            // The deliberation must reference an existing class.
            // A class can have only one deliberation per academic period.
            'class_id' => [
                'required',
                'integer',
                'exists:classes,id',
                Rule::unique('deliberations', 'class_id')
                    ->where('academic_period_id', $this->input('academic_period_id')),
            ],

            // The user responsible for conducting the deliberation must exist.
            'conducted_by' => [
                'required',
                'integer',
                'exists:users,id',
            ],

            // The deliberation must have a valid date.
            'deliberation_date' => [
                'required',
                'date',
            ],

            // The deliberation status must be one of the values
            // permitted by the database constraint.
            'status' => [
                'required',
                'string',
                Rule::in(['DRAFT', 'COMPLETED']),
            ],

            // General comments about the deliberation are optional.
            'comments' => [
                'nullable',
                'string',
            ],
        ];
    }
}
