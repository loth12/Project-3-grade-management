<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateGradingScaleRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user can update
     * a grading scale.
     *
     * More specific authorization will be handled through
     * policies or permissions.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    /**
     * Get the validation rules for updating a grading scale.
     *
     * Only the fields provided in the request will be validated.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Retrieve the grading scale being updated.
        $gradingScale = $this->route('grading_scale');

        return [

            // Updated grading scale name, if provided.
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('grading_scales', 'name')
                    ->ignore($gradingScale->id),
            ],

            // Updated minimum score, if provided.
            'minimum_score' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'max:999.99',
                'decimal:0,2',
            ],

            // Updated maximum score, if provided.
            'maximum_score' => [
                'sometimes',
                'required',
                'numeric',
                'max:999.99',
                'decimal:0,2',
            ],

        ];
    }

    /**
     * Perform additional validation after the regular rules.
     *
     * Ensure that the effective maximum score is greater
     * than the effective minimum score.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {

                // Retrieve the current grading scale.
                $gradingScale = $this->route('grading_scale');

                // Stop if either submitted score failed validation.
                if (
                    $validator->errors()->has('minimum_score') ||
                    $validator->errors()->has('maximum_score')
                ) {
                    return;
                }

                // Use submitted values when available.
                // Otherwise, retain the existing database values.
                $minimumScore = $this->input(
                    'minimum_score',
                    $gradingScale->minimum_score
                );

                $maximumScore = $this->input(
                    'maximum_score',
                    $gradingScale->maximum_score
                );

                // The maximum score must always exceed the minimum.
                if ((float) $maximumScore <= (float) $minimumScore) {
                    $validator->errors()->add(
                        'maximum_score',
                        'The maximum score must be greater than the minimum score.'
                    );
                }
            },
        ];
    }
}
