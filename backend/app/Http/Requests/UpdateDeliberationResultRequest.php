<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeliberationResultRequest extends FormRequest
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
        // Retrieve the deliberation result being updated.
        // Laravel's default resource parameter uses an underscore.
        $deliberationResult = $this->route('deliberation_result');

        // Use the submitted deliberation ID when provided;
        // otherwise, retain the current deliberation ID.
        $deliberationId = $this->input(
            'deliberation_id',
            $deliberationResult->deliberation_id
        );

        return [
            // The result must reference an existing deliberation.
            'deliberation_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:deliberations,id',
            ],

            // The enrollment must exist and can only have one result
            // within the same deliberation.
            'enrollment_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:enrollments,id',
                Rule::unique('deliberation_results', 'enrollment_id')
                    ->where('deliberation_id', $deliberationId)
                    ->ignore($deliberationResult),
            ],

            // The student's average must be between 0 and 999.99.
            'average' => [
                'sometimes',
                'required',
                'numeric',
                'between:0,999.99',
            ],

            // The final decision must be one of the permitted values.
            'decision' => [
                'sometimes',
                'required',
                'string',
                Rule::in(['PASSED', 'REPEATED', 'CONDITIONAL']),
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
