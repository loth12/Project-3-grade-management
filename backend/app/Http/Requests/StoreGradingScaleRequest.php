<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGradingScaleRequest extends FormRequest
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
        return [
            // Scale names identify the barème (e.g. "Barème sur 20").
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:grading_scales,name',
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
