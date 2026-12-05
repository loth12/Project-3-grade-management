<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGradingScaleRequest extends FormRequest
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
     */
    public function rules(): array
    {
        // The grading scale currently being updated, used to ignore its
        // own record when checking the uniqueness of the name.
        $gradingScale = $this->route('grading_scale');

        return [
            // Scale names are unique across the whole table.
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('grading_scales', 'name')->ignore($gradingScale),
            ],

            // decimal(5, 2) allows at most 999.99.
            'minimum_score' => [
                'required',
                'numeric',
                'min:0',
                'max:999.99',
            ],

            'maximum_score' => [
                'required',
                'numeric',
                'min:0',
                'max:999.99',
                // Mirrors the grading_scales_maximum_check constraint.
                'gt:minimum_score',
            ],
        ];
    }
}
